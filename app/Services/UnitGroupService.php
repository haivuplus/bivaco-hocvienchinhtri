<?php

namespace App\Services;

use App\Models\UnitGroup;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class UnitGroupService
{
    public function paginate(int $perPage = 10): LengthAwarePaginator
    {
        return UnitGroup::query()
            ->withCount('units')
            ->orderBy('id')
            ->paginate($perPage, ['*'], 'groups_page')
            ->withQueryString();
    }

    public function create(array $data): UnitGroup
    {
        $name = trim((string) $data['name']);

        return UnitGroup::query()->create([
            'name' => $name,
            'slug' => $this->uniqueSlug($name),
        ]);
    }

    public function update(UnitGroup $unitGroup, array $data): UnitGroup
    {
        $name = trim((string) $data['name']);

        $unitGroup->update([
            'name' => $name,
            'slug' => $this->uniqueSlug($name, $unitGroup->id),
        ]);

        return $unitGroup->refresh();
    }

    public function delete(UnitGroup $unitGroup): void
    {
        if ($unitGroup->units()->exists()) {
            throw ValidationException::withMessages([
                'unit_group' => __('Cannot delete a unit group that has units.'),
            ]);
        }

        $unitGroup->delete();
    }

    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name);
        if ($base === '') {
            $base = 'unit-group';
        }
        $base = Str::limit($base, 120, '');

        $slug = $base;
        $counter = 2;

        while (
            UnitGroup::query()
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
