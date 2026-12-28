@php
    $isEdit = isset($receipt) && $receipt->exists;
    $itemsById = $items->keyBy('id');
    $existingLines = old('items');
    if (! is_array($existingLines)) {
        $existingLines = $isEdit
            ? $receipt->items->map(fn ($line) => [
                'item_id' => $line->item_id,
                'qty' => (float) $line->effective_qty,
                'unit_price' => (float) $line->effective_unit_price,
                'vat_rate' => (float) $line->vat_rate,
            ])->all()
            : [['item_id' => $items->first()?->id, 'qty' => 10, 'unit_price' => 60000, 'vat_rate' => 8]];
    }
@endphp

<form method="POST"
      action="{{ $isEdit ? route('receipts.update', $receipt) : route('receipts.store') }}"
      enctype="multipart/form-data"
      class="js-receipt-form">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <div class="wh-form-grid wh-form-grid--5">
        <div class="wh-field">
            <label for="receipt_unit_id" class="wh-required">{{ __('Unit / Receiving Warehouse') }}</label>
            <select id="receipt_unit_id"
                    name="unit_id"
                    class="js-select2-ajax"
                    data-ajax-url="{{ route('lookups.units') }}"
                    data-scope="accessible"
                    data-active-only="1"
                    data-with-costing="1"
                    data-placeholder="{{ __('Select unit / warehouse') }}"
                    required>
                @foreach ($units as $unit)
                    <option value="{{ $unit->id }}" @selected((int) old('unit_id', $isEdit ? $receipt->unit_id : $units->first()?->id) === $unit->id)>
                        {{ $unit->name }} ({{ $unit->costing_method->label() }})
                    </option>
                @endforeach
            </select>
        </div>

        <div class="wh-field">
            <label for="receipt_date" class="wh-required">{{ __('Receipt Date') }}</label>
            <input id="receipt_date" type="date" name="receipt_date" value="{{ old('receipt_date', $isEdit ? $receipt->receipt_date->toDateString() : now()->toDateString()) }}" required>
        </div>

        <div class="wh-field">
            <label for="receipt_reason" class="wh-required">{{ __('Receipt Reason') }}</label>
            <select id="receipt_reason" name="reason" required>
                @foreach ($reasons as $reason)
                    <option value="{{ $reason->value }}" @selected(old('reason', $isEdit ? $receipt->reason?->value : '') === $reason->value)>
                        {{ $reason->label() }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="wh-field">
            <label for="receipt_source_doc_type" class="wh-required">{{ __('Source Document Type') }}</label>
            <select id="receipt_source_doc_type" name="source_doc_type" class="js-receipt-source-type" required>
                @foreach ($sourceTypes as $type)
                    <option value="{{ $type->value }}" @selected(old('source_doc_type', $isEdit ? $receipt->source_doc_type?->value : '') === $type->value)>
                        {{ $type->label() }}
                    </option>
                @endforeach
            </select>
        </div>

        @if (! $isEdit && isset($transferIssues))
            <div class="wh-field js-source-issue-wrap wh-field--hidden">
                <label for="receipt_source_issue_id">{{ __('Issuing Unit Transfer Voucher') }}</label>
                <select id="receipt_source_issue_id"
                        name="source_issue_id"
                        class="js-source-issue-select js-select2-ajax"
                        data-ajax-url="{{ route('lookups.transfer-issues') }}"
                        data-placeholder="{{ __('Select transfer issue (optional)') }}"
                        data-allow-clear="true"
                        data-lookup-url="{{ route('receipts.lookup-issue', ['issue' => '__ID__']) }}">
                    <option value="">{{ __('Select transfer issue (optional)') }}</option>
                    @foreach ($transferIssues as $trIssue)
                        <option value="{{ $trIssue->id }}" @selected((int) old('source_issue_id') === $trIssue->id)>
                            {{ $trIssue->code }} — {{ $trIssue->unit?->name }} ({{ $trIssue->issue_date?->format('d/m/Y') }})
                        </option>
                    @endforeach
                </select>
            </div>
        @endif

        <div class="wh-field">
            <label for="receipt_source_doc_no">{{ __('Invoice / Source Document No.') }}</label>
            <input id="receipt_source_doc_no" type="text" name="source_doc_no" class="js-receipt-source-doc-no" value="{{ old('source_doc_no', $isEdit ? $receipt->source_doc_no : '') }}" placeholder="{{ __('e.g. INV-0001234') }}">
        </div>
    </div>

    <div class="wh-form-grid wh-form-grid--2">
        <div class="wh-field">
            <label for="receipt_deliverer_name">{{ __('Delivery Person') }}</label>
            <input id="receipt_deliverer_name" type="text" name="deliverer_name" maxlength="255" value="{{ old('deliverer_name', $isEdit ? $receipt->deliverer_name : '') }}" placeholder="{{ __('Enter delivery person name...') }}">
        </div>

        <div class="wh-field">
            <label for="receipt_deliverer_address">{{ __('Address') }}</label>
            <input id="receipt_deliverer_address" type="text" name="deliverer_address" maxlength="500" value="{{ old('deliverer_address', $isEdit ? $receipt->deliverer_address : '') }}" placeholder="{{ __('Enter address...') }}">
        </div>
    </div>

    <div class="wh-line-items">
        <div class="wh-table-scroll">
            <table class="wh-table">
                <thead>
                    <tr>
                        <th class="wh-col-item">{{ __('Item') }}</th>
                        <th class="wh-col-uom">{{ __('UOM') }}</th>
                        <th class="wh-col-qty wh-table__num">{{ __('Quantity') }}</th>
                        <th class="wh-col-price wh-table__num">{{ __('Unit Price (excl. VAT)') }}</th>
                        <th class="wh-col-pct wh-table__num">{{ __('VAT (%)') }}</th>
                        <th class="wh-col-money wh-table__num">{{ __('Subtotal (excl. VAT)') }}</th>
                        <th class="wh-col-money wh-table__num">{{ __('Total (incl. VAT)') }}</th>
                        <th class="wh-col-action">{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody class="js-receipt-lines-body">
                    @foreach ($existingLines as $idx => $line)
                        @php
                            $selectedItem = $itemsById->get((int) ($line['item_id'] ?? 0));
                        @endphp
                        <tr class="js-receipt-line">
                            <td>
                                <select name="items[{{ $idx }}][item_id]"
                                        data-field="item_id"
                                        class="js-receipt-item-select js-select2-ajax"
                                        data-ajax-url="{{ route('lookups.items') }}"
                                        data-active-only="{{ $isEdit ? 0 : 1 }}"
                                        data-placeholder="{{ __('Select item') }}"
                                        aria-label="{{ __('Item') }}"
                                        required>
                                    @if ($selectedItem)
                                        <option value="{{ $selectedItem->id }}" data-uom="{{ $selectedItem->unit_of_measure }}" selected>
                                            {{ $selectedItem->code }} — {{ $selectedItem->name }}
                                        </option>
                                    @endif
                                </select>
                            </td>
                            <td>
                                <input type="text" name="uom_preview[]" class="js-line-uom" aria-label="{{ __('UOM') }}" readonly value="">
                            </td>
                            <td>
                                <input type="text" inputmode="decimal" name="items[{{ $idx }}][qty]" data-field="qty" data-decimals="3" data-min="0.001" class="js-line-qty js-numeric-input wh-input-num" aria-label="{{ __('Quantity') }}" value="{{ format_numeric_input($line['qty'] ?? 1, 3) }}" required>
                            </td>
                            <td>
                                <input type="text" inputmode="decimal" name="items[{{ $idx }}][unit_price]" data-field="unit_price" data-decimals="2" data-min="0" class="js-line-price js-numeric-input wh-input-num" aria-label="{{ __('Unit Price (excl. VAT)') }}" value="{{ format_numeric_input($line['unit_price'] ?? 0, 2) }}" required>
                            </td>
                            <td>
                                <input type="text" inputmode="decimal" name="items[{{ $idx }}][vat_rate]" data-field="vat_rate" data-decimals="2" data-min="0" data-max="100" class="js-line-vat js-numeric-input wh-input-num" aria-label="{{ __('VAT (%)') }}" value="{{ format_numeric_input($line['vat_rate'] ?? 0, 2) }}">
                            </td>
                            <td class="wh-table__num"><span class="js-line-subtotal">0</span></td>
                            <td class="wh-table__num"><strong class="js-line-total">0</strong></td>
                            <td class="wh-col-action">
                                <button type="button" class="wh-btn wh-btn--danger wh-btn--sm js-remove-receipt-line" title="{{ __('Remove line') }}" aria-label="{{ __('Remove line') }}">&times;</button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="wh-line-items__foot">
            <button type="button" class="wh-btn wh-btn--secondary wh-btn--sm js-add-receipt-line">
                <i class="material-icons-outlined" aria-hidden="true">add</i>
                <span>{{ __('Add Item Line') }}</span>
            </button>
            <div class="wh-totals-box">
                <span>{{ __('Subtotal (excl. VAT)') }}: <strong class="js-receipt-grand-subtotal">{{ format_money(0) }}</strong></span>
                <span>{{ __('VAT Amount') }}: <strong class="js-receipt-grand-vat">{{ format_money(0) }}</strong></span>
                <span>{{ __('Grand Total') }}: <strong class="js-receipt-grand-total">{{ format_money(0) }}</strong></span>
            </div>
        </div>
    </div>

    <div class="wh-form-grid wh-form-grid--2">
        <div class="wh-field">
            <label for="receipt_note">{{ __('Description / Notes') }}</label>
            <textarea id="receipt_note" name="note" placeholder="{{ __('Additional notes for this receipt...') }}">{{ old('note', $isEdit ? $receipt->note : '') }}</textarea>
        </div>

        @if ($isEdit)
            <div class="wh-field">
                <label for="receipt_edit_reason" class="wh-required">{{ __('Reason for Modification (Audit Log)') }}</label>
                <textarea id="receipt_edit_reason" name="edit_reason" required minlength="3" placeholder="{{ __('Explain why this unissued receipt is being modified...') }}">{{ old('edit_reason') }}</textarea>
            </div>
        @endif
    </div>

    @if (has_permission('receipts.upload_attachment'))
        <div class="wh-upload-box">
            <div class="wh-field">
                <label for="receipt_attachments">{{ __('Upload Input Source Document Images / PDF (Invoices, Delivery Notes)') }}</label>
                <input id="receipt_attachments" type="file" name="attachments[]" multiple accept=".jpg,.jpeg,.png,.webp,.gif,.pdf" class="js-attachment-input">
                <div class="wh-hint">{{ __('Accepted: JPG, PNG, WebP, GIF, PDF (max 5MB per file).') }}</div>
            </div>
            <div class="wh-actionbar js-attachment-preview"></div>
        </div>
    @endif

    <div class="wh-actionbar">
        <button type="submit" class="wh-btn">
            <i class="material-icons-outlined" aria-hidden="true">save</i>
            <span>{{ $isEdit ? __('Save Receipt Changes') : __('Save Goods Receipt') }}</span>
        </button>
        @if ($isEdit)
            <a href="{{ route('receipts.show', $receipt) }}" class="wh-btn wh-btn--secondary">{{ __('Cancel') }}</a>
        @endif
    </div>
</form>
