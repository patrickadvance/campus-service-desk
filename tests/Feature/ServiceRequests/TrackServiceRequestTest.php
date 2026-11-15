<?php

use App\Enums\RequestStatus;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

test('requesters only see their own requests', function () {
    $student = User::factory()->student()->create();
    $ownRequest = ServiceRequest::factory()->for($student, 'requester')->create();
    ServiceRequest::factory()->count(3)->create();

    $this->actingAs($student)
        ->get(route('service-requests.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('service-requests/Index')
            ->has('serviceRequests.data', 1)
            ->where('serviceRequests.data.0.id', $ownRequest->id)
            ->where('can.create', true));
});

test('maintenance officers only see requests currently assigned to them', function () {
    $officer = User::factory()->maintenanceOfficer()->create();
    $assignedRequest = ServiceRequest::factory()->assignedTo($officer)->create();
    ServiceRequest::factory()->assignedTo()->create();
    ServiceRequest::factory()->create();

    $this->actingAs($officer)
        ->get(route('service-requests.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('serviceRequests.data', 1)
            ->where('serviceRequests.data.0.id', $assignedRequest->id)
            ->where('can.create', false));
});

test('administrators see every request with officer options', function () {
    User::factory()->maintenanceOfficer()->create();
    ServiceRequest::factory()->count(3)->create();

    $this->actingAs(User::factory()->administrator()->create())
        ->get(route('service-requests.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('serviceRequests.data', 3)
            ->has('officers', 1));
});

test('requests can be searched and filtered', function () {
    $administrator = User::factory()->administrator()->create();
    $match = ServiceRequest::factory()->create(['title' => 'Projector not displaying', 'status' => RequestStatus::Pending]);
    ServiceRequest::factory()->create(['title' => 'Projector bulb blown', 'status' => RequestStatus::Completed]);
    ServiceRequest::factory()->create(['title' => 'Leaking tap', 'status' => RequestStatus::Pending]);

    $this->actingAs($administrator)
        ->get(route('service-requests.index', ['search' => 'projector', 'status' => 'pending']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('serviceRequests.data', 1)
            ->where('serviceRequests.data.0.id', $match->id)
            ->where('filters.search', 'projector')
            ->where('filters.status', 'pending'));
});

test('the request listing is paginated', function () {
    $student = User::factory()->student()->create();
    ServiceRequest::factory()->count(12)->for($student, 'requester')->create();

    $this->actingAs($student)
        ->get(route('service-requests.index', ['page' => 2]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('serviceRequests.data', 2)
            ->where('serviceRequests.meta.total', 12)
            ->where('serviceRequests.meta.current_page', 2));
});

test('requesters can track their request with its status history', function () {
    $student = User::factory()->student()->create();
    $serviceRequest = ServiceRequest::factory()->for($student, 'requester')->create();
    $serviceRequest->statusUpdates()->create(['user_id' => $student->id, 'to_status' => RequestStatus::Pending]);

    $this->actingAs($student)
        ->get(route('service-requests.show', $serviceRequest))
        ->assertInertia(fn (Assert $page) => $page
            ->component('service-requests/Show')
            ->where('serviceRequest.reference', $serviceRequest->reference)
            ->has('serviceRequest.status_updates', 1)
            ->where('serviceRequest.status_updates.0.to_status.value', 'pending')
            ->where('serviceRequest.status_updates.0.user.name', $student->name)
            ->where('availableStatuses.0.value', 'cancelled')
            ->where('can.assign', false));
});

test('users cannot view requests that are not theirs', function () {
    $serviceRequest = ServiceRequest::factory()->create();

    $this->actingAs(User::factory()->student()->create())
        ->get(route('service-requests.show', $serviceRequest))
        ->assertForbidden();

    $this->actingAs(User::factory()->maintenanceOfficer()->create())
        ->get(route('service-requests.show', $serviceRequest))
        ->assertForbidden();
});

test('evidence can only be downloaded by users who can see the request', function () {
    Storage::fake('local');
    $student = User::factory()->student()->create();
    $path = UploadedFile::fake()->image('fault.png')->store('attachments');
    $serviceRequest = ServiceRequest::factory()->for($student, 'requester')->create([
        'attachment_path' => $path,
        'attachment_name' => 'fault.png',
    ]);

    $this->actingAs($student)
        ->get(route('service-requests.attachment', $serviceRequest))
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    $this->actingAs(User::factory()->student()->create())
        ->get(route('service-requests.attachment', $serviceRequest))
        ->assertForbidden();
});

test('requesters can edit a request until it is assigned', function () {
    $student = User::factory()->student()->create();
    $pendingRequest = ServiceRequest::factory()->for($student, 'requester')->create();
    $assignedRequest = ServiceRequest::factory()->for($student, 'requester')->assignedTo()->create();

    $payload = [
        'request_category_id' => $pendingRequest->request_category_id,
        'title' => 'Updated title',
        'description' => 'An updated and more detailed description.',
        'location' => 'Hostel A, Room 1',
        'priority' => 'urgent',
    ];

    $this->actingAs($student)
        ->put(route('service-requests.update', $pendingRequest), $payload)
        ->assertRedirect(route('service-requests.show', $pendingRequest));

    expect($pendingRequest->refresh()->title)->toBe('Updated title');

    $this->actingAs($student)
        ->put(route('service-requests.update', $assignedRequest), $payload)
        ->assertForbidden();
});

test('requesters can delete a pending request', function () {
    $student = User::factory()->student()->create();
    $serviceRequest = ServiceRequest::factory()->for($student, 'requester')->create();

    $this->actingAs($student)
        ->delete(route('service-requests.destroy', $serviceRequest))
        ->assertRedirect(route('service-requests.index'));

    $this->assertModelMissing($serviceRequest);
    $this->assertDatabaseHas('activity_logs', ['action' => 'service_request.deleted']);
});

test('the request listing can be exported to csv', function () {
    $student = User::factory()->student()->create();
    ServiceRequest::factory()->for($student, 'requester')->create(['title' => 'My broken chair']);
    ServiceRequest::factory()->create(['title' => 'Someone else\'s request']);

    $response = $this->actingAs($student)->get(route('service-requests.export'));

    $response->assertOk()->assertDownload();
    $csv = $response->streamedContent();

    expect($csv)
        ->toContain('Reference,Title,Category')
        ->toContain('My broken chair')
        ->not->toContain('Someone else');
});

test('csv exports neutralise spreadsheet formulas', function () {
    $student = User::factory()->student()->create();
    ServiceRequest::factory()->for($student, 'requester')->create(['title' => '=HYPERLINK("http://evil.test")']);

    $csv = $this->actingAs($student)->get(route('service-requests.export'))->streamedContent();

    expect($csv)->toContain("'=HYPERLINK");
});
