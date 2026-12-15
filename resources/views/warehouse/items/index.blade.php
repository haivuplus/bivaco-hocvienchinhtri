@extends('layouts.warehouse')

@section('title', __('Items'))
@section('breadcrumb', __('ITEMS'))
@section('page_title', __('Items'))
@section('page_desc', __('Manage item codes, categories, units of measure, and minimum stock levels'))

@section('content')
    @if (has_permission('items.create'))
        <section class="wh-card">
            <div class="wh-card__head">
                <h2 class="wh-card__title">{{ __('Add New Item') }}</h2>
                @if (has_permission('item_categories.create'))
                    <button type="button"
                            class="wh-btn wh-btn--secondary wh-btn--sm js-open-modal"
                            data-modal-target="#js-create-category-modal">
                        + {{ __('Add Category') }}
                    </button>
                @endif
            </div>
            <form method="POST" action="{{ route('items.store') }}">
                @csrf
                <div class="wh-form-grid wh-form-grid--3">
                    <div class="wh-field">
                        <label for="create_item_code" class="wh-required">{{ __('Item Code') }}</label>
                        <input id="create_item_code" type="text" name="code" value="{{ old('code', $nextCode) }}" autocomplete="off" required>
                    </div>
                    <div class="wh-field">
                        <label for="create_item_name" class="wh-required">{{ __('Item Name') }}</label>
                        <input id="create_item_name" type="text" name="name" value="{{ old('name') }}" autocomplete="off" required placeholder="{{ __('Enter item name') }}">
                    </div>
                    <div class="wh-field">
                        <label for="create_item_category" class="wh-required">{{ __('Item Category') }}</label>
                        <select id="create_item_category"
                                name="item_category_id"
                                class="js-select2-ajax"
                                data-ajax-url="{{ route('lookups.item-categories') }}"
                                data-placeholder="{{ __('Select category') }}"
                                required>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->id }}" @selected((int) old('item_category_id', $categories->first()?->id) === $cat->id)>{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="wh-field">
                        <label for="create_item_uom" class="wh-required">{{ __('Unit of Measure') }}</label>
                        <input id="create_item_uom" type="text" name="unit_of_measure" value="{{ old('unit_of_measure') }}" required placeholder="{{ __('Piece, Kg, Box...') }}">
                    </div>
                    <div class="wh-field">
                        <label for="create_item_min_stock" class="wh-required">{{ __('Minimum Stock') }}</label>
                        <input id="create_item_min_stock" type="text" inputmode="decimal" name="min_stock" data-decimals="3" data-min="0" class="js-numeric-input wh-input-num" value="{{ format_numeric_input(old('min_stock', 10), 3) }}" required>
                    </div>
                    <div class="wh-field">
                        <span class="wh-label">{{ __('Active Status') }}</span>
                        <input type="hidden" name="is_active" value="0">
                        <label class="wh-checkbox-label"><input type="checkbox" class="wh-checkbox" name="is_active" value="1" checked> <span>{{ __('Active') }}</span></label>
                    </div>
                </div>
                <div class="wh-actionbar">
                    <button type="submit" class="wh-btn">{{ __('Add Item') }}</button>
                </div>
            </form>
        </section>
    @endif

    <section class="wh-card">
        <h2 class="wh-card__title">{{ __('Item Catalog') }}</h2>

        <form method="GET" action="{{ route('items.index') }}" class="wh-filter-bar">
            <div class="wh-field">
                <label for="item_filter_search">{{ __('Search') }}</label>
                <input id="item_filter_search" type="text" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="{{ __('Item code, name, UOM...') }}">
            </div>
            <div class="wh-field">
                <label for="item_filter_category">{{ __('Item Category') }}</label>
                <select id="item_filter_category"
                        name="item_category_id"
                        class="js-select2-ajax"
                        data-ajax-url="{{ route('lookups.item-categories') }}"
                        data-placeholder="{{ __('All') }}"
                        data-allow-clear="true">
                    <option value="">{{ __('All') }}</option>
                    @foreach ($filterCategories as $cat)
                        <option value="{{ $cat->id }}" @selected((int) ($filters['item_category_id'] ?? 0) === $cat->id)>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="wh-field">
                <label for="item_filter_activity">{{ __('Activity') }}</label>
                <select id="item_filter_activity" name="activity">
                    <option value="">{{ __('All') }}</option>
                    <option value="has_transactions" @selected(($filters['activity'] ?? '') === 'has_transactions')>{{ __('Has transactions') }}</option>
                    <option value="no_transactions" @selected(($filters['activity'] ?? '') === 'no_transactions')>{{ __('No transactions yet') }}</option>
                </select>
            </div>
            <div class="wh-field">
                <label for="item_filter_is_active">{{ __('Status') }}</label>
                <select id="item_filter_is_active" name="is_active">
                    <option value="">{{ __('All') }}</option>
                    <option value="1" @selected(($filters['is_active'] ?? '') === '1')>{{ __('Active') }}</option>
                    <option value="0" @selected(($filters['is_active'] ?? '') === '0')>{{ __('Inactive') }}</option>
                </select>
            </div>
            <div class="wh-field wh-field--actions">
                <button type="submit" class="wh-btn wh-btn--secondary">{{ __('Filter') }}</button>
            </div>
        </form>

        <div class="wh-table-scroll">
            <table class="wh-table">
                <thead>
                    <tr>
                        <th>{{ __('Code') }}</th>
                        <th>{{ __('Item Name') }}</th>
                        <th>{{ __('Item Category') }}</th>
                        <th>{{ __('UOM') }}</th>
                        <th class="wh-table__num">{{ __('Minimum Stock') }}</th>
                        <th>{{ __('Activity') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th>{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($items as $item)
                        <tr>
                            <td><strong class="wh-code">{{ $item->code }}</strong></td>
                            <td>{{ $item->name }}</td>
                            <td>{{ $item->category?->name }}</td>
                            <td>{{ $item->unit_of_measure }}</td>
                            <td class="wh-table__num">{{ format_qty($item->min_stock) }}</td>
                            <td>
                                @if ($item->receipt_items_count + $item->issue_items_count > 0)
                                    <span class="wh-tag wh-tag--blue">{{ __('In Use') }}</span>
                                @else
                                    <span class="wh-tag wh-tag--warn">{{ __('Declared') }}</span>
                                @endif
                            </td>
                            <td>
                                @if ($item->is_active)
                                    <span class="wh-tag wh-tag--ok">{{ __('Active') }}</span>
                                @else
                                    <span class="wh-tag wh-tag--bad">{{ __('Inactive') }}</span>
                                @endif
                            </td>
                            <td>
                                <div class="wh-table__actions">
                                    @if (has_permission('items.edit'))
                                        <button type="button"
                                                class="wh-btn wh-btn--secondary wh-btn--sm js-edit-item"
                                                data-action="{{ route('items.update', $item) }}"
                                                data-code="{{ $item->code }}"
                                                data-name="{{ $item->name }}"
                                                data-category="{{ $item->item_category_id }}"
                                                data-category-name="{{ $item->category?->name }}"
                                                data-uom="{{ $item->unit_of_measure }}"
                                                data-min-stock="{{ (float) $item->min_stock }}"
                                                data-active="{{ $item->is_active ? 1 : 0 }}">
                                            {{ __('Edit') }}
                                        </button>
                                    @endif
                                    @if (has_permission('items.delete'))
                                        <form method="POST" action="{{ route('items.destroy', $item) }}" class="wh-inline-form js-confirm-submit" data-confirm="{{ __('Delete this item?') }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="wh-btn wh-btn--danger wh-btn--sm">{{ __('Delete') }}</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="wh-muted">{{ __('No items found.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="wh-pagination">
            <div>{{ __('Showing :from–:to of :total', ['from' => $items->firstItem() ?? 0, 'to' => $items->lastItem() ?? 0, 'total' => $items->total()]) }}</div>
            {{ $items->links() }}
        </div>
    </section>

    @if (has_permission(['item_categories.view', 'item_categories.create', 'item_categories.edit', 'item_categories.delete']))
        <section class="wh-card" id="item-categories-section">
            <h2 class="wh-card__title">{{ __('Item Categories') }}</h2>

            @if (has_permission('item_categories.create'))
                <form method="POST" action="{{ route('item-categories.store') }}" class="wh-filter-bar">
                    @csrf
                    <div class="wh-field">
                        <label for="inline_category_name" class="wh-required">{{ __('Category Name') }}</label>
                        <input id="inline_category_name" type="text" name="name" maxlength="120" autocomplete="off" required placeholder="{{ __('Enter category name') }}">
                    </div>
                    <div class="wh-field wh-field--actions">
                        <button type="submit" class="wh-btn">{{ __('Add Category') }}</button>
                    </div>
                </form>
            @endif

            @if ($categoryRecords)
                <div class="wh-table-scroll">
                    <table class="wh-table">
                        <thead>
                            <tr>
                                <th>{{ __('Category Name') }}</th>
                                <th>{{ __('Slug') }}</th>
                                <th class="wh-table__num">{{ __('Item Count') }}</th>
                                <th>{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($categoryRecords as $category)
                                <tr>
                                    <td><strong>{{ $category->name }}</strong></td>
                                    <td><code class="wh-code">{{ $category->slug }}</code></td>
                                    <td class="wh-table__num">{{ format_qty($category->items_count) }}</td>
                                    <td>
                                        <div class="wh-table__actions">
                                            @if (has_permission('item_categories.edit'))
                                                <button type="button"
                                                        class="wh-btn wh-btn--secondary wh-btn--sm js-edit-category"
                                                        data-action="{{ route('item-categories.update', $category) }}"
                                                        data-name="{{ $category->name }}">
                                                    {{ __('Edit') }}
                                                </button>
                                            @endif
                                            @if (has_permission('item_categories.delete'))
                                                <form method="POST" action="{{ route('item-categories.destroy', $category) }}" class="wh-inline-form js-confirm-submit" data-confirm="{{ __('Delete this category?') }}">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="wh-btn wh-btn--danger wh-btn--sm">{{ __('Delete') }}</button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="wh-muted">{{ __('No categories found.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="wh-pagination">
                    <div>{{ __('Showing :from–:to of :total', ['from' => $categoryRecords->firstItem() ?? 0, 'to' => $categoryRecords->lastItem() ?? 0, 'total' => $categoryRecords->total()]) }}</div>
                    {{ $categoryRecords->fragment('item-categories-section')->links() }}
                </div>
            @endif
        </section>
    @endif

    <div class="wh-modal" id="js-edit-item-modal" role="dialog" aria-modal="true" aria-labelledby="edit-item-modal-title">
        <div class="wh-modal__dialog">
            <div class="wh-modal__head">
                <h3 id="edit-item-modal-title" class="wh-modal__title">{{ __('Edit Item') }}</h3>
                <button type="button" class="wh-modal__close js-close-modal" aria-label="{{ __('Close') }}">&times;</button>
            </div>
            <form method="POST" action="#">
                @csrf
                @method('PUT')
                <div class="wh-form-grid wh-form-grid--2">
                    <div class="wh-field"><label for="edit_item_code" class="wh-required">{{ __('Item Code') }}</label><input id="edit_item_code" type="text" name="code" autocomplete="off" required></div>
                    <div class="wh-field"><label for="edit_item_name" class="wh-required">{{ __('Item Name') }}</label><input id="edit_item_name" type="text" name="name" autocomplete="off" required></div>
                    <div class="wh-field">
                        <label for="edit_item_category" class="wh-required">{{ __('Item Category') }}</label>
                        <select id="edit_item_category"
                                name="item_category_id"
                                class="js-select2-ajax"
                                data-ajax-url="{{ route('lookups.item-categories') }}"
                                data-placeholder="{{ __('Select category') }}"
                                required></select>
                    </div>
                    <div class="wh-field"><label for="edit_item_uom" class="wh-required">{{ __('Unit of Measure') }}</label><input id="edit_item_uom" type="text" name="unit_of_measure" required></div>
                    <div class="wh-field"><label for="edit_item_min_stock" class="wh-required">{{ __('Minimum Stock') }}</label><input id="edit_item_min_stock" type="text" inputmode="decimal" name="min_stock" data-decimals="3" data-min="0" class="js-numeric-input wh-input-num" required></div>
                    <div class="wh-field">
                        <span class="wh-label">{{ __('Active Status') }}</span>
                        <input type="hidden" name="is_active" value="0">
                        <label class="wh-checkbox-label"><input type="checkbox" class="wh-checkbox" name="is_active" value="1"> <span>{{ __('Active') }}</span></label>
                    </div>
                </div>
                <div class="wh-actionbar">
                    <button type="submit" class="wh-btn">{{ __('Save Changes') }}</button>
                    <button type="button" class="wh-btn wh-btn--secondary js-close-modal">{{ __('Cancel') }}</button>
                </div>
            </form>
        </div>
    </div>

    @if (has_permission('item_categories.create'))
        <div class="wh-modal" id="js-create-category-modal" role="dialog" aria-modal="true" aria-labelledby="create-category-modal-title">
            <div class="wh-modal__dialog">
                <div class="wh-modal__head">
                    <h3 id="create-category-modal-title" class="wh-modal__title">{{ __('Add Item Category') }}</h3>
                    <button type="button" class="wh-modal__close js-close-modal" aria-label="{{ __('Close') }}">&times;</button>
                </div>
                <form method="POST" action="{{ route('item-categories.store') }}" class="js-quick-category-form">
                    @csrf
                    <div class="wh-field">
                        <label for="quick_category_name" class="wh-required">{{ __('Category Name') }}</label>
                        <input id="quick_category_name" type="text" name="name" maxlength="120" autocomplete="off" required placeholder="{{ __('Enter category name') }}">
                    </div>
                    <div class="wh-actionbar">
                        <button type="submit" class="wh-btn">{{ __('Add Category') }}</button>
                        <button type="button" class="wh-btn wh-btn--secondary js-close-modal">{{ __('Cancel') }}</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if (has_permission('item_categories.edit'))
        <div class="wh-modal" id="js-edit-category-modal" role="dialog" aria-modal="true" aria-labelledby="edit-category-modal-title">
            <div class="wh-modal__dialog">
                <div class="wh-modal__head">
                    <h3 id="edit-category-modal-title" class="wh-modal__title">{{ __('Edit Item Category') }}</h3>
                    <button type="button" class="wh-modal__close js-close-modal" aria-label="{{ __('Close') }}">&times;</button>
                </div>
                <form method="POST" action="#">
                    @csrf
                    @method('PUT')
                    <div class="wh-field">
                        <label for="edit_category_name" class="wh-required">{{ __('Category Name') }}</label>
                        <input id="edit_category_name" type="text" name="name" maxlength="120" autocomplete="off" required placeholder="{{ __('Enter category name') }}">
                    </div>
                    <div class="wh-actionbar">
                        <button type="submit" class="wh-btn">{{ __('Save Changes') }}</button>
                        <button type="button" class="wh-btn wh-btn--secondary js-close-modal">{{ __('Cancel') }}</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endsection
