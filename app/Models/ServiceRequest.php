<?php

namespace App\Models;

use App\Enums\RequestPriority;
use App\Enums\RequestStatus;
use App\Enums\RoleType;
use Carbon\CarbonImmutable;
use Database\Factories\ServiceRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * A maintenance complaint or service request raised by a student or staff member.
 *
 * @property int $id
 * @property string|null $reference
 * @property int $requester_id
 * @property int $request_category_id
 * @property string $title
 * @property string $description
 * @property string $location
 * @property RequestPriority $priority
 * @property RequestStatus $status
 * @property string|null $attachment_path
 * @property string|null $attachment_name
 * @property string|null $resolution_notes
 * @property CarbonImmutable|null $completed_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read User $requester
 * @property-read RequestCategory $category
 * @property-read Assignment|null $currentAssignment
 */
#[Fillable([
    'requester_id',
    'request_category_id',
    'title',
    'description',
    'location',
    'priority',
    'status',
    'attachment_path',
    'attachment_name',
    'resolution_notes',
    'completed_at',
])]
class ServiceRequest extends Model
{
    /** @use HasFactory<ServiceRequestFactory> */
    use HasFactory;

    /**
     * The model's default values for attributes.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'pending',
        'priority' => 'medium',
    ];

    /**
     * Bootstrap the model and its traits.
     */
    protected static function booted(): void
    {
        static::created(function (ServiceRequest $serviceRequest): void {
            if ($serviceRequest->reference === null) {
                $serviceRequest->forceFill([
                    'reference' => sprintf('SR-%s-%05d', $serviceRequest->created_at?->format('Y') ?? now()->format('Y'), $serviceRequest->id),
                ])->saveQuietly();
            }
        });
    }

    /**
     * The student or staff member who raised the request.
     *
     * @return BelongsTo<User, $this>
     */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    /**
     * The category the request was filed under.
     *
     * @return BelongsTo<RequestCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(RequestCategory::class, 'request_category_id');
    }

    /**
     * Every assignment the request has had, including reassignments.
     *
     * @return HasMany<Assignment, $this>
     */
    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class);
    }

    /**
     * The most recent assignment, which identifies the responsible officer.
     *
     * @return HasOne<Assignment, $this>
     */
    public function currentAssignment(): HasOne
    {
        return $this->hasOne(Assignment::class)->latestOfMany();
    }

    /**
     * The status history of the request.
     *
     * @return HasMany<StatusUpdate, $this>
     */
    public function statusUpdates(): HasMany
    {
        return $this->hasMany(StatusUpdate::class);
    }

    /**
     * Determine whether the given user is the officer currently assigned to the request.
     */
    public function isAssignedTo(User $user): bool
    {
        return $this->currentAssignment?->officer_id === $user->id;
    }

    /**
     * The statuses the given user may move this request to.
     *
     * Administrators may override the workflow, the assigned officer follows the
     * maintenance workflow, and the requester may only cancel unstarted work.
     *
     * @return array<int, RequestStatus>
     */
    public function availableStatusesFor(User $user): array
    {
        return match (true) {
            $user->isAdministrator() => $this->status->administratorTransitions(),
            $user->isMaintenanceOfficer() && $this->isAssignedTo($user) => $this->status->officerTransitions(),
            $this->requester_id === $user->id && $this->status->isCancellableByRequester() => [RequestStatus::Cancelled],
            default => [],
        };
    }

    /**
     * Limit the query to the requests the given user is allowed to see.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function visibleTo(Builder $query, User $user): void
    {
        match ($user->roleType()) {
            RoleType::Administrator => null,
            RoleType::MaintenanceOfficer => $query->whereHas(
                'currentAssignment',
                fn (Builder $assignment) => $assignment->where('officer_id', $user->id),
            ),
            default => $query->where('requester_id', $user->id),
        };
    }

    /**
     * Apply the search and filter options chosen on the request listing.
     *
     * @param  Builder<self>  $query
     * @param  array{search?: string|null, status?: string|null, priority?: string|null, category?: int|string|null, officer?: int|string|null, from?: string|null, to?: string|null}  $filters
     */
    #[Scope]
    protected function filter(Builder $query, array $filters): void
    {
        $query
            ->when($filters['search'] ?? null, function (Builder $query, string $search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('reference', 'like', "%{$search}%")
                        ->orWhere('title', 'like', "%{$search}%")
                        ->orWhere('location', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($filters['priority'] ?? null, fn (Builder $query, string $priority) => $query->where('priority', $priority))
            ->when($filters['category'] ?? null, fn (Builder $query, int|string $category) => $query->where('request_category_id', $category))
            ->when($filters['officer'] ?? null, fn (Builder $query, int|string $officer) => $query->whereHas(
                'currentAssignment',
                fn (Builder $assignment) => $assignment->where('officer_id', $officer),
            ))
            ->when($filters['from'] ?? null, fn (Builder $query, string $from) => $query->whereDate('created_at', '>=', $from))
            ->when($filters['to'] ?? null, fn (Builder $query, string $to) => $query->whereDate('created_at', '<=', $to));
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'priority' => RequestPriority::class,
            'status' => RequestStatus::class,
            'completed_at' => 'datetime',
        ];
    }
}
