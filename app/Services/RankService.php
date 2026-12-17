<?php

namespace App\Services;

use App\Models\Rank;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RankService
{
    public function paginate(array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $search = trim((string) ($filters['search'] ?? ''));

        return Rank::query()
            ->withCount('users')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('slug', 'like', "%{$search}%");
                });
            })
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function create(array $data): Rank
    {
        $name = trim((string) $data['name']);

        return Rank::query()->create([
            'name' => $name,
            'slug' => $this->uniqueSlug($name),
        ]);
    }

    public function update(Rank $rank, array $data): Rank
    {
        $name = trim((string) $data['name']);

        $rank->update([
            'name' => $name,
            'slug' => $this->uniqueSlug($name, $rank->id),
        ]);

        return $rank->refresh();
    }

    public function delete(Rank $rank): void
    {
        if ($rank->users()->exists()) {
            throw ValidationException::withMessages([
                'rank' => __('Cannot delete a rank that is assigned to users.'),
            ]);
        }

        $rank->delete();
    }

    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name);
        if ($base === '') {
            $base = 'rank';
        }
        $base = Str::limit($base, 120, '');

        $slug = $base;
        $counter = 2;

        while (
            Rank::query()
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
