<?php

namespace App\Http\Middleware;

use App\Enums\RoleType;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Restricts a route to users holding one of the given roles, e.g. `role:administrator`.
 */
class EnsureUserHasRole
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $roleType = $request->user()?->roleType();

        $isAllowed = $roleType !== null && in_array($roleType, array_map(
            fn (string $role): RoleType => RoleType::from($role),
            $roles,
        ), true);

        abort_unless($isAllowed, Response::HTTP_FORBIDDEN, 'You do not have permission to access this page.');

        return $next($request);
    }
}
