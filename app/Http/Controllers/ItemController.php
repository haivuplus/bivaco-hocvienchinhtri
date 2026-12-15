<?php

namespace App\Http\Controllers;

use App\Http\Requests\Item\StoreItemRequest;
use App\Http\Requests\Item\UpdateItemRequest;
use App\Models\Item;
use App\Services\ItemCategoryService;
use App\Services\ItemService;
use App\Services\LookupService;
use App\Services\WarehouseCodeGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ItemController extends Controller
{
    public function __construct(
        private ItemService $itemService,
        private ItemCategoryService $categoryService,
        private WarehouseCodeGenerator $codeGenerator,
        private LookupService $lookupService,
    ) {}

    public function index(Request $request): View
    {
        $filters = $request->only(['search', 'item_category_id', 'activity', 'is_active']);
        $items = $this->itemService->paginate($filters);
        $categories = $this->lookupService->selectedItemCategories(old('item_category_id'), true);
        $filterCategories = $this->lookupService->selectedItemCategories($filters['item_category_id'] ?? null);
        $categoryRecords = has_permission(['item_categories.view', 'item_categories.edit', 'item_categories.delete'])
            ? $this->categoryService->paginate(10)
            : null;
        $nextCode = $this->codeGenerator->next('items', 'HH', 3);

        return view('warehouse.items.index', compact(
            'items',
            'filters',
            'categories',
            'filterCategories',
            'categoryRecords',
            'nextCode',
        ));
    }

    public function store(StoreItemRequest $request): RedirectResponse
    {
        $this->itemService->create($request->validated());

        return redirect()->route('items.index')->with('success', __('Item created successfully.'));
    }

    public function update(UpdateItemRequest $request, Item $item): RedirectResponse
    {
        $this->itemService->update($item, $request->validated());

        return redirect()->route('items.index')->with('success', __('Item updated successfully.'));
    }

    public function destroy(Item $item): RedirectResponse
    {
        $this->itemService->delete($item);

        return redirect()->route('items.index')->with('success', __('Item deleted successfully.'));
    }
}
