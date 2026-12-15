@extends('layouts.warehouse')

@section('title', __('Discrepancy Resolution') . ' ' . $discrepancy->code)
@section('breadcrumb', __('DISCREPANCIES') . ' / ' . $discrepancy->code)
@section('page_title', __('Discrepancy Resolution') . ': ' . $discrepancy->code)
@section('page_desc', $discrepancy->unit?->name . ' • ' . $discrepancy->item?->name)

@section('content')
    <section class="wh-card">
        <div class="wh-card__head">
            <h2 class="wh-card__title">{{ __('Over-Issued Shortage Details') }}</h2>
            <span class="wh-tag wh-tag--{{ $discrepancy->status?->badgeClass() }}">{{ $discrepancy->status?->label() }}</span>
        </div>

        <div class="wh-form-grid">
            <div><small class="wh-muted">{{ __('Discrepancy Code') }}</small><div><strong>{{ $discrepancy->code }}</strong></div></div>
            <div><small class="wh-muted">{{ __('Linked Adjustment') }}</small><div><a href="{{ route('adjustments.show', $discrepancy->receipt_adjustment_id) }}" class="wh-tag wh-tag--blue">{{ $discrepancy->adjustment?->code }}</a></div></div>
            <div><small class="wh-muted">{{ __('Original Receipt') }}</small><div><a href="{{ route('receipts.show', $discrepancy->original_receipt_id) }}" class="wh-tag wh-tag--blue">{{ $discrepancy->originalReceipt?->code }}</a></div></div>
            <div><small class="wh-muted">{{ __('Item') }}</small><div><strong>{{ $discrepancy->item?->code }}</strong> — {{ $discrepancy->item?->name }}</div></div>
            <div><small class="wh-muted">{{ __('Shortage Qty (Unadjustable)') }}</small><div><strong class="wh-tag wh-tag--bad">{{ format_qty($discrepancy->shortage_qty) }} {{ $discrepancy->item?->unit_of_measure }}</strong></div></div>
            <div><small class="wh-muted">{{ __('Unit Cost') }}</small><div>{{ format_unit_price($discrepancy->unit_cost) }} ₫</div></div>
            <div><small class="wh-muted">{{ __('Shortage Value') }}</small><div><strong>{{ format_money($discrepancy->shortage_value) }}</strong></div></div>
            <div><small class="wh-muted">{{ __('Created At') }}</small><div>{{ $discrepancy->created_at?->format('d/m/Y H:i') }}</div></div>
        </div>

        @if ($discrepancy->status === \App\Enums\DiscrepancyStatus::Resolved)
            <div class="wh-notice wh-notice--ok">
                <strong>{{ __('Resolved') }}:</strong>
                {{ $discrepancy->resolution_type?->label() }}
                @if ($discrepancy->related_voucher_code)
                    ({{ __('Related Voucher') }}: <strong>{{ $discrepancy->related_voucher_code }}</strong>)
                @endif
                <br>
                {{ __('Resolver') }}: {{ $discrepancy->resolver?->name }} • {{ $discrepancy->resolved_at?->format('d/m/Y H:i') }}<br>
                {{ __('Note') }}: {{ $discrepancy->resolution_note }}
            </div>
        @elseif (has_permission('discrepancies.resolve'))
            <h3 class="wh-card__subtitle">{{ __('Resolve Discrepancy') }}</h3>
            <form method="POST" action="{{ route('discrepancies.resolve', $discrepancy) }}">
                @csrf
                <div class="wh-form-grid wh-form-grid--2">
                    <div class="wh-field">
                        <label>{{ __('Resolution Method') }}</label>
                        <select name="resolution_type" required>
                            @foreach ($resolutionTypes as $type)
                                <option value="{{ $type->value }}">{{ $type->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="wh-field">
                        <label>{{ __('Related Offset / Supplementary Voucher Code (optional)') }}</label>
                        <input type="text" name="related_voucher_code" value="{{ old('related_voucher_code') }}" placeholder="PNxxxx / PXxxxx">
                    </div>
                </div>
                <div class="wh-field">
                    <label for="discrepancy_resolution_note" class="wh-required">{{ __('Resolution Notes') }}</label>
                    <textarea id="discrepancy_resolution_note" name="resolution_note" required minlength="3" placeholder="{{ __('Document physical recovery, compensating receipt, or accounting write-off reference...') }}">{{ old('resolution_note') }}</textarea>
                </div>
                <div class="wh-actionbar">
                    <button type="submit" class="wh-btn wh-btn--success">{{ __('Confirm Resolution') }}</button>
                    <a href="{{ route('adjustments.index') }}" class="wh-btn wh-btn--secondary">{{ __('Back') }}</a>
                </div>
            </form>
        @endif
    </section>
@endsection
