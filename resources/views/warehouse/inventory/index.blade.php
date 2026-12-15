@extends('layouts.warehouse')

@section('title', __('Inventory'))
@section('breadcrumb', __('INVENTORY'))
@section('page_title', __('Current Inventory'))
@section('page_desc', __('Lookup stock quantities, valuation, minimum stock alerts, and lot cards by unit'))

@section('content')
    <section class="wh-card">
        <h2 class="wh-card__title">{{ __('Current Stock Balance') }}</h2>

        <form method="GET" action="{{ route('inventory.index') }}" class="wh-form-grid">
            <div class="wh-field">
                <label for="inv_filter_search">{{ __('Search') }}</label>
                <input id="inv_filter_search" type="text" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="{{ __('Item name, code, warehouse...') }}">
            </div>
            <div class="wh-field">
                <label for="inv_filter_unit_id">{{ __('Unit / Warehouse') }}</label>
                <select id="inv_filter_unit_id"
                        name="unit_id"
                        class="js-select2-ajax"
                        data-ajax-url="{{ route('lookups.units') }}"
                        data-scope="accessible"
                        data-placeholder="{{ __('All') }}"
                        data-allow-clear="true">
                    <option value="">{{ __('All') }}</option>
                    @foreach ($units as $unit)
                        <option value="{{ $unit->id }}" @selected((int) ($filters['unit_id'] ?? 0) === $unit->id)>{{ $unit->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="wh-field">
                <label for="inv_filter_item_id">{{ __('Item') }}</label>
                <select id="inv_filter_item_id"
                        name="item_id"
                        class="js-select2-ajax"
                        data-ajax-url="{{ route('lookups.items') }}"
                        data-placeholder="{{ __('All') }}"
                        data-allow-clear="true">
                    <option value="">{{ __('All') }}</option>
                    @foreach ($items as $item)
                        <option value="{{ $item->id }}" @selected((int) ($filters['item_id'] ?? 0) === $item->id)>{{ $item->code }} — {{ $item->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="wh-field">
                <label for="inv_filter_stock_status">{{ __('Status') }}</label>
                <select id="inv_filter_stock_status" name="stock_status">
                    <option value="">{{ __('All') }}</option>
                    <option value="normal" @selected(($filters['stock_status'] ?? '') === 'normal')>{{ __('Normal') }}</option>
                    <option value="below_min" @selected(($filters['stock_status'] ?? '') === 'below_min')>{{ __('Below Minimum') }}</option>
                </select>
            </div>
            <div class="wh-field">
                <label for="inv_filter_min_qty">{{ __('Qty From') }}</label>
                <input id="inv_filter_min_qty" type="text" inputmode="decimal" name="min_qty" data-decimals="3" class="js-numeric-input wh-input-num" value="{{ format_numeric_input($filters['min_qty'] ?? '', 3) }}" placeholder="0">
            </div>
            <div class="wh-field">
                <label for="inv_filter_max_qty">{{ __('Qty To') }}</label>
                <input id="inv_filter_max_qty" type="text" inputmode="decimal" name="max_qty" data-decimals="3" class="js-numeric-input wh-input-num" value="{{ format_numeric_input($filters['max_qty'] ?? '', 3) }}" placeholder="0">
            </div>
            <div class="wh-field">
                <span class="wh-label" aria-hidden="true">&nbsp;</span>
                <button type="submit" class="wh-btn wh-btn--secondary">{{ __('Filter') }}</button>
            </div>
        </form>

        <div class="wh-table-scroll">
            <table class="wh-table">
                <thead>
                    <tr>
                        <th>{{ __('Warehouse') }}</th>
                        <th>{{ __('Item') }}</th>
                        <th>{{ __('UOM') }}</th>
                        <th class="wh-table__num">{{ __('On Hand') }}</th>
                        <th class="wh-table__num">{{ __('Minimum') }}</th>
                        <th class="wh-table__num">{{ __('Avg Unit Cost') }}</th>
                        <th class="wh-table__num">{{ __('Stock Value') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th>{{ __('Details') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($stocks as $stock)
                        @php
                            $isBelow = (float) $stock->on_hand_qty < (float) ($stock->item?->min_stock ?? 0);
                        @endphp
                        <tr>
                            <td>{{ $stock->unit?->name }} <br><small class="wh-muted">{{ $stock->unit?->costing_method?->label() }}</small></td>
                            <td><strong class="wh-code">{{ $stock->item?->code }}</strong> — {{ $stock->item?->name }}</td>
                            <td>{{ $stock->item?->unit_of_measure }}</td>
                            <td class="wh-table__num"><strong>{{ format_qty($stock->on_hand_qty) }}</strong></td>
                            <td class="wh-table__num">{{ format_qty($stock->item?->min_stock) }}</td>
                            <td class="wh-table__num">{{ format_money($stock->avg_unit_cost) }}</td>
                            <td class="wh-table__num"><strong>{{ format_money($stock->total_value) }}</strong></td>
                            <td>
                                @if ($isBelow)
                                    <span class="wh-tag wh-tag--bad">{{ __('Below minimum') }}</span>
                                @else
                                    <span class="wh-tag wh-tag--ok">{{ __('Normal') }}</span>
                                @endif
                            </td>
                            <td>
                                <button type="button"
                                        class="wh-btn wh-btn--secondary wh-btn--sm js-view-inventory-lots"
                                        data-lots-url="{{ route('inventory.lots', ['unit' => $stock->unit_id, 'item' => $stock->item_id]) }}">
                                    {{ __('Lots & Stock Card') }}
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="wh-muted">{{ __('No inventory records found.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="wh-pagination">
            <div>{{ __('Showing :from–:to of :total', ['from' => $stocks->firstItem() ?? 0, 'to' => $stocks->lastItem() ?? 0, 'total' => $stocks->total()]) }}</div>
            {{ $stocks->links() }}
        </div>
    </section>

    <div class="wh-modal" id="js-inventory-lots-modal" role="dialog" aria-modal="true" aria-labelledby="inventory-lots-modal-title">
        <div class="wh-modal__dialog">
            <div class="wh-modal__head">
                <h3 id="inventory-lots-modal-title" class="wh-modal__title js-lots-title">{{ __('Lot Breakdown & Stock Card') }}</h3>
                <button type="button" class="wh-modal__close js-close-modal" aria-label="{{ __('Close') }}">&times;</button>
            </div>
            <h4 class="wh-card__subtitle">{{ __('Active Receipt Lots') }}</h4>
            <div class="wh-table-scroll">
                <table class="wh-table wh-table--compact">
                    <thead>
                        <tr>
                            <th>{{ __('Lot Receipt') }}</th>
                            <th>{{ __('Date') }}</th>
                            <th class="wh-table__num">{{ __('Effective Qty') }}</th>
                            <th class="wh-table__num">{{ __('Issued') }}</th>
                            <th class="wh-table__num">{{ __('Remaining') }}</th>
                            <th class="wh-table__num">{{ __('Effective Price') }}</th>
                            <th class="wh-table__num">{{ __('Remaining Value') }}</th>
                        </tr>
                    </thead>
                    <tbody class="js-lots-body"></tbody>
                </table>
            </div>

            <h4 class="wh-card__subtitle">{{ __('Recent Stock Card Movements') }}</h4>
            <div class="wh-table-scroll">
                <table class="wh-table wh-table--compact">
                    <thead>
                        <tr>
                            <th>{{ __('Date') }}</th>
                            <th>{{ __('Type') }}</th>
                            <th>{{ __('Reference') }}</th>
                            <th class="wh-table__num">{{ __('Qty Change') }}</th>
                            <th class="wh-table__num">{{ __('Unit Cost') }}</th>
                            <th class="wh-table__num">{{ __('Balance After') }}</th>
                        </tr>
                    </thead>
                    <tbody class="js-movements-body"></tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
