<?php

namespace App\Enums;

use App\Concerns\HasEnumOptions;

/**
 * The roles a user of the service desk can hold.
 */
enum RoleType: string
{
    use HasEnumOptions;

    case Student = 'student';
    case Staff = 'staff';
    case MaintenanceOfficer = 'maintenance_officer';
    case Administrator = 'administrator';

    /**
     * Get the human-readable name of the role.
     */
    public function label(): string
    {
        return match ($this) {
            self::Student => 'Student',
            self::Staff => 'Staff',
            self::MaintenanceOfficer => 'Maintenance Officer',
            self::Administrator => 'Administrator',
        };
    }

    /**
     * Get a short description of what the role can do.
     */
    public function description(): string
    {
        return match ($this) {
            self::Student => 'Submits and tracks maintenance requests for hostels, classrooms and campus facilities.',
            self::Staff => 'Submits and tracks maintenance requests for offices, lecture halls and campus facilities.',
            self::MaintenanceOfficer => 'Works on assigned requests, records progress and marks jobs as completed.',
            self::Administrator => 'Manages users, assigns requests to officers, monitors progress and generates reports.',
        };
    }

    /**
     * Determine whether the role submits service requests.
     */
    public function isRequester(): bool
    {
        return in_array($this, [self::Student, self::Staff], true);
    }

    /**
     * The roles a member of the public may choose when registering.
     *
     * @return array<int, self>
     */
    public static function selfRegistrable(): array
    {
        return [self::Student, self::Staff];
    }
}
