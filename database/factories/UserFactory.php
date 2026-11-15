<?php

namespace Database\Factories;

use App\Enums\RoleType;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'role_id' => fn () => Role::for(RoleType::Student)->id,
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'department' => fake()->randomElement(['Computer Science', 'Accounting', 'Mass Communication', 'Nursing', 'Economics', 'Information Technology']),
            'phone' => fake()->numerify('080########'),
            'is_active' => true,
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    /**
     * Indicate that the model has two-factor authentication configured.
     */
    public function withTwoFactor(): static
    {
        return $this->state(fn (array $attributes) => [
            'two_factor_secret' => encrypt('secret'),
            'two_factor_recovery_codes' => encrypt(json_encode(['recovery-code-1'])),
            'two_factor_confirmed_at' => now(),
        ]);
    }

    /**
     * Indicate that the user is a student.
     */
    public function student(): static
    {
        return $this->withRole(RoleType::Student);
    }

    /**
     * Indicate that the user is a member of staff.
     */
    public function staff(): static
    {
        return $this->withRole(RoleType::Staff);
    }

    /**
     * Indicate that the user is a maintenance officer.
     */
    public function maintenanceOfficer(): static
    {
        return $this->withRole(RoleType::MaintenanceOfficer)->state(fn (array $attributes) => [
            'department' => 'Works and Maintenance',
        ]);
    }

    /**
     * Indicate that the user is an administrator.
     */
    public function administrator(): static
    {
        return $this->withRole(RoleType::Administrator)->state(fn (array $attributes) => [
            'department' => 'Facilities Management',
        ]);
    }

    /**
     * Indicate that the user's account has been deactivated.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }

    /**
     * Give the user the given role.
     */
    public function withRole(RoleType $type): static
    {
        return $this->state(fn (array $attributes) => [
            'role_id' => fn () => Role::for($type)->id,
        ]);
    }
}
