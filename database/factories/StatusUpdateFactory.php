<?php

namespace Database\Factories;

use App\Enums\RequestStatus;
use App\Models\ServiceRequest;
use App\Models\StatusUpdate;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StatusUpdate>
 */
class StatusUpdateFactory extends Factory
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
            'user_id' => User::factory(),
            'from_status' => RequestStatus::Pending,
            'to_status' => RequestStatus::Assigned,
            'comment' => fake()->optional()->sentence(),
        ];
    }
}
