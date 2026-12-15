@extends('layouts.warehouse')

@section('title', __('Create Receipt Adjustment') . ' ' . $receipt->code)
@section('breadcrumb', __('ADJUSTMENTS') . ' / ' . $receipt->code)
@section('page_title', __('Create Receipt Adjustment') . ': ' . $receipt->code)
@section('page_desc', $receipt->unit?->name . ' (' . $receipt->unit?->costing_method?->label() . ')')

@section('content')
    <div class="wh-notice wh-notice--info">
        {{ __('Original receipt data and historical issue vouchers remain preserved. Submit an adjustment request to reconcile remaining inventory value, downstream COGS across all affected issues, or route over-issued reductions to Discrepancy Resolution.') }}
    </div>

    <section class="wh-card">
        <h2 class="wh-card__title">{{ __('Adjustment Details') }}</h2>
        <form method="POST" action="{{ route('receipts.adjustments.store', $receipt) }}" class="js-adjustment-form">
            @csrf

            <div class="wh-table-scroll">
                <table class="wh-table">
                    <thead>
                        <tr>
                            <th>{{ __('Item') }}</th>
                            <th class="wh-table__num">{{ __('Current Effective Qty') }}</th>
                            <th class="wh-table__num">{{ __('Issued Qty') }}</th>
                            <th class="wh-table__num">{{ __('Lot Remaining') }}</th>
                            <th>{{ __('Corrected Total Qty') }}</th>
                            <th class="wh-table__num">{{ __('Current Effective Price') }}</th>
                            <th>{{ __('Corrected Unit Price (excl. VAT)') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($receipt->items as $idx => $lot)
                            <tr class="js-adj-line">
                                <td>
                                    <strong class="wh-code">{{ $lot->item?->code }}</strong> — {{ $lot->item?->name }}
                                    <br><small class="wh-muted">{{ $lot->item?->unit_of_measure }}</small>
                                    <input type="hidden" name="items[{{ $idx }}][stock_receipt_item_id]" value="{{ $lot->id }}" class="js-adj-receipt-item-id">
                                </td>
                                <td class="wh-table__num">{{ format_qty($lot->effective_qty) }}</td>
                                <td class="wh-table__num">{{ format_qty($lot->issued_qty) }}</td>
                                <td class="wh-table__num"><span class="wh-tag wh-tag--blue">{{ format_qty($lot->remaining_qty) }}</span></td>
                                <td>
                                    <input type="text" inputmode="decimal" name="items[{{ $idx }}][new_qty]" data-decimals="3" data-min="0" value="{{ format_numeric_input(old("items.{$idx}.new_qty", (float) $lot->effective_qty), 3) }}" class="js-adj-new-qty js-numeric-input wh-input-num" aria-label="{{ __('Corrected Total Qty') }} — {{ $lot->item?->name }}" required>
                                </td>
                                <td class="wh-table__num">{{ format_money($lot->effective_unit_price) }}</td>
                                <td>
                                    <input type="text" inputmode="decimal" name="items[{{ $idx }}][new_unit_price]" data-decimals="2" data-min="0" value="{{ format_numeric_input(old("items.{$idx}.new_unit_price", (float) $lot->effective_unit_price), 2) }}" class="js-adj-new-price js-numeric-input wh-input-num" aria-label="{{ __('Corrected Unit Price (excl. VAT)') }} — {{ $lot->item?->name }}" required>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="wh-field">
                <label for="adjustment_reason" class="wh-required">{{ __('Adjustment Reason (Mandatory for Audit & Approval)') }}</label>
                <textarea id="adjustment_reason" name="reason" required minlength="3" placeholder="{{ __('Describe the source discrepancy, supplier credit note, or invoice price correction...') }}">{{ old('reason') }}</textarea>
            </div>

            <div class="wh-actionbar">
                <button type="button"
                        class="wh-btn wh-btn--secondary js-preview-adjustment"
                        data-preview-url="{{ route('receipts.adjustments.preview', $receipt) }}">
                    <i class="material-icons-outlined" aria-hidden="true">analytics</i>
                    <span>{{ __('Simulate Impact') }}</span>
                </button>
                <button type="submit" class="wh-btn">
                    <i class="material-icons-outlined" aria-hidden="true">send</i>
                    <span>{{ __('Submit for Approval') }}</span>
                </button>
                <a href="{{ route('receipts.show', $receipt) }}" class="wh-btn wh-btn--secondary">{{ __('Back') }}</a>
            </div>
        </form>
    </section>

    <section class="wh-card js-adjustment-preview-box wh-field--hidden">
        <h2 class="wh-card__title">{{ __('Impact Simulation Preview') }}</h2>

        <div class="wh-notice wh-notice--danger js-adj-discrepancy-alert wh-field--hidden">
            <strong>{{ __('Over-Issued Shortage Detected') }}:</strong>
            {{ __('Requested quantity reduction exceeds remaining stock in this lot. Stock will never be deducted below zero; the unadjustable gap will automatically route to the Discrepancy Resolution workflow upon approval.') }}
        </div>

        <div class="wh-cards">
            <div class="wh-metric">
                <div class="wh-metric__label">{{ __('Costing Method') }}</div>
                <strong class="wh-metric__value js-adj-method-label">—</strong>
            </div>
            <div class="wh-metric">
                <div class="wh-metric__label">{{ __('Remaining Inventory Value Delta') }}</div>
                <strong class="wh-metric__value js-adj-inv-delta">0</strong>
            </div>
            <div class="wh-metric">
                <div class="wh-metric__label">{{ __('Downstream COGS Delta') }}</div>
                <strong class="wh-metric__value js-adj-cogs-delta">0</strong>
            </div>
            <div class="wh-metric">
                <div class="wh-metric__label">{{ __('Affected Issue Vouchers') }}</div>
                <strong class="wh-metric__value js-adj-issue-count">0</strong>
            </div>
        </div>

        <div class="wh-table-scroll">
            <table class="wh-table">
                <thead>
                    <tr>
                        <th>{{ __('Item') }}</th>
                        <th class="wh-table__num">{{ __('Qty Change') }}</th>
                        <th class="wh-table__num">{{ __('Applied to Stock') }}</th>
                        <th class="wh-table__num">{{ __('Shortage Discrepancy') }}</th>
                        <th class="wh-table__num">{{ __('Price Change') }}</th>
                        <th class="wh-table__num">{{ __('Inventory Value Delta') }}</th>
                        <th class="wh-table__num">{{ __('COGS Delta') }}</th>
                    </tr>
                </thead>
                <tbody class="js-adj-lines-body"></tbody>
            </table>
        </div>

        <div class="js-adj-impacts-wrap wh-field--hidden">
            <h3 class="wh-card__subtitle">{{ __('Affected Issue Vouchers Preview (up to 50 shown)') }}</h3>
            <div class="wh-table-scroll">
                <table class="wh-table wh-table--compact">
                    <thead>
                        <tr>
                            <th>{{ __('Issue Code') }}</th>
                            <th>{{ __('Date') }}</th>
                            <th class="wh-table__num">{{ __('Affected Qty') }}</th>
                            <th class="wh-table__num">{{ __('Old Unit Cost') }}</th>
                            <th class="wh-table__num">{{ __('New Unit Cost') }}</th>
                            <th class="wh-table__num">{{ __('COGS Delta') }}</th>
                        </tr>
                    </thead>
                    <tbody class="js-adj-impacts-body"></tbody>
                </table>
            </div>
        </div>
    </section>
@endsection
