<?php

namespace App\Models;

use App\Enums\RequestStatus;
use Carbon\CarbonImmutable;
use Database\Factories\StatusUpdateFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $service_request_id
 * @property int|null $user_id
 * @property RequestStatus|null $from_status
 * @property RequestStatus $to_status
 * @property string|null $comment
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['service_request_id', 'user_id', 'from_status', 'to_status', 'comment'])]
class StatusUpdate extends Model
{
    /** @use HasFactory<StatusUpdateFactory> */
    use HasFactory;

    /**
     * The service request whose status changed.
     *
     * @return BelongsTo<ServiceRequest, $this>
     */
    public function serviceRequest(): BelongsTo
    {
        return $this->belongsTo(ServiceRequest::class);
    }

    /**
     * The user who changed the status.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'from_status' => RequestStatus::class,
            'to_status' => RequestStatus::class,
        ];
    }
}
