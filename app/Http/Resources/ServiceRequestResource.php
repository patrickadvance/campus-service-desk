<?php

namespace App\Http\Resources;

use App\Models\ServiceRequest;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ServiceRequest
 */
class ServiceRequestResource extends JsonResource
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
            'reference' => $this->reference,
            'title' => $this->title,
            'description' => $this->description,
            'location' => $this->location,
            'priority' => ['value' => $this->priority->value, 'label' => $this->priority->label()],
            'status' => ['value' => $this->status->value, 'label' => $this->status->label()],
            'category' => $this->whenLoaded('category', fn () => ['id' => $this->category->id, 'name' => $this->category->name]),
            'requester' => $this->whenLoaded('requester', fn () => [
                'id' => $this->requester->id,
                'name' => $this->requester->name,
                'email' => $this->requester->email,
                'department' => $this->requester->department,
            ]),
            'assigned_officer' => $this->whenLoaded('currentAssignment', fn () => $this->currentAssignment?->officer ? [
                'id' => $this->currentAssignment->officer->id,
                'name' => $this->currentAssignment->officer->name,
            ] : null),
            'attachment' => $this->attachment_path ? [
                'name' => $this->attachment_name,
                'url' => route($request->is('api/*') ? 'api.v1.service-requests.attachment' : 'service-requests.attachment', $this->resource),
                'is_image' => in_array(strtolower(pathinfo($this->attachment_path, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'webp'], true),
            ] : null,
            'resolution_notes' => $this->resolution_notes,
            'status_updates' => $this->whenLoaded('statusUpdates', fn () => StatusUpdateResource::collection($this->statusUpdates)->resolve($request)),
            'assignments' => $this->whenLoaded('assignments', fn () => AssignmentResource::collection($this->assignments)->resolve($request)),
            'completed_at' => $this->completed_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
