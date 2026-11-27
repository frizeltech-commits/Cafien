<?php

namespace App\Models;

use App\Support\UserRole;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Mass-assignable attributes.
     * Note: role_id is intentionally excluded to prevent client-side mass-assignment privilege escalation.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    /**
     * Always eager-load role relation so role checks never incur N+1 queries.
     *
     * @var array<int, string>
     */
    protected $with = [
        'role',
    ];

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function roleSlug(): ?string
    {
        $slug = $this->role?->slug;

        return UserRole::isValid($slug) ? $slug : null;
    }

    public function roleLabel(): string
    {
        return UserRole::label($this->roleSlug());
    }

    /**
     * @param  string|array<int, string>  $roles
     */
    public function hasRole(string|array $roles): bool
    {
        $currentRole = $this->roleSlug();

        if ($currentRole === null) {
            return false;
        }

        $allowed = is_array($roles) ? $roles : [$roles];

        return in_array($currentRole, $allowed, true);
    }

    public function isInternalUser(): bool
    {
        return $this->hasRole(UserRole::INTERNAL);
    }

    public function dashboardRouteName(): string
    {
        return UserRole::dashboardRouteName($this->roleSlug());
    }

    /**
     * Assign a canonical role by slug on the server side.
     */
    public function assignRole(string $slug): void
    {
        if (! UserRole::isValid($slug)) {
            throw new \InvalidArgumentException("Unsupported role slug: {$slug}");
        }

        $definitions = UserRole::definitions();

        $role = Role::query()->firstOrCreate(
            ['slug' => $slug],
            [
                'name' => $definitions[$slug]['name'],
                'description' => $definitions[$slug]['description'],
            ]
        );

        $this->role()->associate($role);
        $this->save();
    }

    /**
     * Determine whether this user is permitted to be redirected to a given internal path.
     */
    public function canAccessIntendedPath(string $path): bool
    {
        $normalized = '/'.ltrim($path, '/');

        if (str_starts_with($normalized, '/owner')) {
            return $this->hasRole(UserRole::OWNER);
        }

        if (str_starts_with($normalized, '/admin')) {
            return $this->hasRole(UserRole::ADMIN);
        }

        if (str_starts_with($normalized, '/staff')) {
            return $this->hasRole(UserRole::STAFF);
        }

        if (str_starts_with($normalized, '/customer')) {
            return $this->hasRole(UserRole::CUSTOMER);
        }

        if (
            str_starts_with($normalized, '/manage/monitoring')
            || str_starts_with($normalized, '/manage/reports')
            || str_starts_with($normalized, '/manage/tables')
            || str_starts_with($normalized, '/manage/reservations')
        ) {
            return $this->hasRole(UserRole::INTERNAL);
        }

        if (str_starts_with($normalized, '/manage')) {
            return $this->hasRole([UserRole::OWNER, UserRole::ADMIN]);
        }

        if ($normalized === '/profile' || $normalized === '/reservation') {
            return true;
        }

        return false;
    }
}
