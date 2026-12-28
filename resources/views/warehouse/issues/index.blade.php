@extends('layouts.warehouse')

@section('title', __('Goods Issues'))
@section('breadcrumb', __('GOODS ISSUES'))
@section('page_title', __('Goods Issues'))
@section('page_desc', __('Issue stock by FIFO, Weighted Average, or Specific Receipt Lot with multi-lot split display'))

@section('content')
    @if (has_permission('issues.create'))
        <section class="wh-card">
            <div class="wh-card__head">
                <h2 class="wh-card__title">{{ __('Create Goods Issue') }}</h2>
                <span class="wh-tag wh-tag--blue">{{ __('Unit Default Policy') }}: <span class="js-issue-policy-badge">—</span></span>
            </div>

            <form method="POST"
                  action="{{ route('issues.store') }}"
                  class="js-issue-form"
                  data-preview-url="{{ route('issues.preview-allocation') }}"
                  data-lots-url="{{ route('issues.available-lots') }}">
                @csrf

                <div class="wh-form-grid wh-form-grid--5">
                    <div class="wh-field">
                        <label for="issue_unit_id" class="wh-required">{{ __('Issuing Unit / Warehouse') }}</label>
                        <select id="issue_unit_id"
                                name="unit_id"
                                class="js-issue-unit js-select2-ajax"
                                data-ajax-url="{{ route('lookups.units') }}"
                                data-scope="accessible"
                                data-active-only="1"
                                data-with-costing="1"
                                data-placeholder="{{ __('Select unit / warehouse') }}"
                                required>
                            @foreach ($units as $unit)
                                <option value="{{ $unit->id }}" data-costing="{{ $unit->costing_method->value }}" @selected((int) old('unit_id', $units->first()?->id) === $unit->id)>
                                    {{ $unit->name }} ({{ $unit->costing_method->label() }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="wh-field">
                        <label for="issue_date" class="wh-required">{{ __('Issue Date') }}</label>
                        <input id="issue_date" type="date" name="issue_date" value="{{ old('issue_date', now()->toDateString()) }}" required>
                    </div>

                    <div class="wh-field">
                        <label for="issue_reason" class="wh-required">{{ __('Issue Reason') }}</label>
                        <select id="issue_reason" name="reason" class="js-issue-reason" required>
                            @foreach ($reasons as $reason)
                                <option value="{{ $reason->value }}" @selected(old('reason') === $reason->value)>{{ $reason->label() }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="wh-field">
                        <label for="issue_source_doc_no">{{ __('Physical Document No.') }}</label>
                        <input id="issue_source_doc_no" type="text" name="source_doc_no" value="{{ old('source_doc_no') }}" placeholder="{{ __('e.g. PXK-040') }}">
                    </div>

                    <div class="wh-field">
                        <label for="issue_costing_method">{{ __('Costing Method Override') }}</label>
                        <select id="issue_costing_method" name="costing_method" class="js-issue-costing-method">
                            <option value="">{{ __('Use Unit Default Method') }}</option>
                            @foreach ($costingMethods as $method)
                                <option value="{{ $method->value }}" @selected(old('costing_method') === $method->value)>{{ $method->label() }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="wh-field js-destination-unit-wrap wh-field--hidden">
                        <label for="issue_destination_unit_id">{{ __('Receiving Unit (if transfer)') }}</label>
                        <select id="issue_destination_unit_id"
                                name="destination_unit_id"
                                class="js-select2-ajax"
                                data-ajax-url="{{ route('lookups.units') }}"
                                data-scope="destination"
                                data-active-only="1"
                                data-placeholder="{{ __('Select receiving unit') }}"
                                data-allow-clear="true">
                            <option value="">{{ __('Select receiving unit') }}</option>
                            @foreach ($allUnits as $destUnit)
                                <option value="{{ $destUnit->id }}" @selected((int) old('destination_unit_id') === $destUnit->id)>{{ $destUnit->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="wh-form-grid wh-form-grid--2">
                    <div class="wh-field">
                        <label for="issue_receiver_name">{{ __('Receiver') }}</label>
                        <input id="issue_receiver_name" type="text" name="receiver_name" maxlength="255" value="{{ old('receiver_name') }}" placeholder="{{ __('Enter receiver name...') }}">
                    </div>

                    <div class="wh-field">
                        <label for="issue_receiver_address">{{ __('Address') }}</label>
                        <input id="issue_receiver_address" type="text" name="receiver_address" maxlength="500" value="{{ old('receiver_address') }}" placeholder="{{ __('Enter address...') }}">
                    </div>
                </div>

                <div class="wh-line-items">
                    <div class="wh-table-scroll">
                        <table class="wh-table">
                            <thead>
                                <tr>
                                    <th class="wh-col-item">{{ __('Item') }}</th>
                                    <th class="wh-col-qty wh-table__num">{{ __('Current Stock') }}</th>
                                    <th class="wh-col-qty wh-table__num">{{ __('Issue Qty') }}</th>
                                    <th class="wh-col-lot js-specific-lot-col">{{ __('Specific Receipt Lot') }}</th>
                                    <th class="wh-col-action">{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody class="js-issue-lines-body">
                                <tr class="js-issue-line">
                                    <td>
                                        <select name="items[0][item_id]"
                                                data-field="item_id"
                                                class="js-issue-item-select js-select2-ajax"
                                                data-ajax-url="{{ route('lookups.items') }}"
                                                data-active-only="1"
                                                data-with-uom="1"
                                                data-placeholder="{{ __('Select item') }}"
                                                aria-label="{{ __('Item') }}"
                                                required>
                                            @foreach ($items as $item)
                                                <option value="{{ $item->id }}" selected>{{ $item->code }} — {{ $item->name }} ({{ $item->unit_of_measure }})</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td>
                                        <input type="text" name="stock_preview[]" class="js-issue-on-hand wh-input-num" aria-label="{{ __('Current Stock') }}" value="0" readonly>
                                    </td>
                                    <td>
                                        <input type="text" inputmode="decimal" name="items[0][qty]" data-field="qty" data-decimals="3" data-min="0.001" class="js-issue-qty js-numeric-input wh-input-num" aria-label="{{ __('Issue Qty') }}" value="{{ format_numeric_input(1, 3) }}" required>
                                    </td>
                                    <td class="js-specific-lot-col">
                                        <select name="items[0][requested_receipt_item_id]"
                                                data-field="requested_receipt_item_id"
                                                class="js-issue-lot-select js-select2-ajax"
                                                data-ajax-url="{{ route('issues.available-lots') }}"
                                                data-lot-select="1"
                                                data-placeholder="{{ __('Select lot') }}"
                                                data-allow-clear="true"
                                                aria-label="{{ __('Specific Receipt Lot') }}">
                                            <option value="">{{ __('Select lot') }}</option>
                                        </select>
                                    </td>
                                    <td class="wh-col-action">
                                        <button type="button" class="wh-btn wh-btn--danger wh-btn--sm js-remove-issue-line" title="{{ __('Remove line') }}" aria-label="{{ __('Remove line') }}">&times;</button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="wh-line-items__foot">
                        <button type="button" class="wh-btn wh-btn--secondary wh-btn--sm js-add-issue-line">
                            <i class="material-icons-outlined" aria-hidden="true">add</i>
                            <span>{{ __('Add Item Line') }}</span>
                        </button>
                        <span class="wh-hint">{{ __('Under FIFO, issuing across multiple lots automatically splits into separate lot rows below.') }}</span>
                    </div>
                </div>

                <div class="wh-panel js-issue-preview-box wh-field--hidden">
                    <div class="wh-card__head">
                        <h3 class="wh-card__subtitle">{{ __('Live Lot Allocation & Cost Preview (FIFO Multi-Line Split)') }}</h3>
                        <strong>{{ __('Estimated Total COGS') }}: <span class="js-issue-preview-total">{{ format_money(0) }}</span></strong>
                    </div>
                    <div class="wh-notice wh-notice--danger js-issue-preview-shortage wh-field--hidden">
                        {{ __('Warning: Requested quantity exceeds available stock. Adjust quantity before saving.') }}
                    </div>
                    <div class="wh-table-scroll">
                        <table class="wh-table wh-table--compact">
                            <thead>
                                <tr>
                                    <th>{{ __('Item') }}</th>
                                    <th>{{ __('Consumed Lot') }}</th>
                                    <th class="wh-table__num">{{ __('Allocated Qty') }}</th>
                                    <th class="wh-table__num">{{ __('Unit Cost') }}</th>
                                    <th class="wh-table__num">{{ __('Line Amount') }}</th>
                                </tr>
                            </thead>
                            <tbody class="js-issue-preview-body"></tbody>
                        </table>
                    </div>
                </div>

                <div class="wh-field">
                    <label for="issue_note">{{ __('Description / Notes') }}</label>
                    <textarea id="issue_note" name="note" placeholder="{{ __('Describe usage purpose or task reference...') }}">{{ old('note') }}</textarea>
                </div>

                <div class="wh-actionbar">
                    <button type="submit" class="wh-btn">
                        <i class="material-icons-outlined" aria-hidden="true">save</i>
                        <span>{{ __('Save Goods Issue') }}</span>
                    </button>
                </div>
            </form>
        </section>
    @endif

    <section class="wh-card">
        <h2 class="wh-card__title">{{ __('Goods Issue List (Multi-Lot Breakdown)') }}</h2>

        <form method="GET" action="{{ route('issues.index') }}" class="wh-filter-bar">
            <div class="wh-field">
                <label for="issue_filter_search">{{ __('Search') }}</label>
                <input id="issue_filter_search" type="text" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="{{ __('Voucher no, document, item...') }}">
            </div>
            <div class="wh-field">
                <label for="issue_filter_unit_id">{{ __('Unit / Warehouse') }}</label>
                <select id="issue_filter_unit_id"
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
                <label for="issue_filter_item_id">{{ __('Item') }}</label>
                <select id="issue_filter_item_id"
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
                <label for="issue_filter_reason">{{ __('Reason') }}</label>
                <select id="issue_filter_reason" name="reason">
                    <option value="">{{ __('All') }}</option>
                    @foreach ($reasons as $reason)
                        <option value="{{ $reason->value }}" @selected(($filters['reason'] ?? '') === $reason->value)>{{ $reason->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="wh-field">
                <label for="issue_filter_from_date">{{ __('From Date') }}</label>
                <input id="issue_filter_from_date" type="date" name="from_date" value="{{ $filters['from_date'] ?? '' }}">
            </div>
            <div class="wh-field">
                <label for="issue_filter_to_date">{{ __('To Date') }}</label>
                <input id="issue_filter_to_date" type="date" name="to_date" value="{{ $filters['to_date'] ?? '' }}">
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
                        <th>{{ __('Item') }}</th>
                        <th>{{ __('Source Lot') }}</th>
                        <th class="wh-table__num">{{ __('Qty') }}</th>
                        <th class="wh-table__num">{{ __('Unit Cost') }}</th>
                        <th class="wh-table__num">{{ __('Line Amount') }}</th>
                        <th>{{ __('Reason / Status') }}</th>
                        <th>{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($issues as $issue)
                        @php
                            $rowCount = max(1, $issue->allocations->count());
                        @endphp
                        @forelse ($issue->allocations as $allocIndex => $alloc)
                            <tr class="{{ $allocIndex > 0 ? 'wh-table__row--grouped' : '' }}">
                                @if ($allocIndex === 0)
                                    <td rowspan="{{ $rowCount }}">
                                        <a href="{{ route('issues.show', $issue) }}" class="wh-tag wh-tag--blue"><span class="wh-code">{{ $issue->code }}</span></a>
                                        @if ($issue->source_doc_no)
                                            <br><small class="wh-muted">{{ $issue->source_doc_no }}</small>
                                        @endif
                                    </td>
                                    <td rowspan="{{ $rowCount }}">{{ $issue->issue_date?->format('d/m/Y') }}</td>
                                    <td rowspan="{{ $rowCount }}">
                                        {{ $issue->unit?->name }}
                                        @if ($issue->destinationUnit)
                                            <br><small class="wh-muted">&rarr; {{ $issue->destinationUnit->name }}</small>
                                        @endif
                                    </td>
                                @endif

                                <td><strong>{{ $alloc->item?->name }}</strong></td>
                                <td>
                                    @if ($alloc->receiptItem?->receipt)
                                        <a href="{{ route('receipts.show', $alloc->receiptItem->receipt) }}" class="wh-tag wh-tag--blue">
                                            <span class="wh-code">{{ $alloc->receiptItem->receipt->code }}</span>
                                        </a>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="wh-table__num"><strong>{{ format_qty($alloc->qty) }}</strong> {{ $alloc->item?->unit_of_measure }}</td>
                                <td class="wh-table__num">{{ format_money($alloc->unit_price) }}</td>
                                <td class="wh-table__num">
                                    {{ format_money($alloc->amount) }}
                                    @if (abs((float) $alloc->cogs_adjustment_amount) >= 0.01)
                                        <br><span class="wh-tag wh-tag--warn">{{ __('COGS Adj') }}: {{ format_money($alloc->cogs_adjustment_amount) }}</span>
                                    @endif
                                </td>

                                @if ($allocIndex === 0)
                                    <td rowspan="{{ $rowCount }}">
                                        {{ $issue->reason?->label() }}
                                        <br>
                                        <span class="wh-tag wh-tag--{{ $issue->status?->badgeClass() }}">{{ $issue->status?->label() }}</span>
                                    </td>
                                    <td rowspan="{{ $rowCount }}">
                                        <div class="wh-table__actions">
                                            <a href="{{ route('issues.show', $issue) }}" class="wh-btn wh-btn--secondary wh-btn--sm">{{ __('Details') }}</a>
                                            @if (has_permission('issues.print'))
                                                <a href="{{ route('issues.print', $issue) }}" target="_blank" rel="noopener" class="wh-btn wh-btn--secondary wh-btn--sm">{{ __('Print') }}</a>
                                            @endif
                                            @if (! $issue->isCancelled() && has_permission('issues.cancel'))
                                                <button type="button"
                                                        class="wh-btn wh-btn--danger wh-btn--sm js-open-cancel-modal"
                                                        data-action="{{ route('issues.cancel', $issue) }}"
                                                        data-code="{{ $issue->code }}">
                                                    {{ __('Cancel') }}
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td><a href="{{ route('issues.show', $issue) }}" class="wh-tag wh-tag--blue">{{ $issue->code }}</a></td>
                                <td>{{ $issue->issue_date?->format('d/m/Y') }}</td>
                                <td>{{ $issue->unit?->name }}</td>
                                <td colspan="5" class="wh-muted">—</td>
                                <td><span class="wh-tag wh-tag--{{ $issue->status?->badgeClass() }}">{{ $issue->status?->label() }}</span></td>
                                <td>
                                    <div class="wh-table__actions">
                                        <a href="{{ route('issues.show', $issue) }}" class="wh-btn wh-btn--secondary wh-btn--sm">{{ __('Details') }}</a>
                                        @if (has_permission('issues.print'))
                                            <a href="{{ route('issues.print', $issue) }}" target="_blank" rel="noopener" class="wh-btn wh-btn--secondary wh-btn--sm">{{ __('Print') }}</a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    @empty
                        <tr>
                            <td colspan="10" class="wh-muted">{{ __('No issues found.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="wh-pagination">
            <div>{{ __('Showing :from–:to of :total', ['from' => $issues->firstItem() ?? 0, 'to' => $issues->lastItem() ?? 0, 'total' => $issues->total()]) }}</div>
            {{ $issues->links() }}
        </div>
    </section>
@endsection
