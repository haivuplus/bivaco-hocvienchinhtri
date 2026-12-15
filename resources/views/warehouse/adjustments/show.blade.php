@extends('layouts.warehouse')

@section('title', __('Adjustment Details') . ' ' . $adjustment->code)
@section('breadcrumb', __('ADJUSTMENTS') . ' / ' . $adjustment->code)
@section('page_title', __('Receipt Adjustment') . ': ' . $adjustment->code)
@section('page_desc', $adjustment->unit?->name . ' • ' . __('Original Receipt') . ': ' . $adjustment->originalReceipt?->code)

@section('content')
    <section class="wh-card">
        <div class="wh-card__head">
            <h2 class="wh-card__title">{{ __('Audit & Approval Record') }}</h2>
            <span class="wh-tag wh-tag--{{ $adjustment->status?->badgeClass() }}">{{ $adjustment->status?->label() }}</span>
        </div>

        <div class="wh-form-grid">
            <div><small class="wh-muted">{{ __('Adjustment Code') }}</small><div><strong>{{ $adjustment->code }}</strong></div></div>
            <div><small class="wh-muted">{{ __('Original Receipt') }}</small><div><a href="{{ route('receipts.show', $adjustment->original_receipt_id) }}" class="wh-tag wh-tag--blue">{{ $adjustment->originalReceipt?->code }}</a></div></div>
            <div><small class="wh-muted">{{ __('Adjustment Type') }}</small><div>{{ $adjustment->adjustment_type?->label() }}</div></div>
            <div><small class="wh-muted">{{ __('Costing Policy') }}</small><div>{{ $adjustment->unit?->costing_method?->label() }}</div></div>
            <div><small class="wh-muted">{{ __('Created By') }}</small><div>{{ $adjustment->creator?->name }} • {{ $adjustment->created_at?->format('d/m/Y H:i') }}</div></div>
            <div><small class="wh-muted">{{ __('Approver') }}</small><div>{{ $adjustment->approver?->name ?? '—' }}@if ($adjustment->approved_at) • {{ $adjustment->approved_at->format('d/m/Y H:i') }}@endif</div></div>
            <div><small class="wh-muted">{{ __('Inventory Value Delta') }}</small><div><strong>{{ format_money($adjustment->total_inventory_value_delta) }}</strong></div></div>
            <div><small class="wh-muted">{{ __('Downstream COGS Delta') }}</small><div><strong>{{ format_money($adjustment->total_cogs_delta) }}</strong> ({{ $adjustment->affected_issue_count }} {{ __('issue(s)') }})</div></div>
        </div>

        <p><strong>{{ __('Adjustment Reason') }}:</strong> {{ $adjustment->reason }}</p>
        @if ($adjustment->approval_note)
            <p><strong>{{ __('Approval Note') }}:</strong> {{ $adjustment->approval_note }}</p>
        @endif

        <h3 class="wh-card__subtitle">{{ __('Line-by-Line Adjustment Breakdown') }}</h3>
        <div class="wh-table-scroll">
            <table class="wh-table">
                <thead>
                    <tr>
                        <th>{{ __('Item') }}</th>
                        <th class="wh-table__num">{{ __('Old Qty -> New Qty') }}</th>
                        <th class="wh-table__num">{{ __('Issued Snapshot') }}</th>
                        <th class="wh-table__num">{{ __('Lot Rem. Snapshot') }}</th>
                        <th class="wh-table__num">{{ __('Applied to Stock') }}</th>
                        <th class="wh-table__num">{{ __('Shortage Discrepancy') }}</th>
                        <th class="wh-table__num">{{ __('Old Price -> New Price') }}</th>
                        <th class="wh-table__num">{{ __('Inventory Delta') }}</th>
                        <th class="wh-table__num">{{ __('COGS Delta') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($adjustment->items as $item)
                        <tr>
                            <td><strong class="wh-code">{{ $item->item?->code }}</strong> — {{ $item->item?->name }}</td>
                            <td class="wh-table__num">{{ format_qty($item->old_qty) }} &rarr; {{ format_qty($item->new_qty) }}</td>
                            <td class="wh-table__num">{{ format_qty($item->issued_qty_snapshot) }}</td>
                            <td class="wh-table__num">{{ format_qty($item->lot_remaining_snapshot) }}</td>
                            <td class="wh-table__num">{{ format_qty($item->applied_stock_qty_delta) }}</td>
                            <td class="wh-table__num">
                                @if ((float) $item->shortage_discrepancy_qty > 0)
                                    <span class="wh-tag wh-tag--bad">{{ format_qty($item->shortage_discrepancy_qty) }}</span>
                                @else
                                    0
                                @endif
                            </td>
                            <td class="wh-table__num">{{ format_money($item->old_unit_price) }} &rarr; {{ format_money($item->new_unit_price) }}</td>
                            <td class="wh-table__num">{{ format_money($item->inventory_value_delta) }}</td>
                            <td class="wh-table__num">{{ format_money($item->cogs_value_delta) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if ($adjustment->status === \App\Enums\AdjustmentStatus::Pending && has_permission('adjustments.approve'))
            <div class="wh-card__subtitle">{{ __('Approval Decision') }}</div>
            @if ((int) $adjustment->created_by === (int) auth()->id())
                <div class="wh-notice">
                    {{ __('Segregation of duties: another authorized approver must review this adjustment because you submitted it.') }}
                </div>
            @else
                <div class="wh-grid2">
                    <form method="POST" action="{{ route('adjustments.approve', $adjustment) }}" class="wh-panel wh-panel--neutral">
                        @csrf
                        <div class="wh-field">
                            <label for="adjustment_approval_note">{{ __('Approval Note (optional)') }}</label>
                            <textarea id="adjustment_approval_note" name="approval_note" placeholder="{{ __('Approval remarks...') }}"></textarea>
                        </div>
                        <div class="wh-actionbar">
                            <button type="submit" class="wh-btn wh-btn--success">{{ __('Approve & Apply Adjustment') }}</button>
                        </div>
                    </form>

                    <form method="POST" action="{{ route('adjustments.reject', $adjustment) }}" class="wh-panel wh-panel--neutral">
                        @csrf
                        <div class="wh-field">
                            <label for="adjustment_rejection_note" class="wh-required">{{ __('Rejection Reason (required)') }}</label>
                            <textarea id="adjustment_rejection_note" name="approval_note" required minlength="3" placeholder="{{ __('Reason for rejecting this adjustment...') }}"></textarea>
                        </div>
                        <div class="wh-actionbar">
                            <button type="submit" class="wh-btn wh-btn--danger">{{ __('Reject Adjustment') }}</button>
                        </div>
                    </form>
                </div>
            @endif
        @endif
    </section>

    @if ($adjustment->discrepancies->isNotEmpty())
        <section class="wh-card">
            <h2 class="wh-card__title">{{ __('Generated Discrepancy Records') }}</h2>
            <div class="wh-table-scroll">
                <table class="wh-table">
                    <thead>
                        <tr>
                            <th>{{ __('Code') }}</th>
                            <th>{{ __('Item') }}</th>
                            <th class="wh-table__num">{{ __('Shortage Qty') }}</th>
                            <th class="wh-table__num">{{ __('Shortage Value') }}</th>
                            <th>{{ __('Status') }}</th>
                            <th>{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($adjustment->discrepancies as $disc)
                            <tr>
                                <td><a href="{{ route('discrepancies.show', $disc) }}" class="wh-tag wh-tag--bad">{{ $disc->code }}</a></td>
                                <td>{{ $disc->item?->name }}</td>
                                <td class="wh-table__num">{{ format_qty($disc->shortage_qty) }}</td>
                                <td class="wh-table__num">{{ format_money($disc->shortage_value) }}</td>
                                <td><span class="wh-tag wh-tag--{{ $disc->status?->badgeClass() }}">{{ $disc->status?->label() }}</span></td>
                                <td><a href="{{ route('discrepancies.show', $disc) }}" class="wh-btn wh-btn--secondary wh-btn--sm">{{ __('Resolve / Details') }}</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    @if ($impacts->total() > 0)
        <section class="wh-card">
            <h2 class="wh-card__title">{{ __('Reconciled Downstream Issue Vouchers') }} ({{ $impacts->total() }})</h2>
            <div class="wh-table-scroll">
                <table class="wh-table">
                    <thead>
                        <tr>
                            <th>{{ __('Issue Voucher') }}</th>
                            <th>{{ __('Issue Date') }}</th>
                            <th>{{ __('Item') }}</th>
                            <th class="wh-table__num">{{ __('Affected Qty') }}</th>
                            <th class="wh-table__num">{{ __('Old Unit Cost') }}</th>
                            <th class="wh-table__num">{{ __('New Unit Cost') }}</th>
                            <th class="wh-table__num">{{ __('COGS Delta') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($impacts as $imp)
                            <tr>
                                <td><a href="{{ route('issues.show', $imp->stock_issue_id) }}" class="wh-tag wh-tag--blue">{{ $imp->issue?->code }}</a></td>
                                <td>{{ $imp->issue?->issue_date?->format('d/m/Y') }}</td>
                                <td>{{ $imp->adjustmentItem?->item?->name }}</td>
                                <td class="wh-table__num">{{ format_qty($imp->affected_qty) }}</td>
                                <td class="wh-table__num">{{ format_money($imp->old_unit_cost) }}</td>
                                <td class="wh-table__num">{{ format_money($imp->new_unit_cost) }}</td>
                                <td class="wh-table__num"><strong>{{ format_money($imp->cogs_delta) }}</strong></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="wh-pagination">
                <div>{{ __('Showing :from–:to of :total', ['from' => $impacts->firstItem() ?? 0, 'to' => $impacts->lastItem() ?? 0, 'total' => $impacts->total()]) }}</div>
                {{ $impacts->links() }}
            </div>
        </section>
    @endif
@endsection
