@extends('layouts.warehouse')

@section('title', __('Adjustments & Discrepancies'))
@section('breadcrumb', __('ADJUSTMENTS & DISCREPANCIES'))
@section('page_title', __('Receipt Adjustments & Discrepancies'))
@section('page_desc', __('Control post-issue corrections, COGS recalculations, approval workflows, and shortage discrepancies'))

@section('content')
    <section class="wh-card">
        <h2 class="wh-card__title">{{ __('Filter Controls') }}</h2>
        <form method="GET" action="{{ route('adjustments.index') }}" class="wh-form-grid">
            <div class="wh-field">
                <label for="adj_filter_search">{{ __('Search') }}</label>
                <input id="adj_filter_search" type="text" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="{{ __('Adjustment code, receipt code, reason...') }}">
            </div>
            <div class="wh-field">
                <label for="adj_filter_unit_id">{{ __('Unit / Warehouse') }}</label>
                <select id="adj_filter_unit_id"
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
                <label for="adj_filter_status">{{ __('Adjustment Status') }}</label>
                <select id="adj_filter_status" name="status">
                    <option value="">{{ __('All') }}</option>
                    @foreach ($adjustmentStatuses as $st)
                        <option value="{{ $st->value }}" @selected(($filters['status'] ?? '') === $st->value)>{{ $st->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="wh-field">
                <label for="adj_filter_discrepancy_status">{{ __('Discrepancy Status') }}</label>
                <select id="adj_filter_discrepancy_status" name="discrepancy_status">
                    <option value="">{{ __('All') }}</option>
                    @foreach ($discrepancyStatuses as $dst)
                        <option value="{{ $dst->value }}" @selected(($filters['discrepancy_status'] ?? '') === $dst->value)>{{ $dst->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="wh-field">
                <span class="wh-label" aria-hidden="true">&nbsp;</span>
                <button type="submit" class="wh-btn wh-btn--secondary">{{ __('Filter') }}</button>
            </div>
        </form>
    </section>

    @if (has_permission('adjustments.view'))
        <section class="wh-card">
            <h2 class="wh-card__title">{{ __('Receipt Adjustment Requests') }}</h2>
            <div class="wh-table-scroll">
                <table class="wh-table">
                    <thead>
                        <tr>
                            <th>{{ __('Adjustment Code') }}</th>
                            <th>{{ __('Original Receipt') }}</th>
                            <th>{{ __('Unit') }}</th>
                            <th>{{ __('Type') }}</th>
                            <th class="wh-table__num">{{ __('Affected Issues') }}</th>
                            <th class="wh-table__num">{{ __('Inventory Delta') }}</th>
                            <th class="wh-table__num">{{ __('COGS Delta') }}</th>
                            <th>{{ __('Created By') }}</th>
                            <th>{{ __('Approver') }}</th>
                            <th>{{ __('Status') }}</th>
                            <th>{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($adjustments as $adj)
                            <tr>
                                <td><a href="{{ route('adjustments.show', $adj) }}" class="wh-tag wh-tag--blue">{{ $adj->code }}</a></td>
                                <td><a href="{{ route('receipts.show', $adj->original_receipt_id) }}" class="wh-tag wh-tag--blue">{{ $adj->originalReceipt?->code }}</a></td>
                                <td>{{ $adj->unit?->name }}</td>
                                <td>
                                    {{ $adj->adjustment_type?->label() }}
                                    @if ($adj->has_discrepancy)
                                        <br><span class="wh-tag wh-tag--bad">{{ __('Has Discrepancy') }}</span>
                                    @endif
                                </td>
                                <td class="wh-table__num">{{ $adj->affected_issue_count }}</td>
                                <td class="wh-table__num">{{ format_money($adj->total_inventory_value_delta) }}</td>
                                <td class="wh-table__num">{{ format_money($adj->total_cogs_delta) }}</td>
                                <td>{{ $adj->creator?->name }}<br><small class="wh-muted">{{ $adj->created_at?->format('d/m/Y H:i') }}</small></td>
                                <td>{{ $adj->approver?->name ?? '—' }}@if ($adj->approved_at)<br><small class="wh-muted">{{ $adj->approved_at->format('d/m/Y H:i') }}</small>@endif</td>
                                <td><span class="wh-tag wh-tag--{{ $adj->status?->badgeClass() }}">{{ $adj->status?->label() }}</span></td>
                                <td><a href="{{ route('adjustments.show', $adj) }}" class="wh-btn wh-btn--secondary wh-btn--sm">{{ __('Details') }}</a></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="11" class="wh-muted">{{ __('No adjustment requests found.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="wh-pagination">
                <div>{{ __('Showing :from–:to of :total', ['from' => $adjustments->firstItem() ?? 0, 'to' => $adjustments->lastItem() ?? 0, 'total' => $adjustments->total()]) }}</div>
                {{ $adjustments->links() }}
            </div>
        </section>
    @endif

    @if (has_permission('discrepancies.view'))
        <section class="wh-card">
            <h2 class="wh-card__title">{{ __('Over-Issue Shortage Discrepancy Queue') }}</h2>
            <div class="wh-table-scroll">
                <table class="wh-table">
                    <thead>
                        <tr>
                            <th>{{ __('Discrepancy Code') }}</th>
                            <th>{{ __('Adjustment') }}</th>
                            <th>{{ __('Original Receipt') }}</th>
                            <th>{{ __('Unit') }}</th>
                            <th>{{ __('Item') }}</th>
                            <th class="wh-table__num">{{ __('Shortage Qty') }}</th>
                            <th class="wh-table__num">{{ __('Shortage Value') }}</th>
                            <th>{{ __('Status') }}</th>
                            <th>{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($discrepancies as $disc)
                            <tr>
                                <td><a href="{{ route('discrepancies.show', $disc) }}" class="wh-tag wh-tag--bad">{{ $disc->code }}</a></td>
                                <td><a href="{{ route('adjustments.show', $disc->receipt_adjustment_id) }}" class="wh-tag wh-tag--blue">{{ $disc->adjustment?->code }}</a></td>
                                <td><a href="{{ route('receipts.show', $disc->original_receipt_id) }}" class="wh-tag wh-tag--blue">{{ $disc->originalReceipt?->code }}</a></td>
                                <td>{{ $disc->unit?->name }}</td>
                                <td>{{ $disc->item?->name }}</td>
                                <td class="wh-table__num"><strong>{{ format_qty($disc->shortage_qty) }}</strong> {{ $disc->item?->unit_of_measure }}</td>
                                <td class="wh-table__num">{{ format_money($disc->shortage_value) }}</td>
                                <td><span class="wh-tag wh-tag--{{ $disc->status?->badgeClass() }}">{{ $disc->status?->label() }}</span></td>
                                <td><a href="{{ route('discrepancies.show', $disc) }}" class="wh-btn wh-btn--secondary wh-btn--sm">{{ __('Details') }}</a></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="wh-muted">{{ __('No discrepancy records found.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="wh-pagination">
                <div>{{ __('Showing :from–:to of :total', ['from' => $discrepancies->firstItem() ?? 0, 'to' => $discrepancies->lastItem() ?? 0, 'total' => $discrepancies->total()]) }}</div>
                {{ $discrepancies->links() }}
            </div>
        </section>
    @endif
@endsection
