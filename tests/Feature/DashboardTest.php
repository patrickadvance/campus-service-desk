<?php

use App\Enums\RequestStatus;
use App\Models\ServiceRequest;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
});

test('each role is shown its own dashboard', function (string $state, string $component) {
    $user = User::factory()->{$state}()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->component($component));
})->with([
    'student' => ['student', 'dashboard/RequesterDashboard'],
    'staff' => ['staff', 'dashboard/RequesterDashboard'],
    'maintenance officer' => ['maintenanceOfficer', 'dashboard/OfficerDashboard'],
    'administrator' => ['administrator', 'dashboard/AdminDashboard'],
]);

test('the requester dashboard only counts the requester\'s own requests', function () {
    $student = User::factory()->student()->create();
    ServiceRequest::factory()->count(2)->for($student, 'requester')->create();
    ServiceRequest::factory()->for($student, 'requester')->completed()->create();
    ServiceRequest::factory()->count(4)->create();

    $this->actingAs($student)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('statusCounts.pending', 2)
            ->where('statusCounts.completed', 1)
            ->has('recentRequests', 3));
});

test('the officer dashboard lists only the officer\'s open jobs', function () {
    $officer = User::factory()->maintenanceOfficer()->create();
    ServiceRequest::factory()->assignedTo($officer)->create();
    ServiceRequest::factory()->assignedTo($officer, RequestStatus::InProgress)->create();
    ServiceRequest::factory()->assignedTo($officer, RequestStatus::Completed)->create(['completed_at' => now()]);
    ServiceRequest::factory()->assignedTo()->create();

    $this->actingAs($officer)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('activeJobs', 2)
            ->where('completedThisMonth', 1));
});

test('the administrator dashboard lists requests awaiting assignment', function () {
    $administrator = User::factory()->administrator()->create();
    ServiceRequest::factory()->count(3)->create();
    ServiceRequest::factory()->assignedTo()->create();

    $this->actingAs($administrator)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('unassignedRequests', 3)
            ->where('statusCounts.pending', 3)
            ->where('statusCounts.assigned', 1));
});
