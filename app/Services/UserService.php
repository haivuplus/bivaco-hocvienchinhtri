<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class UserService
{
    public function paginate(array $filters): LengthAwarePaginator
    {
        return User::query()
            ->with(['role:id,name,label', 'position:id,name', 'rank:id,name', 'unit:id,code,name'])
            ->when($filters['search'] ?? null, function ($query, string $search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('username', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when(array_key_exists('unit_id', $filters) && $filters['unit_id'] !== null && $filters['unit_id'] !== '', function ($query) use ($filters) {
                if ($filters['unit_id'] === 'all_units') {
                    $query->whereNull('unit_id');
                } else {
                    $query->where('unit_id', $filters['unit_id']);
                }
            })
            ->when($filters['role_id'] ?? null, fn ($query, $roleId) => $query->where('role_id', $roleId))
            ->when($filters['position_id'] ?? null, fn ($query, $positionId) => $query->where('position_id', $positionId))
            ->when($filters['rank_id'] ?? null, fn ($query, $rankId) => $query->where('rank_id', $rankId))
            ->when(array_key_exists('is_active', $filters) && $filters['is_active'] !== null && $filters['is_active'] !== '', function ($query) use ($filters) {
                $query->where('is_active', (bool) $filters['is_active']);
            })
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString();
    }

    public function create(array $data): User
    {
        return User::query()->create([
            'name' => $data['name'],
            'username' => $data['username'],
            'email' => $data['email'] ?? ($data['username'].'@warehouse.local'),
            'password' => Hash::make($data['password']),
            'role_id' => $data['role_id'],
            'position_id' => ! empty($data['position_id']) ? $data['position_id'] : null,
            'rank_id' => ! empty($data['rank_id']) ? $data['rank_id'] : null,
            'unit_id' => ! empty($data['unit_id']) ? $data['unit_id'] : null,
            'is_active' => (bool) ($data['is_active'] ?? true),
            'expires_at' => $data['expires_at'] ?? null,
        ]);
    }

    public function update(User $user, array $data, User $actor): User
    {
        if ($user->id === $actor->id && isset($data['is_active']) && ! (bool) $data['is_active']) {
            throw ValidationException::withMessages([
                'is_active' => __('You cannot deactivate your own account.'),
            ]);
        }

        $payload = [
            'name' => $data['name'],
            'username' => $data['username'],
            'email' => $data['email'] ?? $user->email,
            'role_id' => $data['role_id'],
            'position_id' => ! empty($data['position_id']) ? $data['position_id'] : null,
            'rank_id' => ! empty($data['rank_id']) ? $data['rank_id'] : null,
            'unit_id' => ! empty($data['unit_id']) ? $data['unit_id'] : null,
            'is_active' => (bool) ($data['is_active'] ?? $user->is_active),
            'expires_at' => $data['expires_at'] ?? null,
        ];

        if (! empty($data['password'])) {
            $payload['password'] = Hash::make($data['password']);
        }

        $user->update($payload);
        $user->clearPermissionCache();

        return $user->refresh();
    }

    public function toggleStatus(User $user, User $actor): User
    {
        if ($user->id === $actor->id) {
            throw ValidationException::withMessages([
                'user' => __('You cannot lock your own account.'),
            ]);
        }

        $user->update(['is_active' => ! $user->is_active]);

        return $user->refresh();
    }

    public function delete(User $user, User $actor): void
    {
        if ($user->id === $actor->id) {
            throw ValidationException::withMessages([
                'user' => __('You cannot delete your own account.'),
            ]);
        }

        $user->delete();
    }
}
