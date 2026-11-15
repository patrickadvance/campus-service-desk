<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Enums\RoleType;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * Validate and create a newly registered user.
     *
     * Self-registration is limited to students and staff; officer and administrator
     * accounts are created by an administrator.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        Validator::make($input, [
            ...$this->profileRules(),
            'role' => ['required', Rule::enum(RoleType::class)->only(RoleType::selfRegistrable())],
            'department' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => $this->passwordRules(),
        ], [
            'role.required' => 'Please tell us whether you are a student or a member of staff.',
            'role.enum' => 'Please choose either Student or Staff.',
        ])->validate();

        $user = new User([
            'name' => $input['name'],
            'email' => $input['email'],
            'department' => $input['department'] ?? null,
            'phone' => $input['phone'] ?? null,
            'password' => $input['password'],
        ]);

        $user->assignRole(RoleType::from($input['role']))->save();

        ActivityLog::record('user.registered', "Registered as a {$user->role->name}.", $user, user: $user);

        return $user;
    }
}
