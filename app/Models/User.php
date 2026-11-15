<?php

namespace App\Models;

use App\Enums\RoleType;
use Carbon\CarbonImmutable;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property int|null $role_id
 * @property string $name
 * @property string $email
 * @property string|null $department
 * @property string|null $phone
 * @property bool $is_active
 * @property CarbonImmutable|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property CarbonImmutable|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property string|null $api_token
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Role|null $role
 */
#[Fillable(['name', 'email', 'password', 'department', 'phone'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token', 'api_token'])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /**
     * The model's default values for attributes.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_active' => true,
    ];

    /**
     * The role the user holds.
     *
     * @return BelongsTo<Role, $this>
     */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    /**
     * The service requests the user has raised.
     *
     * @return HasMany<ServiceRequest, $this>
     */
    public function serviceRequests(): HasMany
    {
        return $this->hasMany(ServiceRequest::class, 'requester_id');
    }

    /**
     * The assignments the user has received as a maintenance officer.
     *
     * @return HasMany<Assignment, $this>
     */
    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class, 'officer_id');
    }

    /**
     * Get the type of role the user holds.
     */
    public function roleType(): ?RoleType
    {
        return $this->role?->slug;
    }

    /**
     * Determine whether the user holds the given role.
     */
    public function hasRole(RoleType $type): bool
    {
        return $this->roleType() === $type;
    }

    /**
     * Determine whether the user is an administrator.
     */
    public function isAdministrator(): bool
    {
        return $this->hasRole(RoleType::Administrator);
    }

    /**
     * Determine whether the user is a maintenance officer.
     */
    public function isMaintenanceOfficer(): bool
    {
        return $this->hasRole(RoleType::MaintenanceOfficer);
    }

    /**
     * Determine whether the user is a student or staff member who raises requests.
     */
    public function isRequester(): bool
    {
        return $this->roleType()?->isRequester() ?? false;
    }

    /**
     * Give the user the given role.
     */
    public function assignRole(RoleType $type): static
    {
        $this->role()->associate(Role::for($type));

        return $this;
    }

    /**
     * Issue a new API token, replacing any token issued before.
     *
     * Only a SHA-256 hash of the token is stored, so the plain-text value is
     * returned once and cannot be recovered later.
     */
    public function issueApiToken(): string
    {
        $plainTextToken = Str::random(60);

        $this->forceFill(['api_token' => hash('sha256', $plainTextToken)])->save();

        return $plainTextToken;
    }

    /**
     * Revoke the user's API token.
     */
    public function revokeApiToken(): void
    {
        $this->forceFill(['api_token' => null])->save();
    }

    /**
     * Limit the query to users holding the given role.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withRole(Builder $query, RoleType $type): void
    {
        $query->whereHas('role', fn (Builder $role) => $role->where('slug', $type->value));
    }

    /**
     * Limit the query to users whose accounts are active.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }
}
