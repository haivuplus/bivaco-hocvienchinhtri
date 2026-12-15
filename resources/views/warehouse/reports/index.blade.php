@extends('layouts.warehouse')

@section('title', __('Reports'))
@section('breadcrumb', __('REPORTS'))
@section('page_title', __('Warehouse Reports'))
@section('page_desc', __('In – Out – Stock summary, receipt report, issue report, and unit consolidation'))

@section('content')
    <section class="wh-card">
        <h2 class="wh-card__title">{{ __('Report Filters') }}</h2>
        <form method="GET" action="{{ route('reports.index') }}" class="wh-form-grid">
            <div class="wh-field">
                <label for="report_from_date">{{ __('From Date') }}</label>
                <input id="report_from_date" type="date" name="from_date" value="{{ $report['from_date'] }}">
            </div>
            <div class="wh-field">
                <label for="report_to_date">{{ __('To Date') }}</label>
                <input id="report_to_date" type="date" name="to_date" value="{{ $report['to_date'] }}">
            </div>
            <div class="wh-field">
                <label for="report_unit_id">{{ __('Unit / Warehouse') }}</label>
                <select id="report_unit_id"
                        name="unit_id"
                        class="js-select2-ajax"
                        data-ajax-url="{{ route('lookups.units') }}"
                        data-scope="accessible"
                        data-placeholder="{{ __('All units') }}"
                        data-allow-clear="{{ $canViewAllUnits || auth()->user()?->unit_id === null ? 'true' : 'false' }}"
                        @disabled(! $canViewAllUnits && auth()->user()?->unit_id !== null)>
                    @if ($canViewAllUnits || auth()->user()?->unit_id === null)
                        <option value="">{{ __('All units') }}</option>
                    @endif
                    @foreach ($units as $unit)
                        <option value="{{ $unit->id }}" @selected((int) ($filters['unit_id'] ?? 0) === $unit->id)>{{ $unit->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="wh-field">
                <label for="report_item_id">{{ __('Item') }}</label>
                <select id="report_item_id"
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
                <label for="report_search">{{ __('Search') }}</label>
                <input id="report_search" type="text" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="{{ __('Item, voucher code...') }}">
            </div>
            <div class="wh-field">
                <span class="wh-label" aria-hidden="true">&nbsp;</span>
                <button type="submit" class="wh-btn">{{ __('Apply Filters') }}</button>
            </div>
        </form>

        <div class="wh-actionbar wh-no-print">
            @if (has_permission('reports.export'))
                <button type="button" class="wh-btn wh-btn--secondary js-print-page">
                    <i class="material-icons-outlined" aria-hidden="true">print</i>
                    <span>{{ __('Print Report') }}</span>
                </button>
                <a href="{{ route('reports.export', request()->query()) }}" class="wh-btn wh-btn--secondary">
                    <i class="material-icons-outlined" aria-hidden="true">download</i>
                    <span>{{ __('Export CSV') }}</span>
                </a>
            @endif
        </div>
    </section>

    <div class="wh-tabs wh-no-print">
        <a href="#nhap-xuat-ton" class="wh-tabs__item wh-tabs__item--active">{{ __('In – Out – Stock') }}</a>
        <a href="#bao-cao-nhap" class="wh-tabs__item">{{ __('Receipt Report') }}</a>
        <a href="#bao-cao-xuat" class="wh-tabs__item">{{ __('Issue Report') }}</a>
        @if ($canViewAllUnits)
            <a href="#tong-hop" class="wh-tabs__item">{{ __('Unit Summary') }}</a>
        @endif
    </div>

    <section class="wh-card wh-section-anchor" id="nhap-xuat-ton">
        <h2 class="wh-card__title">
            {{ __('In – Out – Stock Report') }}
            <small class="wh-muted">({{ \Carbon\Carbon::parse($report['from_date'])->format('d/m/Y') }} &ndash; {{ \Carbon\Carbon::parse($report['to_date'])->format('d/m/Y') }})</small>
        </h2>
        <div class="wh-table-scroll">
            <table class="wh-table">
                <thead>
                    <tr>
                        <th>{{ __('Unit') }}</th>
                        <th>{{ __('Item') }}</th>
                        <th>{{ __('UOM') }}</th>
                        <th class="wh-table__num">{{ __('Opening Qty') }}</th>
                        <th class="wh-table__num">{{ __('In Qty') }}</th>
                        <th class="wh-table__num">{{ __('Out Qty') }}</th>
                        <th class="wh-table__num">{{ __('Adj Qty') }}</th>
                        <th class="wh-table__num">{{ __('Closing Qty') }}</th>
                        <th class="wh-table__num">{{ __('Closing Value') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($report['in_out_rows'] as $row)
                        <tr>
                            <td>{{ $row->unit_name }}</td>
                            <td><strong>{{ $row->item_code }}</strong> — {{ $row->item_name }}</td>
                            <td>{{ $row->unit_of_measure }}</td>
                            <td class="wh-table__num">{{ format_qty($row->opening_qty) }}</td>
                            <td class="wh-table__num">{{ format_qty($row->in_qty) }}</td>
                            <td class="wh-table__num">{{ format_qty($row->out_qty) }}</td>
                            <td class="wh-table__num">{{ format_qty($row->adj_qty) }}</td>
                            <td class="wh-table__num"><strong>{{ format_qty($row->closing_qty) }}</strong></td>
                            <td class="wh-table__num"><strong>{{ format_money($row->closing_value) }}</strong></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="wh-muted">{{ __('No movements found in selected period.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="wh-card wh-section-anchor" id="bao-cao-nhap">
        <h2 class="wh-card__title">{{ __('Goods Receipt Report') }}</h2>
        <div class="wh-table-scroll">
            <table class="wh-table">
                <thead>
                    <tr>
                        <th>{{ __('Voucher No') }}</th>
                        <th>{{ __('Date') }}</th>
                        <th>{{ __('Warehouse') }}</th>
                        <th>{{ __('Item') }}</th>
                        <th class="wh-table__num">{{ __('Effective Qty') }}</th>
                        <th class="wh-table__num">{{ __('Effective Price') }}</th>
                        <th class="wh-table__num">{{ __('VAT') }}</th>
                        <th class="wh-table__num">{{ __('Total (incl. VAT)') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($report['receipt_items'] as $rItem)
                        <tr>
                            <td><a href="{{ route('receipts.show', $rItem->stock_receipt_id) }}" class="wh-tag wh-tag--blue">{{ $rItem->receipt_code }}</a></td>
                            <td>{{ \Carbon\Carbon::parse($rItem->receipt_date)->format('d/m/Y') }}</td>
                            <td>{{ $rItem->unit_name }}</td>
                            <td>{{ $rItem->item_name }}</td>
                            <td class="wh-table__num">{{ format_qty($rItem->effective_qty) }} {{ $rItem->unit_of_measure }}</td>
                            <td class="wh-table__num">{{ format_money($rItem->effective_unit_price) }}</td>
                            <td class="wh-table__num">{{ format_qty($rItem->vat_rate) }}%</td>
                            <td class="wh-table__num"><strong>{{ format_money($rItem->total_amount) }}</strong></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="wh-muted">{{ __('No receipts in selected period.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="wh-card wh-section-anchor" id="bao-cao-xuat">
        <h2 class="wh-card__title">{{ __('Goods Issue Report (Lot Breakdown)') }}</h2>
        <div class="wh-table-scroll">
            <table class="wh-table">
                <thead>
                    <tr>
                        <th>{{ __('Issue No') }}</th>
                        <th>{{ __('Date') }}</th>
                        <th>{{ __('Warehouse') }}</th>
                        <th>{{ __('Item') }}</th>
                        <th>{{ __('Source Lot') }}</th>
                        <th class="wh-table__num">{{ __('Qty') }}</th>
                        <th class="wh-table__num">{{ __('Unit Cost') }}</th>
                        <th class="wh-table__num">{{ __('COGS Adj') }}</th>
                        <th class="wh-table__num">{{ __('Effective COGS') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($report['issue_allocations'] as $alloc)
                        <tr>
                            <td><a href="{{ route('issues.show', $alloc->stock_issue_id) }}" class="wh-tag wh-tag--blue">{{ $alloc->issue_code }}</a></td>
                            <td>{{ \Carbon\Carbon::parse($alloc->issue_date)->format('d/m/Y') }}</td>
                            <td>{{ $alloc->unit_name }}</td>
                            <td>{{ $alloc->item_name }}</td>
                            <td>{{ $alloc->lot_receipt_code ?? '—' }}</td>
                            <td class="wh-table__num">{{ format_qty($alloc->qty) }} {{ $alloc->unit_of_measure }}</td>
                            <td class="wh-table__num">{{ format_money($alloc->unit_price) }}</td>
                            <td class="wh-table__num">{{ format_money($alloc->cogs_adjustment_amount) }}</td>
                            <td class="wh-table__num"><strong>{{ format_money((float) $alloc->amount + (float) $alloc->cogs_adjustment_amount) }}</strong></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="wh-muted">{{ __('No issues in selected period.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    @if ($canViewAllUnits)
        <section class="wh-card wh-section-anchor" id="tong-hop">
            <h2 class="wh-card__title">{{ __('Consolidated Unit Summary') }}</h2>
            <div class="wh-table-scroll">
                <table class="wh-table">
                    <thead>
                        <tr>
                            <th>{{ __('Unit') }}</th>
                            <th class="wh-table__num">{{ __('Opening Value') }}</th>
                            <th class="wh-table__num">{{ __('Receipt Value') }}</th>
                            <th class="wh-table__num">{{ __('Issue Value') }}</th>
                            <th class="wh-table__num">{{ __('Adjustment Value') }}</th>
                            <th class="wh-table__num">{{ __('Closing Value') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($report['unit_summaries'] as $sum)
                            <tr>
                                <td><strong>{{ $sum['unit_code'] }}</strong> — {{ $sum['unit_name'] }}</td>
                                <td class="wh-table__num">{{ format_money($sum['opening_value']) }}</td>
                                <td class="wh-table__num">{{ format_money($sum['in_value']) }}</td>
                                <td class="wh-table__num">{{ format_money($sum['out_value']) }}</td>
                                <td class="wh-table__num">{{ format_money($sum['adj_value']) }}</td>
                                <td class="wh-table__num"><strong>{{ format_money($sum['closing_value']) }}</strong></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="wh-muted">{{ __('No data available.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @endif
@endsection
