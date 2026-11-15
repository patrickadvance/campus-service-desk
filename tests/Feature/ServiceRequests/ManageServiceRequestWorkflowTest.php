<?php

use App\Enums\RequestStatus;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Notifications\ServiceRequestAssigned;
use App\Notifications\ServiceRequestStatusChanged;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    Notification::fake();
});

test('administrators can assign a request to a maintenance officer', function () {
    $administrator = User::factory()->administrator()->create();
    $officer = User::factory()->maintenanceOfficer()->create();
    $serviceRequest = ServiceRequest::factory()->create();

    $this->actingAs($administrator)
        ->post(route('service-requests.assignment.store', $serviceRequest), [
            'officer_id' => $officer->id,
            'notes' => 'Please bring a ladder.',
        ])
        ->assertRedirect(route('service-requests.show', $serviceRequest));

    $serviceRequest->refresh();
    expect($serviceRequest->status)->toBe(RequestStatus::Assigned)
        ->and($serviceRequest->currentAssignment->officer_id)->toBe($officer->id)
        ->and($serviceRequest->currentAssignment->assigned_by_id)->toBe($administrator->id);

    $this->assertDatabaseHas('status_updates', [
        'service_request_id' => $serviceRequest->id,
        'from_status' => 'pending',
        'to_status' => 'assigned',
    ]);
    $this->assertDatabaseHas('activity_logs', ['action' => 'service_request.assigned', 'subject_id' => $serviceRequest->id]);

    Notification::assertSentTo($officer, ServiceRequestAssigned::class);
    Notification::assertSentTo($serviceRequest->requester, ServiceRequestStatusChanged::class);
});

test('reassigning a request moves it to the new officer', function () {
    $previousOfficer = User::factory()->maintenanceOfficer()->create();
    $newOfficer = User::factory()->maintenanceOfficer()->create();
    $serviceRequest = ServiceRequest::factory()->assignedTo($previousOfficer, RequestStatus::InProgress)->create();

    $this->actingAs(User::factory()->administrator()->create())
        ->post(route('service-requests.assignment.store', $serviceRequest), ['officer_id' => $newOfficer->id])
        ->assertSessionHasNoErrors();

    $serviceRequest->refresh();
    expect($serviceRequest->currentAssignment->officer_id)->toBe($newOfficer->id)
        ->and($serviceRequest->status)->toBe(RequestStatus::InProgress)
        ->and($serviceRequest->assignments()->count())->toBe(2)
        ->and($serviceRequest->isAssignedTo($previousOfficer))->toBeFalse();

    $this->assertDatabaseHas('activity_logs', ['action' => 'service_request.reassigned']);
});

test('requests can only be assigned to active maintenance officers', function (User $assignee) {
    $serviceRequest = ServiceRequest::factory()->create();

    $this->actingAs(User::factory()->administrator()->create())
        ->post(route('service-requests.assignment.store', $serviceRequest), ['officer_id' => $assignee->id])
        ->assertSessionHasErrors(['officer_id' => 'Please choose an active maintenance officer.']);

    expect($serviceRequest->assignments()->exists())->toBeFalse();
})->with([
    'a student' => fn () => User::factory()->student()->create(),
    'a deactivated officer' => fn () => User::factory()->maintenanceOfficer()->inactive()->create(),
]);

test('only administrators can assign requests', function () {
    $officer = User::factory()->maintenanceOfficer()->create();
    $serviceRequest = ServiceRequest::factory()->create();

    $this->actingAs($serviceRequest->requester)
        ->post(route('service-requests.assignment.store', $serviceRequest), ['officer_id' => $officer->id])
        ->assertForbidden();
});

test('the assigned officer can record progress and complete the job', function () {
    $officer = User::factory()->maintenanceOfficer()->create();
    $serviceRequest = ServiceRequest::factory()->assignedTo($officer)->create();

    $this->actingAs($officer)
        ->post(route('service-requests.status.store', $serviceRequest), [
            'status' => 'in_progress',
            'comment' => 'On my way with tools.',
        ])
        ->assertSessionHasNoErrors();

    expect($serviceRequest->refresh()->status)->toBe(RequestStatus::InProgress);

    $this->actingAs($officer)
        ->post(route('service-requests.status.store', $serviceRequest), [
            'status' => 'completed',
            'comment' => 'Replaced the washer and tested the tap.',
        ])
        ->assertSessionHasNoErrors();

    $serviceRequest->refresh();
    expect($serviceRequest->status)->toBe(RequestStatus::Completed)
        ->and($serviceRequest->completed_at)->not->toBeNull()
        ->and($serviceRequest->resolution_notes)->toBe('Replaced the washer and tested the tap.')
        ->and($serviceRequest->statusUpdates()->count())->toBe(2);

    Notification::assertSentToTimes($serviceRequest->requester, ServiceRequestStatusChanged::class, 2);
});

test('completing a job requires a description of the work done', function () {
    $officer = User::factory()->maintenanceOfficer()->create();
    $serviceRequest = ServiceRequest::factory()->assignedTo($officer, RequestStatus::InProgress)->create();

    $this->actingAs($officer)
        ->post(route('service-requests.status.store', $serviceRequest), ['status' => 'completed'])
        ->assertSessionHasErrors(['comment' => 'Please describe the work done before marking the job as completed.']);

    expect($serviceRequest->refresh()->status)->toBe(RequestStatus::InProgress);
});

test('officers cannot skip steps in the workflow', function () {
    $officer = User::factory()->maintenanceOfficer()->create();
    $serviceRequest = ServiceRequest::factory()->assignedTo($officer)->create();

    $this->actingAs($officer)
        ->post(route('service-requests.status.store', $serviceRequest), ['status' => 'completed', 'comment' => 'Done'])
        ->assertSessionHasErrors(['status' => 'A request that is Assigned cannot be moved to Completed.']);

    expect($serviceRequest->refresh()->status)->toBe(RequestStatus::Assigned);
});

test('officers cannot update jobs assigned to someone else', function () {
    $serviceRequest = ServiceRequest::factory()->assignedTo()->create();

    $this->actingAs(User::factory()->maintenanceOfficer()->create())
        ->post(route('service-requests.status.store', $serviceRequest), ['status' => 'in_progress'])
        ->assertForbidden();
});

test('requesters can cancel a request before work starts but not after', function () {
    $student = User::factory()->student()->create();
    $pendingRequest = ServiceRequest::factory()->for($student, 'requester')->create();
    $startedRequest = ServiceRequest::factory()->for($student, 'requester')->assignedTo(status: RequestStatus::InProgress)->create();

    $this->actingAs($student)
        ->post(route('service-requests.status.store', $pendingRequest), ['status' => 'cancelled', 'comment' => 'Fixed itself.'])
        ->assertSessionHasNoErrors();

    expect($pendingRequest->refresh()->status)->toBe(RequestStatus::Cancelled);
    Notification::assertNotSentTo($student, ServiceRequestStatusChanged::class);

    $this->actingAs($student)
        ->post(route('service-requests.status.store', $startedRequest), ['status' => 'cancelled'])
        ->assertForbidden();
});
