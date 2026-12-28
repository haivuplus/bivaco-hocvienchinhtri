@extends('layouts.warehouse')

@section('title', __('Receipt Details') . ' ' . $receipt->code)
@section('breadcrumb', __('GOODS RECEIPTS') . ' / ' . $receipt->code)
@section('page_title', __('Goods Receipt') . ': ' . $receipt->code)
@section('page_desc', $receipt->unit?->name . ' • ' . $receipt->receipt_date?->format('d/m/Y'))

@section('content')
    @if ($receipt->isCancelled())
        <div class="wh-notice wh-notice--danger">
            <strong>{{ __('This receipt was cancelled') }}</strong>
            ({{ $receipt->canceller?->name }} • {{ $receipt->cancelled_at?->format('d/m/Y H:i') }}) —
            {{ __('Reason') }}: {{ $receipt->cancel_reason }}
        </div>
    @elseif ($isLocked)
        <div class="wh-notice wh-notice--info">
            <strong>{{ __('Direct Modification Locked') }}:</strong>
            {{ __('This receipt has already incurred stock issues or adjustments. Quantities, unit prices, items, and stock cannot be edited directly. Create a linked Receipt Adjustment to reconcile any discrepancy.') }}
        </div>
    @else
        <div class="wh-notice wh-notice--ok">
            <strong>{{ __('No Issues Yet') }}:</strong>
            {{ __('Authorized users may directly edit or cancel this receipt; all changes are logged in the change history below.') }}
        </div>
    @endif

    <section class="wh-card">
        <div class="wh-card__head">
            <h2 class="wh-card__title">{{ __('Voucher Information') }}</h2>
            <div class="wh-table__actions wh-no-print">
                @if (has_permission('receipts.print'))
                    <a href="{{ route('receipts.print', $receipt) }}" target="_blank" rel="noopener" class="wh-btn wh-btn--secondary wh-btn--sm">
                        <i class="material-icons-outlined">print</i>
                        <span>{{ __('Print Voucher') }}</span>
                    </a>
                @endif
                @if (! $isLocked && ! $receipt->isCancelled())
                    @if (has_permission('receipts.edit'))
                        <a href="{{ route('receipts.edit', $receipt) }}" class="wh-btn wh-btn--sm">{{ __('Edit Receipt') }}</a>
                    @endif
                    @if (has_permission('receipts.cancel'))
                        <button type="button"
                                class="wh-btn wh-btn--danger wh-btn--sm js-open-cancel-modal"
                                data-action="{{ route('receipts.cancel', $receipt) }}"
                                data-code="{{ $receipt->code }}">
                            {{ __('Cancel Receipt') }}
                        </button>
                    @endif
                @elseif (! $receipt->isCancelled() && has_permission('adjustments.create'))
                    <a href="{{ route('receipts.adjustments.create', $receipt) }}" class="wh-btn wh-btn--sm">{{ __('Create Receipt Adjustment') }}</a>
                @endif
                <a href="{{ route('receipts.index') }}" class="wh-btn wh-btn--secondary wh-btn--sm">{{ __('Back to List') }}</a>
            </div>
        </div>

        <div class="wh-form-grid">
            <div><small class="wh-muted">{{ __('Voucher No') }}</small><div><strong>{{ $receipt->code }}</strong></div></div>
            <div><small class="wh-muted">{{ __('Unit / Warehouse') }}</small><div><strong>{{ $receipt->unit?->name }}</strong> ({{ $receipt->unit?->costing_method?->label() }})</div></div>
            <div><small class="wh-muted">{{ __('Receipt Date') }}</small><div><strong>{{ $receipt->receipt_date?->format('d/m/Y') }}</strong></div></div>
            <div><small class="wh-muted">{{ __('Created By') }}</small><div>{{ $receipt->creator?->name }} • {{ $receipt->created_at?->format('d/m/Y H:i') }}</div></div>
            <div><small class="wh-muted">{{ __('Receipt Reason') }}</small><div>{{ $receipt->reason?->label() }}</div></div>
            <div><small class="wh-muted">{{ __('Source Document') }}</small><div>{{ $receipt->source_doc_type?->label() }} {{ $receipt->source_doc_no ? '— ' . $receipt->source_doc_no : '' }}</div></div>
            <div><small class="wh-muted">{{ __('Delivery Person') }}</small><div>{{ $receipt->deliverer_name ?: '—' }}</div></div>
            <div><small class="wh-muted">{{ __('Address') }}</small><div>{{ $receipt->deliverer_address ?: '—' }}</div></div>
            @if ($receipt->sourceIssue)
                <div>
                    <small class="wh-muted">{{ __('Linked Transfer Issue') }}</small>
                    <div><a href="{{ route('issues.show', $receipt->sourceIssue) }}" class="wh-tag wh-tag--blue">{{ $receipt->sourceIssue->code }}</a> ({{ $receipt->sourceIssue->unit?->name }})</div>
                </div>
            @endif
            <div><small class="wh-muted">{{ __('Notes') }}</small><div>{{ $receipt->note ?: '—' }}</div></div>
        </div>

        <h3 class="wh-card__subtitle">{{ __('Receipt Line Items & Inventory Lots') }}</h3>
        <div class="wh-table-scroll">
            <table class="wh-table">
                <thead>
                    <tr>
                        <th>{{ __('Item') }}</th>
                        <th>{{ __('UOM') }}</th>
                        <th class="wh-table__num">{{ __('Original Qty') }}</th>
                        <th class="wh-table__num">{{ __('Effective Qty') }}</th>
                        <th class="wh-table__num">{{ __('Issued Qty') }}</th>
                        <th class="wh-table__num">{{ __('Remaining Qty') }}</th>
                        <th class="wh-table__num">{{ __('Original Price') }}</th>
                        <th class="wh-table__num">{{ __('Effective Price') }}</th>
                        <th class="wh-table__num">{{ __('VAT') }}</th>
                        <th class="wh-table__num">{{ __('Total (incl. VAT)') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($receipt->items as $line)
                        <tr>
                            <td><strong>{{ $line->item?->code }}</strong> — {{ $line->item?->name }}</td>
                            <td>{{ $line->item?->unit_of_measure }}</td>
                            <td class="wh-table__num">{{ format_qty($line->original_qty) }}</td>
                            <td class="wh-table__num"><strong>{{ format_qty($line->effective_qty) }}</strong></td>
                            <td class="wh-table__num">{{ format_qty($line->issued_qty) }}</td>
                            <td class="wh-table__num"><span class="wh-tag {{ (float) $line->remaining_qty > 0 ? 'wh-tag--ok' : 'wh-tag--warn' }}">{{ format_qty($line->remaining_qty) }}</span></td>
                            <td class="wh-table__num">{{ format_money($line->unit_price) }}</td>
                            <td class="wh-table__num"><strong>{{ format_money($line->effective_unit_price) }}</strong></td>
                            <td class="wh-table__num">{{ format_qty($line->vat_rate) }}%</td>
                            <td class="wh-table__num"><strong>{{ format_money($line->total_amount) }}</strong></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <div class="wh-grid2">
        <section class="wh-card">
            <h2 class="wh-card__title">{{ __('Input Source Document Images') }} ({{ $receipt->attachments->count() }})</h2>
            @if ($receipt->attachments->isNotEmpty())
                <div class="wh-gallery">
                    @foreach ($receipt->attachments as $attachment)
                        @php
                            $attachmentUrl = route('receipts.attachments.show', [$receipt, $attachment]);
                        @endphp
                        <div class="wh-gallery__item">
                            @if ($attachment->isImage())
                                <a href="{{ $attachmentUrl }}" data-fancybox="receipt-docs" data-caption="{{ $attachment->original_name }}">
                                    <img src="{{ $attachmentUrl }}" alt="{{ $attachment->original_name }}" class="wh-gallery__thumb">
                                </a>
                            @else
                                <a href="{{ $attachmentUrl }}" target="_blank" rel="noopener" class="wh-gallery__pdf">
                                    <span>PDF</span>
                                </a>
                            @endif
                            <div class="wh-gallery__meta">
                                <strong>{{ $attachment->original_name }}</strong><br>
                                {{ $attachment->uploader?->name }} • {{ $attachment->created_at?->format('d/m/Y H:i') }}
                            </div>
                            <div class="wh-table__actions wh-no-print">
                                <a href="{{ $attachmentUrl }}" target="_blank" rel="noopener" class="wh-btn wh-btn--secondary wh-btn--sm">{{ __('Open') }}</a>
                                @if (has_permission(['receipts.upload_attachment', 'receipts.edit']))
                                    <form method="POST" action="{{ route('receipts.attachments.destroy', [$receipt, $attachment]) }}" class="wh-inline-form js-confirm-submit" data-confirm="{{ __('Delete this document image?') }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="wh-btn wh-btn--danger wh-btn--sm">{{ __('Delete') }}</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="wh-muted">{{ __('No input document images uploaded yet.') }}</p>
            @endif

            @if (has_permission('receipts.upload_attachment') && ! $receipt->isCancelled())
                <form method="POST" action="{{ route('receipts.attachments.store', $receipt) }}" enctype="multipart/form-data" class="wh-upload-box wh-no-print">
                    @csrf
                    <div class="wh-field">
                        <label>{{ __('Upload Additional Source Images / PDF') }}</label>
                        <input type="file" name="attachments[]" multiple required accept=".jpg,.jpeg,.png,.webp,.gif,.pdf" class="js-attachment-input">
                    </div>
                    <div class="wh-actionbar js-attachment-preview"></div>
                    <div class="wh-actionbar">
                        <button type="submit" class="wh-btn wh-btn--sm">{{ __('Upload Documents') }}</button>
                    </div>
                </form>
            @endif
        </section>

        <section class="wh-card">
            <h2 class="wh-card__title">{{ __('Linked Receipt Adjustments') }} ({{ $receipt->adjustments->count() }})</h2>
            @if ($receipt->adjustments->isNotEmpty())
                <div class="wh-table-scroll">
                    <table class="wh-table wh-table--compact">
                        <thead>
                            <tr>
                                <th>{{ __('Code') }}</th>
                                <th>{{ __('Type') }}</th>
                                <th>{{ __('Status') }}</th>
                                <th class="wh-table__num">{{ __('COGS Delta') }}</th>
                                <th>{{ __('Creator') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($receipt->adjustments as $adj)
                                <tr>
                                    <td><a href="{{ route('adjustments.show', $adj) }}" class="wh-tag wh-tag--blue">{{ $adj->code }}</a></td>
                                    <td>{{ $adj->adjustment_type?->label() }}</td>
                                    <td><span class="wh-tag wh-tag--{{ $adj->status?->badgeClass() }}">{{ $adj->status?->label() }}</span></td>
                                    <td class="wh-table__num">{{ format_money($adj->total_cogs_delta) }}</td>
                                    <td>{{ $adj->creator?->name }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="wh-muted">{{ __('No adjustments have been created for this receipt.') }}</p>
            @endif
        </section>
    </div>

    <section class="wh-card">
        <h2 class="wh-card__title">{{ __('Change & Audit History') }}</h2>
        <div class="wh-timeline">
            @foreach ($receipt->histories as $history)
                <div class="wh-timeline__item">
                    <div class="wh-timeline__head">
                        <strong>{{ $history->action?->label() }}</strong>
                        <span class="wh-muted">{{ $history->actor?->name }} • {{ $history->created_at?->format('d/m/Y H:i:s') }}</span>
                    </div>
                    @if ($history->reason)
                        <div class="wh-timeline__body"><strong>{{ __('Reason') }}:</strong> {{ $history->reason }}</div>
                    @endif
                    @if ($history->before_data || $history->after_data)
                        <details class="wh-timeline__body">
                            <summary>{{ __('View snapshot details') }}</summary>
                            @if ($history->before_data)
                                <pre class="wh-diff-pre">{{ __('Before') }}: {{ json_encode($history->before_data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) }}</pre>
                            @endif
                            @if ($history->after_data)
                                <pre class="wh-diff-pre">{{ __('After') }}: {{ json_encode($history->after_data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) }}</pre>
                            @endif
                        </details>
                    @endif
                </div>
            @endforeach
        </div>
    </section>
@endsection
