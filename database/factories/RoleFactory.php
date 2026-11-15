<?php

namespace Database\Factories;

use App\Enums\RoleType;
use App\Models\Role;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Role>
 */
class RoleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $type = fake()->randomElement(RoleType::cases());

        return [
            'slug' => $type,
            'name' => $type->label(),
            'description' => $type->description(),
        ];
    }
}
