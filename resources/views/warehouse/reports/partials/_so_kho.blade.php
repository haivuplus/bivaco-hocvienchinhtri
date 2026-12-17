@php
    $soKho = $report['so_kho'];
    $period = $report['period'];
    $selectedUnit = $report['selected_unit'];
    $fmtMoney = static fn (float $value, bool $alwaysZero = false): string => abs($value) >= 0.01
        ? format_money($value, withSymbol: false)
        : ($alwaysZero ? '0' : '');
@endphp

<div class="wh-report-sheet__head">
    <div class="wh-report-sheet__org">
        <div class="wh-report-sheet__org-main">{{ __('POLITICAL ACADEMY') }}</div>
        @if ($selectedUnit?->department)
            <div class="wh-report-sheet__org-sub">{{ mb_strtoupper($selectedUnit->department->name, 'UTF-8') }}</div>
        @endif
        <div class="wh-report-sheet__org-warehouse">
            {{ __('Warehouse') }}: <strong>{{ $selectedUnit?->name ?? '—' }}</strong>
        </div>
    </div>
</div>

<div class="wh-report-sheet__title-block">
    <h3 class="wh-report-sheet__title">{{ __('WAREHOUSE LEDGER') }}</h3>
    <div class="wh-report-sheet__period">{{ $period['period_upper'] }}</div>
    <div class="wh-report-sheet__currency"><em>{{ __('Unit of currency: VND') }}</em></div>
</div>

<div class="wh-table-scroll">
    <table class="wh-report-table">
        <thead>
            <tr>
                <th rowspan="2" class="wh-report-table__col-stt">{{ __('STT') }}</th>
                <th rowspan="2" class="wh-report-table__col-name">{{ __('Material / Goods Name') }}</th>
                <th rowspan="2" class="wh-report-table__col-uom">{{ __('UOM') }}</th>
                <th rowspan="2" class="wh-report-table__col-num">{{ __('Unit Price') }}</th>
                <th colspan="2">{{ __('Opening Inventory') }}</th>
                <th colspan="2">{{ __('Receipts in :period', ['period' => $period['period_lower']]) }}</th>
                <th colspan="2">{{ __('Issues in :period', ['period' => $period['period_lower']]) }}</th>
                <th colspan="2">{{ __('Closing Inventory') }}</th>
            </tr>
            <tr>
                <th class="wh-report-table__col-qty">{{ __('Quantity') }}</th>
                <th class="wh-report-table__col-num">{{ __('Amount') }}</th>
                <th class="wh-report-table__col-qty">{{ __('Quantity') }}</th>
                <th class="wh-report-table__col-num">{{ __('Amount') }}</th>
                <th class="wh-report-table__col-qty">{{ __('Quantity') }}</th>
                <th class="wh-report-table__col-num">{{ __('Amount') }}</th>
                <th class="wh-report-table__col-qty">{{ __('Quantity') }}</th>
                <th class="wh-report-table__col-num">{{ __('Amount') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($soKho['rows'] as $row)
                @php
                    $hasOpen = abs($row['opening_qty']) >= 0.0005 || abs($row['opening_value']) >= 0.01;
                    $hasIn = abs($row['in_qty']) >= 0.0005 || abs($row['in_value']) >= 0.01;
                    $hasOut = abs($row['out_qty']) >= 0.0005 || abs($row['out_value']) >= 0.01;
                    $hasClose = abs($row['closing_qty']) >= 0.0005 || abs($row['closing_value']) >= 0.01;
                @endphp
                <tr>
                    <td class="wh-report-table__center">{{ $row['stt'] }}</td>
                    <td>
                        <a href="{{ route('reports.index', array_merge($baseQuery, ['tab' => 'the_kho', 'unit_id' => $selectedUnit?->id, 'item_id' => $row['item_id']])) }}"
                           class="wh-report-link">
                            {{ $row['item_name'] }}
                        </a>
                    </td>
                    <td class="wh-report-table__center">{{ $row['unit_of_measure'] }}</td>
                    <td class="wh-report-table__num">{{ $fmtMoney($row['unit_price']) }}</td>
                    <td class="wh-report-table__num">{{ $hasOpen ? format_qty($row['opening_qty']) : '' }}</td>
                    <td class="wh-report-table__num">{{ $hasOpen ? $fmtMoney($row['opening_value'], true) : '' }}</td>
                    <td class="wh-report-table__num">{{ $hasIn ? format_qty($row['in_qty']) : '' }}</td>
                    <td class="wh-report-table__num">{{ $hasIn ? $fmtMoney($row['in_value'], true) : '' }}</td>
                    <td class="wh-report-table__num">{{ $hasOut ? format_qty($row['out_qty']) : '' }}</td>
                    <td class="wh-report-table__num">{{ $hasOut ? $fmtMoney($row['out_value'], true) : '' }}</td>
                    <td class="wh-report-table__num">{{ $hasClose ? format_qty($row['closing_qty']) : '' }}</td>
                    <td class="wh-report-table__num">{{ $hasClose ? $fmtMoney($row['closing_value'], true) : '' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="12" class="wh-report-table__center wh-muted">{{ __('No movements found in this warehouse for selected period.') }}</td>
                </tr>
            @endforelse
        </tbody>
        @if ($soKho['rows']->isNotEmpty())
            @php $totals = $soKho['totals']; @endphp
            <tfoot>
                <tr>
                    <td></td>
                    <td>{{ __('Subtotal') }}</td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td class="wh-report-table__num">{{ $fmtMoney($totals['opening_value'], true) }}</td>
                    <td></td>
                    <td class="wh-report-table__num">{{ $fmtMoney($totals['in_value'], true) }}</td>
                    <td></td>
                    <td class="wh-report-table__num">{{ $fmtMoney($totals['out_value'], true) }}</td>
                    <td></td>
                    <td class="wh-report-table__num">{{ $fmtMoney($totals['closing_value'], true) }}</td>
                </tr>
            </tfoot>
        @endif
    </table>
</div>

<p class="wh-report-words">
    <em>{{ __('Closing inventory value (in words)') }}: {{ $soKho['closing_words'] }}./.</em>
</p>

<div class="wh-report-signs">
    <div class="wh-report-signs__col">
        <div class="wh-report-signs__role">{{ __('REPORT PREPARER') }}</div>
        <div class="wh-report-signs__hint">({{ __('Signature, full name') }})</div>
    </div>
    <div class="wh-report-signs__col">
        <div class="wh-report-signs__role">{{ __('HEAD OF DEPARTMENT (SECTION)') }}</div>
        <div class="wh-report-signs__hint">({{ __('Signature, full name') }})</div>
    </div>
    <div class="wh-report-signs__col">
        <div class="wh-report-signs__date">{{ $period['end_date_sentence'] }}</div>
        <div class="wh-report-signs__role">{{ __('COMMANDER OF UNIT') }}</div>
        <div class="wh-report-signs__hint">({{ __('Signature, full name') }})</div>
    </div>
</div>
