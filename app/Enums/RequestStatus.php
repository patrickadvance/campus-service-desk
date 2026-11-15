<?php

namespace App\Enums;

use App\Concerns\HasEnumOptions;

/**
 * The lifecycle states of a service request.
 */
enum RequestStatus: string
{
    use HasEnumOptions;

    case Pending = 'pending';
    case Assigned = 'assigned';
    case InProgress = 'in_progress';
    case OnHold = 'on_hold';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    /**
     * Get the human-readable name of the status.
     */
    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Assigned => 'Assigned',
            self::InProgress => 'In Progress',
            self::OnHold => 'On Hold',
            self::Completed => 'Completed',
            self::Cancelled => 'Cancelled',
        };
    }

    /**
     * Determine whether the request has reached a final state.
     */
    public function isClosed(): bool
    {
        return in_array($this, [self::Completed, self::Cancelled], true);
    }

    /**
     * The statuses a maintenance officer may move a request to from this status.
     *
     * @return array<int, self>
     */
    public function officerTransitions(): array
    {
        return match ($this) {
            self::Assigned => [self::InProgress, self::OnHold],
            self::InProgress => [self::OnHold, self::Completed],
            self::OnHold => [self::InProgress, self::Completed],
            default => [],
        };
    }

    /**
     * The statuses an administrator may move a request to from this status.
     *
     * Administrators may override the workflow, except that a request can only
     * be marked as assigned through the assignment process.
     *
     * @return array<int, self>
     */
    public function administratorTransitions(): array
    {
        return array_values(array_filter(
            self::cases(),
            fn (self $status): bool => $status !== $this && $status !== self::Assigned,
        ));
    }

    /**
     * Determine whether the requester may still cancel a request in this status.
     */
    public function isCancellableByRequester(): bool
    {
        return in_array($this, [self::Pending, self::Assigned], true);
    }

    /**
     * Get the statuses that represent open (unfinished) work.
     *
     * @return array<int, self>
     */
    public static function open(): array
    {
        return [self::Pending, self::Assigned, self::InProgress, self::OnHold];
    }
}
