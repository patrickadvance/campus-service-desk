<?php

namespace Database\Factories;

use App\Models\Assignment;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Assignment>
 */
class AssignmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'service_request_id' => ServiceRequest::factory(),
            'officer_id' => User::factory()->maintenanceOfficer(),
            'assigned_by_id' => User::factory()->administrator(),
            'notes' => fake()->optional()->sentence(),
        ];
    }
}
