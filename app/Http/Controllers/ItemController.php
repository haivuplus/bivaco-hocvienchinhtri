<?php

namespace App\Http\Controllers;

use App\Http\Requests\Item\StoreItemRequest;
use App\Http\Requests\Item\UpdateItemRequest;
use App\Models\Item;
use App\Models\ItemCategory;
use App\Services\ItemService;
use App\Services\WarehouseCodeGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ItemController extends Controller
{
    public function __construct(
        private ItemService $itemService,
        private WarehouseCodeGenerator $codeGenerator,
    ) {}

    public function index(Request $request): View
    {
        $filters = $request->only(['search', 'item_category_id', 'activity']);
        $items = $this->itemService->paginate($filters);
        $categories = ItemCategory::query()->orderBy('name')->get(['id', 'name']);
        $nextCode = $this->codeGenerator->next('items', 'HH', 3);

        return view('warehouse.items.index', compact('items', 'filters', 'categories', 'nextCode'));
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
