<?php

namespace App\Services;

use App\Models\ItemCategory;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ItemCategoryService
{
    public function paginate(int $perPage = 10): LengthAwarePaginator
    {
        return ItemCategory::query()
            ->withCount('items')
            ->orderBy('name')
            ->paginate($perPage, ['*'], 'categories_page')
            ->withQueryString();
    }

    public function create(array $data): ItemCategory
    {
        return ItemCategory::query()->create([
            'name' => trim((string) $data['name']),
            'slug' => $this->uniqueSlug((string) $data['name']),
        ]);
    }

    public function update(ItemCategory $category, array $data): ItemCategory
    {
        $category->update([
            'name' => trim((string) $data['name']),
            'slug' => $this->uniqueSlug((string) $data['name'], $category->id),
        ]);

        return $category->refresh();
    }

    public function delete(ItemCategory $category): void
    {
        if ($category->items()->exists()) {
            throw ValidationException::withMessages([
                'category' => __('Cannot delete a category that has catalog items.'),
            ]);
        }

        $category->delete();
    }

    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name);
        if ($base === '') {
            $base = 'category';
        }

        $slug = $base;
        $counter = 2;

        while (
            ItemCategory::query()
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
