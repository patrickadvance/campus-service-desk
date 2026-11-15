<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RoleType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    /**
     * List, search and filter user accounts.
     */
    public function index(Request $request): Response
    {
        $filters = array_filter($request->only(['search', 'role', 'status']), fn (mixed $value): bool => is_string($value) && $value !== '');
        $role = RoleType::tryFrom($filters['role'] ?? '');

        $users = User::query()
            ->with('role')
            ->withCount(['serviceRequests', 'assignments'])
            ->when($filters['search'] ?? null, fn (Builder $query, string $search) => $query->where(
                fn (Builder $query) => $query->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('department', 'like', "%{$search}%"),
            ))
            ->when($role, fn (Builder $query, RoleType $role) => $query->withRole($role))
            ->when(($filters['status'] ?? null) === 'active', fn (Builder $query) => $query->where('is_active', true))
            ->when(($filters['status'] ?? null) === 'inactive', fn (Builder $query) => $query->where('is_active', false))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('admin/users/Index', [
            'users' => UserResource::collection($users),
            'filters' => (object) $filters,
            'roles' => RoleType::options(),
        ]);
    }

    /**
     * Show the form for creating an account (e.g. a new maintenance officer).
     */
    public function create(): Response
    {
        return Inertia::render('admin/users/Create', [
            'roles' => RoleType::options(),
        ]);
    }

    /**
     * Create an account on behalf of a user.
     */
    public function store(StoreUserRequest $request): RedirectResponse
    {
        $user = new User($request->safe()->only(['name', 'email', 'department', 'phone', 'password']));
        $user->assignRole($request->enum('role', RoleType::class));
        $user->email_verified_at = now();
        $user->save();

        ActivityLog::record('user.created', "Created the {$user->role->name} account for {$user->name}.", $user);

        Inertia::flash('toast', ['type' => 'success', 'message' => "Account created for {$user->name}."]);

        return to_route('admin.users.index');
    }

    /**
     * Show the form for editing an account.
     */
    public function edit(User $user): Response
    {
        return Inertia::render('admin/users/Edit', [
            'user' => (new UserResource($user->load('role')))->resolve(),
            'roles' => RoleType::options(),
            'isSelf' => $user->is(request()->user()),
        ]);
    }

    /**
     * Update an account's details, role or status.
     */
    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $previousRole = $user->role?->name;

        $user->fill($request->safe()->only(['name', 'email', 'department', 'phone']));
        $user->is_active = $request->boolean('is_active');
        $user->assignRole($request->enum('role', RoleType::class));

        if (! $user->is_active) {
            $user->api_token = null;
        }

        $changes = array_keys($user->getDirty());
        $user->save();

        ActivityLog::record('user.updated', "Updated the account of {$user->name}.", $user, [
            'changed' => $changes,
            'previous_role' => $previousRole,
            'role' => $user->role?->name,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$user->name}'s account updated."]);

        return to_route('admin.users.index');
    }
}
