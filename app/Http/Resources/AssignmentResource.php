<?php

namespace App\Http\Resources;

use App\Models\Assignment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Assignment
 */
class AssignmentResource extends JsonResource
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
            'officer' => $this->whenLoaded('officer', fn () => ['id' => $this->officer->id, 'name' => $this->officer->name, 'phone' => $this->officer->phone]),
            'assigned_by' => $this->whenLoaded('assignedBy', fn () => $this->assignedBy ? ['id' => $this->assignedBy->id, 'name' => $this->assignedBy->name] : null),
            'notes' => $this->notes,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
