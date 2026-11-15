<?php

use App\Models\User;

test('users can exchange their credentials for a bearer token', function () {
    $user = User::factory()->student()->create();

    $response = $this->postJson(route('api.v1.auth.token'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $response->assertCreated()
        ->assertJsonPath('token_type', 'Bearer')
        ->assertJsonPath('user.email', $user->email)
        ->assertJsonPath('user.role.slug', 'student')
        ->assertJsonMissingPath('user.api_token');

    $token = $response->json('access_token');
    expect($user->refresh()->api_token)->toBe(hash('sha256', $token));
});

test('invalid credentials are rejected', function () {
    $user = User::factory()->create();

    $this->postJson(route('api.v1.auth.token'), ['email' => $user->email, 'password' => 'wrong-password'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['email' => 'These credentials do not match our records.']);
});

test('deactivated users cannot obtain a token', function () {
    $user = User::factory()->inactive()->create();

    $this->postJson(route('api.v1.auth.token'), ['email' => $user->email, 'password' => 'password'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('email');
});

test('requests without a valid token are unauthorised', function () {
    $this->getJson(route('api.v1.service-requests.index'))->assertUnauthorized();

    $this->withToken('not-a-real-token')
        ->getJson(route('api.v1.service-requests.index'))
        ->assertUnauthorized();
});

test('the token identifies the user and can be revoked', function () {
    $user = User::factory()->staff()->create();
    $token = $user->issueApiToken();

    $this->withToken($token)
        ->getJson(route('api.v1.auth.user'))
        ->assertOk()
        ->assertJsonPath('data.id', $user->id)
        ->assertJsonPath('data.role.slug', 'staff');

    $this->withToken($token)->deleteJson(route('api.v1.auth.logout'))->assertOk();

    expect($user->refresh()->api_token)->toBeNull();
});

test('tokens of deactivated users stop working', function () {
    $user = User::factory()->student()->create();
    $token = $user->issueApiToken();
    $user->forceFill(['is_active' => false])->save();

    $this->withToken($token)
        ->getJson(route('api.v1.service-requests.index'))
        ->assertForbidden();
});

test('token requests are rate limited', function () {
    $user = User::factory()->create();

    foreach (range(1, 5) as $attempt) {
        $this->postJson(route('api.v1.auth.token'), ['email' => $user->email, 'password' => 'wrong']);
    }

    $this->postJson(route('api.v1.auth.token'), ['email' => $user->email, 'password' => 'wrong'])
        ->assertTooManyRequests();
});
