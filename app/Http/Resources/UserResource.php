<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin User
 */
class UserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'department' => $this->department,
            'phone' => $this->phone,
            'is_active' => $this->is_active,
            'role' => $this->whenLoaded('role', fn () => $this->role ? [
                'slug' => $this->role->slug->value,
                'name' => $this->role->name,
            ] : null),
            'requests_count' => $this->whenCounted('serviceRequests'),
            'assignments_count' => $this->whenCounted('assignments'),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
