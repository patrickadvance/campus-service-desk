<?php

namespace App\Http\Resources;

use App\Models\StatusUpdate;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin StatusUpdate
 */
class StatusUpdateResource extends JsonResource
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
            'from_status' => $this->from_status ? ['value' => $this->from_status->value, 'label' => $this->from_status->label()] : null,
            'to_status' => ['value' => $this->to_status->value, 'label' => $this->to_status->label()],
            'comment' => $this->comment,
            'user' => $this->whenLoaded('user', fn () => $this->user ? ['id' => $this->user->id, 'name' => $this->user->name] : null),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
