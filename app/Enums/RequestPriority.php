<?php

namespace App\Enums;

use App\Concerns\HasEnumOptions;

/**
 * How urgently a service request must be attended to.
 */
enum RequestPriority: string
{
    use HasEnumOptions;

    case Low = 'low';
    case Medium = 'medium';
    case High = 'high';
    case Urgent = 'urgent';

    /**
     * Get the human-readable name of the priority.
     */
    public function label(): string
    {
        return match ($this) {
            self::Low => 'Low',
            self::Medium => 'Medium',
            self::High => 'High',
            self::Urgent => 'Urgent',
        };
    }
}
