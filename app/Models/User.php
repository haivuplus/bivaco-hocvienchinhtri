<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'name',
    'username',
    'email',
    'password',
    'role_id',
    'position_id',
    'rank_id',
    'unit_id',
    'is_active',
    'expires_at',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /** @var array<int, string>|null */
    protected ?array $cachedPermissionNames = null;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'expires_at' => 'datetime',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class);
    }

    public function rank(): BelongsTo
    {
        return $this->belongsTo(Rank::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function isActiveAccount(): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->expires_at !== null && $this->expires_at->isPast()) {
            return false;
        }

        return true;
    }

    public function canAccessUnit(?int $unitId): bool
    {
        if ($this->unit_id === null) {
            return true;
        }

        return $unitId !== null && (int) $this->unit_id === (int) $unitId;
    }

    public function hasPermission(string|array $permissions): bool
    {
        $targets = is_array($permissions) ? $permissions : [$permissions];

        if (empty($targets) || $this->role_id === null) {
            return false;
        }

        $held = $this->getPermissionNames();

        foreach ($targets as $permission) {
            if (in_array($permission, $held, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<int, string>
     */
    public function getPermissionNames(): array
    {
        if ($this->cachedPermissionNames !== null) {
            return $this->cachedPermissionNames;
        }

        if ($this->role_id === null) {
            return $this->cachedPermissionNames = [];
        }

        if ($this->relationLoaded('role') && $this->role?->relationLoaded('permissions')) {
            return $this->cachedPermissionNames = $this->role->permissions->pluck('name')->all();
        }

        return $this->cachedPermissionNames = Permission::query()
            ->whereHas('roles', fn ($q) => $q->where('roles.id', $this->role_id))
            ->pluck('name')
            ->all();
    }

    public function clearPermissionCache(): void
    {
        $this->cachedPermissionNames = null;
    }
}
