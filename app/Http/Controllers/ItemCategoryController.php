<?php

namespace App\Http\Controllers;

use App\Http\Requests\ItemCategory\StoreItemCategoryRequest;
use App\Http\Requests\ItemCategory\UpdateItemCategoryRequest;
use App\Models\ItemCategory;
use App\Services\ItemCategoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

class ItemCategoryController extends Controller
{
    public function __construct(
        private ItemCategoryService $categoryService,
    ) {}

    public function store(StoreItemCategoryRequest $request): RedirectResponse|JsonResponse
    {
        $category = $this->categoryService->create($request->validated());

        if ($request->expectsJson()) {
            return response()->json([
                'error' => false,
                'message' => __('Item category created successfully.'),
                'data' => [
                    'id' => $category->id,
                    'name' => $category->name,
                    'slug' => $category->slug,
                ],
            ], 201);
        }

        return redirect()
            ->route('items.index')
            ->with('success', __('Item category created successfully.'));
    }

    public function update(UpdateItemCategoryRequest $request, ItemCategory $itemCategory): RedirectResponse
    {
        $this->categoryService->update($itemCategory, $request->validated());

        return redirect()
            ->route('items.index')
            ->with('success', __('Item category updated successfully.'));
    }

    public function destroy(ItemCategory $itemCategory): RedirectResponse
    {
        $this->categoryService->delete($itemCategory);

        return redirect()
            ->route('items.index')
            ->with('success', __('Item category deleted successfully.'));
    }
}
