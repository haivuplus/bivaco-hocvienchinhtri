<?php

namespace App\Services;

use App\Models\Position;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PositionService
{
    public function paginate(array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $search = trim((string) ($filters['search'] ?? ''));

        return Position::query()
            ->withCount('users')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('slug', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function create(array $data): Position
    {
        $name = trim((string) $data['name']);

        return Position::query()->create([
            'name' => $name,
            'slug' => $this->uniqueSlug($name),
        ]);
    }

    public function update(Position $position, array $data): Position
    {
        $name = trim((string) $data['name']);

        $position->update([
            'name' => $name,
            'slug' => $this->uniqueSlug($name, $position->id),
        ]);

        return $position->refresh();
    }

    public function delete(Position $position): void
    {
        if ($position->users()->exists()) {
            throw ValidationException::withMessages([
                'position' => __('Cannot delete a position that is assigned to users.'),
            ]);
        }

        $position->delete();
    }

    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name);
        if ($base === '') {
            $base = 'position';
        }
        $base = Str::limit($base, 120, '');

        $slug = $base;
        $counter = 2;

        while (
            Position::query()
                ->where('slug', $slug)
                ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
