<?php

use App\Enums\RoleType;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('non-administrators cannot open the administration area', function (string $routeName) {
    $this->actingAs(User::factory()->maintenanceOfficer()->create())
        ->get(route($routeName))
        ->assertForbidden();
})->with(['admin.users.index', 'admin.categories.index', 'admin.activity.index', 'reports.index']);

test('administrators can search users by name and filter by role', function () {
    $administrator = User::factory()->administrator()->create(['name' => 'Ada Admin']);
    User::factory()->maintenanceOfficer()->create(['name' => 'Olu Officer']);
    User::factory()->student()->create(['name' => 'Olu Student']);

    $this->actingAs($administrator)
        ->get(route('admin.users.index', ['search' => 'Olu', 'role' => 'maintenance_officer']))
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/users/Index')
            ->has('users.data', 1)
            ->where('users.data.0.name', 'Olu Officer'));
});

test('administrators can create a maintenance officer account', function () {
    $administrator = User::factory()->administrator()->create();

    $this->actingAs($administrator)
        ->post(route('admin.users.store'), [
            'name' => 'New Officer',
            'email' => 'New.Officer@Campus.test',
            'role' => 'maintenance_officer',
            'department' => 'Works',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])
        ->assertRedirect(route('admin.users.index'));

    $officer = User::firstWhere('email', 'new.officer@campus.test');
    expect($officer->roleType())->toBe(RoleType::MaintenanceOfficer)
        ->and($officer->email_verified_at)->not->toBeNull();

    $this->assertDatabaseHas('activity_logs', ['action' => 'user.created', 'subject_id' => $officer->id]);
});

test('administrators can change a user\'s role and deactivate them', function () {
    $administrator = User::factory()->administrator()->create();
    $user = User::factory()->student()->create();
    $user->issueApiToken();

    $this->actingAs($administrator)
        ->put(route('admin.users.update', $user), [
            'name' => $user->name,
            'email' => $user->email,
            'role' => 'staff',
            'is_active' => '0',
        ])
        ->assertRedirect(route('admin.users.index'));

    $user->refresh();
    expect($user->roleType())->toBe(RoleType::Staff)
        ->and($user->is_active)->toBeFalse()
        ->and($user->api_token)->toBeNull();
});

test('administrators cannot demote or deactivate themselves', function () {
    $administrator = User::factory()->administrator()->create();

    $this->actingAs($administrator)
        ->put(route('admin.users.update', $administrator), [
            'name' => $administrator->name,
            'email' => $administrator->email,
            'role' => 'student',
            'is_active' => '0',
        ])
        ->assertSessionHasErrors([
            'role' => 'You cannot remove your own administrator role.',
            'is_active' => 'You cannot deactivate your own account.',
        ]);

    expect($administrator->refresh()->isAdministrator())->toBeTrue();
});
