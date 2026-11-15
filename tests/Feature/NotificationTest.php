<?php

use App\Models\ServiceRequest;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('assigning a request creates an in-app notification for the officer', function () {
    $officer = User::factory()->maintenanceOfficer()->create();
    $serviceRequest = ServiceRequest::factory()->create();

    $this->actingAs(User::factory()->administrator()->create())
        ->post(route('service-requests.assignment.store', $serviceRequest), ['officer_id' => $officer->id]);

    $this->actingAs($officer)
        ->get(route('notifications.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('notifications/Index')
            ->where('unreadNotificationsCount', 1)
            ->has('notifications.data', 1)
            ->where('notifications.data.0.title', 'New job assigned'));
});

test('opening a notification marks it read and shows the request', function () {
    $officer = User::factory()->maintenanceOfficer()->create();
    $serviceRequest = ServiceRequest::factory()->create();

    $this->actingAs(User::factory()->administrator()->create())
        ->post(route('service-requests.assignment.store', $serviceRequest), ['officer_id' => $officer->id]);

    $notification = $officer->notifications()->sole();

    $this->actingAs($officer)
        ->post(route('notifications.read', $notification->id))
        ->assertRedirect(route('service-requests.show', $serviceRequest));

    expect($notification->refresh()->read_at)->not->toBeNull();
});

test('users cannot read other users\' notifications', function () {
    $officer = User::factory()->maintenanceOfficer()->create();
    $serviceRequest = ServiceRequest::factory()->create();

    $this->actingAs(User::factory()->administrator()->create())
        ->post(route('service-requests.assignment.store', $serviceRequest), ['officer_id' => $officer->id]);

    $this->actingAs(User::factory()->student()->create())
        ->post(route('notifications.read', $officer->notifications()->sole()->id))
        ->assertNotFound();
});

test('all notifications can be marked as read', function () {
    $student = User::factory()->student()->create();
    $officer = User::factory()->maintenanceOfficer()->create();
    $administrator = User::factory()->administrator()->create();

    foreach (ServiceRequest::factory()->count(2)->for($student, 'requester')->create() as $serviceRequest) {
        $this->actingAs($administrator)
            ->post(route('service-requests.assignment.store', $serviceRequest), ['officer_id' => $officer->id]);
    }

    expect($student->unreadNotifications()->count())->toBe(2);

    $this->actingAs($student)->post(route('notifications.read-all'));

    expect($student->unreadNotifications()->count())->toBe(0);
});
