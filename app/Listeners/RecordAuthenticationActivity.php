<?php

namespace App\Listeners;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;

/**
 * Writes sign-ins, sign-outs and failed sign-in attempts to the audit trail.
 */
class RecordAuthenticationActivity
{
    /**
     * Record a successful sign-in.
     */
    public function handleLogin(Login $event): void
    {
        if ($event->user instanceof User) {
            ActivityLog::record('auth.login', 'Signed in.', user: $event->user);
        }
    }

    /**
     * Record a sign-out.
     */
    public function handleLogout(Logout $event): void
    {
        if ($event->user instanceof User) {
            ActivityLog::record('auth.logout', 'Signed out.', user: $event->user);
        }
    }

    /**
     * Record a failed sign-in attempt against an existing account.
     */
    public function handleFailed(Failed $event): void
    {
        if ($event->user instanceof User) {
            ActivityLog::record('auth.failed', 'Failed sign-in attempt.', user: $event->user);
        }
    }
}
