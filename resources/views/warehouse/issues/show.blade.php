@extends('layouts.warehouse')

@section('title', __('Issue Details') . ' ' . $issue->code)
@section('breadcrumb', __('GOODS ISSUES') . ' / ' . $issue->code)
@section('page_title', __('Goods Issue') . ': ' . $issue->code)
@section('page_desc', $issue->unit?->name . ' • ' . $issue->issue_date?->format('d/m/Y'))

@section('content')
    @if ($issue->isCancelled())
        <div class="wh-notice wh-notice--danger">
            <strong>{{ __('This issue voucher was cancelled') }}</strong>
            ({{ $issue->canceller?->name }} • {{ $issue->cancelled_at?->format('d/m/Y H:i') }}) —
            {{ __('Reason') }}: {{ $issue->cancel_reason }}
        </div>
    @endif

    <section class="wh-card">
        <div class="wh-card__head">
            <h2 class="wh-card__title">{{ __('Issue Voucher Information') }}</h2>
            <div class="wh-table__actions wh-no-print">
                @if (has_permission('issues.print'))
                    <a href="{{ route('issues.print', $issue) }}" target="_blank" rel="noopener" class="wh-btn wh-btn--secondary wh-btn--sm">
                        <i class="material-icons-outlined">print</i>
                        <span>{{ __('Print Voucher') }}</span>
                    </a>
                @endif
                @if (! $issue->isCancelled() && has_permission('issues.cancel'))
                    <button type="button"
                            class="wh-btn wh-btn--danger wh-btn--sm js-open-cancel-modal"
                            data-action="{{ route('issues.cancel', $issue) }}"
                            data-code="{{ $issue->code }}">
                        {{ __('Cancel Issue') }}
                    </button>
                @endif
                <a href="{{ route('issues.index') }}" class="wh-btn wh-btn--secondary wh-btn--sm">{{ __('Back to List') }}</a>
            </div>
        </div>

        <div class="wh-form-grid">
            <div><small class="wh-muted">{{ __('Voucher No') }}</small><div><strong>{{ $issue->code }}</strong></div></div>
            <div><small class="wh-muted">{{ __('Issuing Unit') }}</small><div><strong>{{ $issue->unit?->name }}</strong></div></div>
            <div><small class="wh-muted">{{ __('Issue Date') }}</small><div><strong>{{ $issue->issue_date?->format('d/m/Y') }}</strong></div></div>
            <div><small class="wh-muted">{{ __('Costing Method') }}</small><div><span class="wh-tag wh-tag--blue">{{ $issue->costing_method?->label() }}</span></div></div>
            <div><small class="wh-muted">{{ __('Reason') }}</small><div>{{ $issue->reason?->label() }}</div></div>
            <div><small class="wh-muted">{{ __('Receiving Unit') }}</small><div>{{ $issue->destinationUnit?->name ?? '—' }}</div></div>
            <div><small class="wh-muted">{{ __('Physical Document No.') }}</small><div>{{ $issue->source_doc_no ?: '—' }}</div></div>
            <div><small class="wh-muted">{{ __('Receiver') }}</small><div>{{ $issue->receiver_name ?: '—' }}</div></div>
            <div><small class="wh-muted">{{ __('Address') }}</small><div>{{ $issue->receiver_address ?: '—' }}</div></div>
            <div><small class="wh-muted">{{ __('Created By') }}</small><div>{{ $issue->creator?->name }} • {{ $issue->created_at?->format('d/m/Y H:i') }}</div></div>
        </div>

        @if ($issue->note)
            <p><strong>{{ __('Notes') }}:</strong> {{ $issue->note }}</p>
        @endif

        <h3 class="wh-card__subtitle">{{ __('Lot-by-Lot Issue Breakdown (FIFO / Costing Rows)') }}</h3>
        <div class="wh-table-scroll">
            <table class="wh-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>{{ __('Item') }}</th>
                        <th>{{ __('Source Receipt Lot') }}</th>
                        <th>{{ __('Lot Date') }}</th>
                        <th class="wh-table__num">{{ __('Issued Qty') }}</th>
                        <th class="wh-table__num">{{ __('Historical Unit Cost') }}</th>
                        <th class="wh-table__num">{{ __('Historical COGS') }}</th>
                        <th class="wh-table__num">{{ __('COGS Adjustment') }}</th>
                        <th class="wh-table__num">{{ __('Effective COGS') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($issue->allocations as $idx => $alloc)
                        @php
                            $effectiveCogs = (float) $alloc->amount + (float) $alloc->cogs_adjustment_amount;
                        @endphp
                        <tr>
                            <td>{{ $idx + 1 }}</td>
                            <td><strong>{{ $alloc->item?->code }}</strong> — {{ $alloc->item?->name }}</td>
                            <td>
                                @if ($alloc->receiptItem?->receipt)
                                    <a href="{{ route('receipts.show', $alloc->receiptItem->receipt) }}" class="wh-tag wh-tag--blue">{{ $alloc->receiptItem->receipt->code }}</a>
                                @else
                                    —
                                @endif
                            </td>
                            <td>{{ $alloc->receiptItem?->receipt?->receipt_date?->format('d/m/Y') ?? '—' }}</td>
                            <td class="wh-table__num"><strong>{{ format_qty($alloc->qty) }}</strong> {{ $alloc->item?->unit_of_measure }}</td>
                            <td class="wh-table__num">{{ format_money($alloc->unit_price) }}</td>
                            <td class="wh-table__num">{{ format_money($alloc->amount) }}</td>
                            <td class="wh-table__num">
                                @if (abs((float) $alloc->cogs_adjustment_amount) >= 0.01)
                                    <span class="wh-tag wh-tag--warn">{{ format_money($alloc->cogs_adjustment_amount) }}</span>
                                @else
                                    {{ format_money(0) }}
                                @endif
                            </td>
                            <td class="wh-table__num"><strong>{{ format_money($effectiveCogs) }}</strong></td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="6" class="wh-table__num">{{ __('Total') }}</th>
                        <th class="wh-table__num">{{ format_money($issue->total_cogs_amount) }}</th>
                        <th class="wh-table__num">{{ format_money($issue->cogs_adjustment_amount) }}</th>
                        <th class="wh-table__num">{{ format_money((float) $issue->total_cogs_amount + (float) $issue->cogs_adjustment_amount) }}</th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </section>

    @if ($issue->adjustmentImpacts->isNotEmpty())
        <section class="wh-card">
            <h2 class="wh-card__title">{{ __('Subsequent Receipt Cost Adjustments Applied to This Issue') }}</h2>
            <div class="wh-table-scroll">
                <table class="wh-table">
                    <thead>
                        <tr>
                            <th>{{ __('Adjustment Code') }}</th>
                            <th>{{ __('Approved At') }}</th>
                            <th>{{ __('Reason') }}</th>
                            <th class="wh-table__num">{{ __('Affected Qty') }}</th>
                            <th class="wh-table__num">{{ __('Old Cost -> New Cost') }}</th>
                            <th class="wh-table__num">{{ __('COGS Delta') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($issue->adjustmentImpacts as $impact)
                            <tr>
                                <td><a href="{{ route('adjustments.show', $impact->receipt_adjustment_id) }}" class="wh-tag wh-tag--blue">{{ $impact->adjustment?->code }}</a></td>
                                <td>{{ $impact->adjustment?->approved_at?->format('d/m/Y H:i') }}</td>
                                <td>{{ $impact->adjustment?->reason }}</td>
                                <td class="wh-table__num">{{ format_qty($impact->affected_qty) }}</td>
                                <td class="wh-table__num">{{ format_money($impact->old_unit_cost) }} &rarr; {{ format_money($impact->new_unit_cost) }}</td>
                                <td class="wh-table__num"><strong>{{ format_money($impact->cogs_delta) }}</strong></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif
@endsection
