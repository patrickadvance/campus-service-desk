<?php

use App\Enums\RoleType;
use App\Models\User;
use Laravel\Fortify\Features;

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::registration());
});

test('registration screen can be rendered', function () {
    $response = $this->get(route('register'));

    $response->assertOk();
});

test('new users can register as a student or member of staff', function (RoleType $role) {
    $response = $this->post(route('register.store'), [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'role' => $role->value,
        'department' => 'Computer Science',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));

    $user = User::firstWhere('email', 'test@example.com');
    expect($user->roleType())->toBe($role)
        ->and($user->department)->toBe('Computer Science');
})->with([RoleType::Student, RoleType::Staff]);

test('users cannot register themselves as officers or administrators', function (RoleType $role) {
    $response = $this->post(route('register.store'), [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'role' => $role->value,
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response->assertSessionHasErrors(['role' => 'Please choose either Student or Staff.']);
    $this->assertGuest();
})->with([RoleType::MaintenanceOfficer, RoleType::Administrator]);
