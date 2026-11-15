<?php

use App\Enums\RequestStatus;
use App\Models\RequestCategory;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Notification::fake();
});

test('the listing returns only the requests the user may see, paginated', function () {
    $student = User::factory()->student()->create();
    ServiceRequest::factory()->count(3)->for($student, 'requester')->create();
    ServiceRequest::factory()->count(2)->create();

    $this->withToken($student->issueApiToken())
        ->getJson(route('api.v1.service-requests.index', ['per_page' => 2]))
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('meta.total', 3)
        ->assertJsonPath('meta.per_page', 2)
        ->assertJsonStructure([
            'data' => [['id', 'reference', 'title', 'location', 'status' => ['value', 'label'], 'priority' => ['value', 'label'], 'category' => ['id', 'name'], 'assigned_officer']],
            'links',
            'meta',
        ]);
});

test('the listing supports filters', function () {
    $administrator = User::factory()->administrator()->create();
    ServiceRequest::factory()->create(['status' => RequestStatus::Pending]);
    ServiceRequest::factory()->completed()->create();

    $this->withToken($administrator->issueApiToken())
        ->getJson(route('api.v1.service-requests.index', ['status' => 'completed']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.status.value', 'completed');
});

test('a student can submit a request with evidence through the api', function () {
    Storage::fake('local');
    $student = User::factory()->student()->create();
    $category = RequestCategory::factory()->create();

    $response = $this->withToken($student->issueApiToken())
        ->post(route('api.v1.service-requests.store'), [
            'request_category_id' => $category->id,
            'title' => 'No Wi-Fi in the library',
            'description' => 'The network is not visible on the ground floor.',
            'location' => 'Library, Ground Floor',
            'priority' => 'medium',
            'attachment' => UploadedFile::fake()->image('screenshot.png'),
        ], ['Accept' => 'application/json']);

    $response->assertCreated()
        ->assertJsonPath('data.title', 'No Wi-Fi in the library')
        ->assertJsonPath('data.status.value', 'pending')
        ->assertJsonPath('data.requester.id', $student->id)
        ->assertJsonPath('data.attachment.name', 'screenshot.png')
        ->assertJsonPath('data.status_updates.0.to_status.value', 'pending');

    expect($response->json('data.attachment.url'))->toContain('/api/v1/service-requests/');
});

test('api validation errors are returned as json', function () {
    $this->withToken(User::factory()->student()->create()->issueApiToken())
        ->postJson(route('api.v1.service-requests.store'), ['priority' => 'whenever'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['request_category_id', 'title', 'description', 'location', 'priority']);
});

test('requesters cannot read other users\' requests through the api', function () {
    $serviceRequest = ServiceRequest::factory()->create();

    $this->withToken(User::factory()->student()->create()->issueApiToken())
        ->getJson(route('api.v1.service-requests.show', $serviceRequest))
        ->assertForbidden()
        ->assertJsonStructure(['message']);
});

test('missing requests return a json 404', function () {
    $this->withToken(User::factory()->administrator()->create()->issueApiToken())
        ->getJson(route('api.v1.service-requests.show', 999))
        ->assertNotFound()
        ->assertJsonStructure(['message']);
});

test('a request can be updated and deleted through the api', function () {
    $student = User::factory()->student()->create();
    $serviceRequest = ServiceRequest::factory()->for($student, 'requester')->create();
    $token = $student->issueApiToken();

    $this->withToken($token)
        ->patchJson(route('api.v1.service-requests.update', $serviceRequest), [
            'request_category_id' => $serviceRequest->request_category_id,
            'title' => 'Broken window latch',
            'description' => 'The latch on the window will not close.',
            'location' => 'Hostel C, Room 21',
            'priority' => 'low',
        ])
        ->assertOk()
        ->assertJsonPath('data.title', 'Broken window latch');

    $this->withToken($token)
        ->deleteJson(route('api.v1.service-requests.destroy', $serviceRequest))
        ->assertNoContent();

    $this->assertModelMissing($serviceRequest);
});

test('administrators can assign requests and officers can progress them through the api', function () {
    $administrator = User::factory()->administrator()->create();
    $officer = User::factory()->maintenanceOfficer()->create();
    $serviceRequest = ServiceRequest::factory()->create();

    $this->withToken($administrator->issueApiToken())
        ->postJson(route('api.v1.service-requests.assignment.store', $serviceRequest), ['officer_id' => $officer->id])
        ->assertCreated()
        ->assertJsonPath('data.officer.id', $officer->id)
        ->assertJsonPath('data.assigned_by.id', $administrator->id);

    app('auth')->forgetGuards();

    $this->withToken($officer->issueApiToken())
        ->postJson(route('api.v1.service-requests.status.store', $serviceRequest), ['status' => 'in_progress', 'comment' => 'Started'])
        ->assertCreated()
        ->assertJsonPath('data.from_status.value', 'assigned')
        ->assertJsonPath('data.to_status.value', 'in_progress');

    expect($serviceRequest->refresh()->status)->toBe(RequestStatus::InProgress);
});

test('invalid status transitions are rejected through the api', function () {
    $officer = User::factory()->maintenanceOfficer()->create();
    $serviceRequest = ServiceRequest::factory()->assignedTo($officer)->create();

    $this->withToken($officer->issueApiToken())
        ->postJson(route('api.v1.service-requests.status.store', $serviceRequest), ['status' => 'pending'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['status' => 'A request that is Assigned cannot be moved to Pending.']);
});

test('only administrators can list maintenance officers', function () {
    User::factory()->maintenanceOfficer()->count(2)->create();

    $this->withToken(User::factory()->administrator()->create()->issueApiToken())
        ->getJson(route('api.v1.officers.index'))
        ->assertOk()
        ->assertJsonCount(2, 'data');

    app('auth')->forgetGuards();

    $this->withToken(User::factory()->student()->create()->issueApiToken())
        ->getJson(route('api.v1.officers.index'))
        ->assertForbidden();
});

test('active categories can be listed', function () {
    RequestCategory::factory()->count(3)->create();
    RequestCategory::factory()->inactive()->create();

    $this->withToken(User::factory()->student()->create()->issueApiToken())
        ->getJson(route('api.v1.categories.index'))
        ->assertOk()
        ->assertJsonCount(3, 'data');
});
