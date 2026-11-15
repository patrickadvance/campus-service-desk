<?php

namespace Database\Factories;

use App\Enums\RequestPriority;
use App\Enums\RequestStatus;
use App\Models\Assignment;
use App\Models\RequestCategory;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ServiceRequest>
 */
class ServiceRequestFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'requester_id' => User::factory()->student(),
            'request_category_id' => RequestCategory::factory(),
            'title' => fake()->randomElement([
                'Ceiling fan not working',
                'Broken chair in lecture hall',
                'Leaking tap in bathroom',
                'No Wi-Fi signal in room',
                'Projector not displaying',
                'Faulty socket outlet',
                'Door lock is damaged',
                'Air conditioner leaking water',
            ]),
            'description' => fake()->paragraph(),
            'location' => fake()->randomElement(['Block A, Room 12', 'Hostel B, Room 204', 'Lecture Theatre 2', 'Library, Ground Floor', 'Admin Block, Office 5']),
            'priority' => fake()->randomElement(RequestPriority::cases()),
            'status' => RequestStatus::Pending,
        ];
    }

    /**
     * Indicate that the request has been assigned to the given (or a new) maintenance officer.
     */
    public function assignedTo(?User $officer = null, RequestStatus $status = RequestStatus::Assigned): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => $status,
        ])->afterCreating(function (ServiceRequest $serviceRequest) use ($officer): void {
            Assignment::factory()->create([
                'service_request_id' => $serviceRequest->id,
                'officer_id' => $officer->id ?? User::factory()->maintenanceOfficer(),
            ]);
        });
    }

    /**
     * Indicate that the request has been completed.
     */
    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => RequestStatus::Completed,
            'resolution_notes' => fake()->sentence(),
            'completed_at' => now(),
        ]);
    }
}
