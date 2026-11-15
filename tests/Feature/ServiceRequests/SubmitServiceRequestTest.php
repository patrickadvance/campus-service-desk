<?php

use App\Enums\RequestStatus;
use App\Models\RequestCategory;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Notifications\ServiceRequestSubmitted;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake('local');
    Notification::fake();
});

/**
 * @return array<string, mixed>
 */
function validServiceRequestPayload(array $overrides = []): array
{
    return [
        'request_category_id' => RequestCategory::factory()->create()->id,
        'title' => 'Leaking pipe in bathroom',
        'description' => 'The pipe under the sink has been leaking since Monday.',
        'location' => 'Hostel B, Room 204',
        'priority' => 'high',
        ...$overrides,
    ];
}

test('guests cannot open the submission form', function () {
    $this->get(route('service-requests.create'))->assertRedirect(route('login'));
});

test('students see the submission form with the active categories', function () {
    RequestCategory::factory()->count(2)->create();
    RequestCategory::factory()->inactive()->create();

    $this->actingAs(User::factory()->student()->create())
        ->get(route('service-requests.create'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('service-requests/Create')
            ->has('categories', 2)
            ->has('priorities', 4));
});

test('maintenance officers cannot submit requests', function () {
    $this->actingAs(User::factory()->maintenanceOfficer()->create())
        ->post(route('service-requests.store'), validServiceRequestPayload())
        ->assertForbidden();
});

test('a student can submit a request with photo evidence', function () {
    $student = User::factory()->student()->create();
    $administrator = User::factory()->administrator()->create();
    $payload = validServiceRequestPayload([
        'attachment' => UploadedFile::fake()->image('leak.jpg', 800, 600),
    ]);

    $response = $this->actingAs($student)->post(route('service-requests.store'), $payload);

    $serviceRequest = ServiceRequest::sole();
    $response->assertRedirect(route('service-requests.show', $serviceRequest));

    expect($serviceRequest)
        ->requester_id->toBe($student->id)
        ->status->toBe(RequestStatus::Pending)
        ->title->toBe('Leaking pipe in bathroom')
        ->reference->toMatch('/^SR-\d{4}-\d{5}$/')
        ->attachment_name->toBe('leak.jpg');

    Storage::disk('local')->assertExists($serviceRequest->attachment_path);

    $this->assertDatabaseHas('status_updates', [
        'service_request_id' => $serviceRequest->id,
        'from_status' => null,
        'to_status' => 'pending',
    ]);
    $this->assertDatabaseHas('activity_logs', [
        'user_id' => $student->id,
        'action' => 'service_request.created',
        'subject_id' => $serviceRequest->id,
    ]);

    Notification::assertSentTo($administrator, ServiceRequestSubmitted::class);
    Notification::assertNotSentTo($student, ServiceRequestSubmitted::class);
});

test('required fields are validated', function () {
    $this->actingAs(User::factory()->staff()->create())
        ->post(route('service-requests.store'), [])
        ->assertSessionHasErrors([
            'request_category_id' => 'Please choose the type of problem.',
            'title',
            'description',
            'location' => 'Tell us where the problem is, for example "Hostel B, Room 204".',
            'priority',
        ]);

    expect(ServiceRequest::count())->toBe(0);
});

test('evidence must be an image or pdf', function () {
    $this->actingAs(User::factory()->student()->create())
        ->post(route('service-requests.store'), validServiceRequestPayload([
            'attachment' => UploadedFile::fake()->create('virus.exe', 10, 'application/x-msdownload'),
        ]))
        ->assertSessionHasErrors(['attachment' => 'Evidence must be a photo (JPG, PNG, WEBP) or a PDF document.']);
});

test('requests cannot be filed under an inactive category', function () {
    $this->actingAs(User::factory()->student()->create())
        ->post(route('service-requests.store'), validServiceRequestPayload([
            'request_category_id' => RequestCategory::factory()->inactive()->create()->id,
        ]))
        ->assertSessionHasErrors(['request_category_id' => 'Please choose a valid category.']);
});
