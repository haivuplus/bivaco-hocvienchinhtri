<?php

namespace App\Services;

use App\Models\Item;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

class ItemService
{
    public function paginate(array $filters): LengthAwarePaginator
    {
        return Item::query()
            ->with('category:id,name')
            ->withCount(['receiptItems', 'issueItems'])
            ->when($filters['search'] ?? null, function ($query, string $search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('unit_of_measure', 'like', "%{$search}%");
                });
            })
            ->when($filters['item_category_id'] ?? null, fn ($query, $categoryId) => $query->where('item_category_id', $categoryId))
            ->when($filters['activity'] ?? null, function ($query, string $activity) {
                if ($activity === 'has_transactions') {
                    $query->where(function ($sub) {
                        $sub->whereHas('receiptItems')->orWhereHas('issueItems');
                    });
                } elseif ($activity === 'no_transactions') {
                    $query->whereDoesntHave('receiptItems')->whereDoesntHave('issueItems');
                }
            })
            ->when(array_key_exists('is_active', $filters) && $filters['is_active'] !== null && $filters['is_active'] !== '', function ($query) use ($filters) {
                $query->where('is_active', (bool) $filters['is_active']);
            })
            ->orderBy('code')
            ->paginate(15)
            ->withQueryString();
    }

    public function create(array $data): Item
    {
        return Item::query()->create($data);
    }

    public function update(Item $item, array $data): Item
    {
        $item->update($data);

        return $item->refresh();
    }

    public function delete(Item $item): void
    {
        if ($item->receiptItems()->exists() || $item->issueItems()->exists()) {
            throw ValidationException::withMessages([
                'item' => __('Cannot delete an item that has receipt or issue transactions.'),
            ]);
        }

        $item->delete();
    }
}
