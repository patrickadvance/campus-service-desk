<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthTokenController extends Controller
{
    /**
     * Exchange an email and password for a bearer token.
     */
    public function store(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::query()->where('email', strtolower($credentials['email']))->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        if (! $user->is_active) {
            throw ValidationException::withMessages(['email' => 'Your account has been deactivated. Please contact the administrator.']);
        }

        $token = $user->issueApiToken();

        ActivityLog::record('auth.api_token_issued', 'Signed in to the API.', user: $user);

        return response()->json([
            'token_type' => 'Bearer',
            'access_token' => $token,
            'user' => new UserResource($user->load('role')),
        ], 201);
    }

    /**
     * Return the authenticated user.
     */
    public function show(Request $request): UserResource
    {
        return new UserResource($request->user()->load('role'));
    }

    /**
     * Revoke the current bearer token.
     */
    public function destroy(Request $request): JsonResponse
    {
        $request->user()->revokeApiToken();

        ActivityLog::record('auth.api_token_revoked', 'Signed out of the API.');

        return response()->json(['message' => 'Token revoked.']);
    }
}
