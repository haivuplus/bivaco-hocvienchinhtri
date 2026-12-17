@extends('layouts.warehouse')

@section('title', __('Goods Receipts'))
@section('breadcrumb', __('GOODS RECEIPTS'))
@section('page_title', __('Goods Receipts'))
@section('page_desc', __('Create receipts, upload input documents, and manage receipt lifecycle'))

@section('content')
    @if (has_permission('receipts.create'))
        <section class="wh-card">
            <h2 class="wh-card__title">{{ __('Create Goods Receipt') }}</h2>
            @include('warehouse.receipts._form')
        </section>
    @endif

    <section class="wh-card">
        <h2 class="wh-card__title">{{ __('Goods Receipt List') }}</h2>

        <form method="GET" action="{{ route('receipts.index') }}" class="wh-filter-bar">
            <div class="wh-field">
                <label for="receipt_filter_search">{{ __('Search') }}</label>
                <input id="receipt_filter_search" type="text" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="{{ __('Voucher no, item, document...') }}">
            </div>
            <div class="wh-field">
                <label for="receipt_filter_unit_id">{{ __('Unit / Warehouse') }}</label>
                <select id="receipt_filter_unit_id"
                        name="unit_id"
                        class="js-select2-ajax"
                        data-ajax-url="{{ route('lookups.units') }}"
                        data-scope="accessible"
                        data-placeholder="{{ __('All') }}"
                        data-allow-clear="true">
                    <option value="">{{ __('All') }}</option>
                    @foreach ($filterUnits as $unit)
                        <option value="{{ $unit->id }}" @selected((int) ($filters['unit_id'] ?? 0) === $unit->id)>{{ $unit->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="wh-field">
                <label for="receipt_filter_item_id">{{ __('Item') }}</label>
                <select id="receipt_filter_item_id"
                        name="item_id"
                        class="js-select2-ajax"
                        data-ajax-url="{{ route('lookups.items') }}"
                        data-placeholder="{{ __('All') }}"
                        data-allow-clear="true">
                    <option value="">{{ __('All') }}</option>
                    @foreach ($filterItems as $item)
                        <option value="{{ $item->id }}" @selected((int) ($filters['item_id'] ?? 0) === $item->id)>{{ $item->code }} — {{ $item->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="wh-field">
                <label for="receipt_filter_status">{{ __('Status') }}</label>
                <select id="receipt_filter_status" name="status">
                    <option value="">{{ __('All') }}</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="wh-field">
                <label for="receipt_filter_from_date">{{ __('From Date') }}</label>
                <input id="receipt_filter_from_date" type="date" name="from_date" value="{{ $filters['from_date'] ?? '' }}">
            </div>
            <div class="wh-field">
                <label for="receipt_filter_to_date">{{ __('To Date') }}</label>
                <input id="receipt_filter_to_date" type="date" name="to_date" value="{{ $filters['to_date'] ?? '' }}">
            </div>
            <div class="wh-field wh-field--actions">
                <button type="submit" class="wh-btn wh-btn--secondary">{{ __('Filter') }}</button>
            </div>
        </form>

        <div class="wh-table-scroll">
            <table class="wh-table">
                <thead>
                    <tr>
                        <th>{{ __('Voucher No') }}</th>
                        <th>{{ __('Date') }}</th>
                        <th>{{ __('Warehouse') }}</th>
                        <th>{{ __('Items') }}</th>
                        <th class="wh-table__num">{{ __('Effective Qty') }}</th>
                        <th class="wh-table__num">{{ __('Total (incl. VAT)') }}</th>
                        <th>{{ __('Source Doc') }}</th>
                        <th>{{ __('Control Status') }}</th>
                        <th>{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($receipts as $receipt)
                        @php
                            $isLocked = $lockedReceiptIds[$receipt->id] ?? false;
                        @endphp
                        <tr>
                            <td>
                                <a href="{{ route('receipts.show', $receipt) }}" class="wh-tag wh-tag--blue"><span class="wh-code">{{ $receipt->code }}</span></a>
                                @if ($receipt->attachments_count > 0)
                                    <span class="wh-tag wh-tag--ok" title="{{ __('Attached documents') }}">{{ $receipt->attachments_count }} {{ __('file(s)') }}</span>
                                @endif
                            </td>
                            <td>{{ $receipt->receipt_date?->format('d/m/Y') }}</td>
                            <td>{{ $receipt->unit?->name }}</td>
                            <td>
                                @foreach ($receipt->items as $line)
                                    <div>
                                        <strong>{{ $line->item?->name }}</strong>
                                        <small class="wh-muted">({{ format_qty($line->effective_qty) }} {{ $line->item?->unit_of_measure }} &times; {{ format_money($line->effective_unit_price) }})</small>
                                    </div>
                                @endforeach
                            </td>
                            <td class="wh-table__num">{{ format_qty($receipt->items->sum('effective_qty')) }}</td>
                            <td class="wh-table__num"><strong>{{ format_money($receipt->total_amount) }}</strong></td>
                            <td>
                                {{ $receipt->reason?->label() }}
                                @if ($receipt->source_doc_no)
                                    <br><small class="wh-muted">{{ $receipt->source_doc_no }}</small>
                                @endif
                            </td>
                            <td>
                                @if ($receipt->isCancelled())
                                    <span class="wh-tag wh-tag--bad">{{ __('Cancelled') }}</span>
                                @elseif ($isLocked)
                                    <span class="wh-tag wh-tag--warn">{{ __('Issued — Locked Direct Edit') }}</span>
                                @else
                                    <span class="wh-tag wh-tag--ok">{{ __('Unissued — Editable') }}</span>
                                @endif
                            </td>
                            <td>
                                <div class="wh-table__actions">
                                    <a href="{{ route('receipts.show', $receipt) }}" class="wh-btn wh-btn--secondary wh-btn--sm">{{ __('Details') }}</a>
                                    @if (has_permission('receipts.print'))
                                        <a href="{{ route('receipts.print', $receipt) }}" target="_blank" rel="noopener" class="wh-btn wh-btn--secondary wh-btn--sm">{{ __('Print') }}</a>
                                    @endif
                                    @if (! $isLocked && ! $receipt->isCancelled())
                                        @if (has_permission('receipts.edit'))
                                            <a href="{{ route('receipts.edit', $receipt) }}" class="wh-btn wh-btn--secondary wh-btn--sm">{{ __('Edit') }}</a>
                                        @endif
                                        @if (has_permission('receipts.cancel'))
                                            <button type="button"
                                                    class="wh-btn wh-btn--danger wh-btn--sm js-open-cancel-modal"
                                                    data-action="{{ route('receipts.cancel', $receipt) }}"
                                                    data-code="{{ $receipt->code }}">
                                                {{ __('Cancel') }}
                                            </button>
                                        @endif
                                    @elseif (! $receipt->isCancelled() && has_permission('adjustments.create'))
                                        <a href="{{ route('receipts.adjustments.create', $receipt) }}" class="wh-btn wh-btn--sm">{{ __('Adjust') }}</a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="wh-muted">{{ __('No receipts found.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="wh-pagination">
            <div>{{ __('Showing :from–:to of :total', ['from' => $receipts->firstItem() ?? 0, 'to' => $receipts->lastItem() ?? 0, 'total' => $receipts->total()]) }}</div>
            {{ $receipts->links() }}
        </div>
    </section>
@endsection
