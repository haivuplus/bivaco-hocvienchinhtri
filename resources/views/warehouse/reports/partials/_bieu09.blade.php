@php
    $bieu09 = $report['bieu09'];
    $period = $report['period'];
    $fmt = static fn (float $value, bool $alwaysZero = false): string => abs($value) >= 0.01
        ? format_money($value, withSymbol: false)
        : ($alwaysZero ? '0' : '');
@endphp

<div class="wh-report-sheet__head">
    <div class="wh-report-sheet__org">
        <div class="wh-report-sheet__org-main">{{ __('POLITICAL ACADEMY') }}</div>
        <div class="wh-report-sheet__org-sub">{{ $bieu09['header_subunit'] }}</div>
    </div>
    <div class="wh-report-sheet__code">
        <em>{{ __('Form No: 09') }}</em>
    </div>
</div>

<div class="wh-report-sheet__title-block">
    <h3 class="wh-report-sheet__title">{{ __('MATERIAL AND GOODS TURNOVER REPORT') }}</h3>
    <div class="wh-report-sheet__period">{{ $period['period_upper'] }}</div>
    <div class="wh-report-sheet__currency"><em>{{ __('Unit of currency: VND') }}</em></div>
</div>

<div class="wh-table-scroll">
    <table class="wh-report-table wh-report-table--wide">
        <thead>
            <tr>
                <th rowspan="2" class="wh-report-table__col-stt">{{ __('STT') }}</th>
                <th rowspan="2" class="wh-report-table__col-name">{{ __('Warehouse Name') }}</th>
                <th rowspan="2" class="wh-report-table__col-num">{{ __('Opening Inventory') }}</th>
                <th colspan="4">{{ __('Receipts in :period', ['period' => $period['period_lower']]) }}</th>
                <th colspan="5">{{ __('Issues in :period', ['period' => $period['period_lower']]) }}</th>
                <th rowspan="2" class="wh-report-table__col-num">{{ __('Closing Inventory') }}</th>
            </tr>
            <tr>
                <th class="wh-report-table__col-num">{{ __('Allocated by superior') }}</th>
                <th class="wh-report-table__col-num">{{ __('Self-purchased') }}</th>
                <th class="wh-report-table__col-num">{{ __('Other') }}</th>
                <th class="wh-report-table__col-num">{{ __('Subtotal') }}</th>
                <th class="wh-report-table__col-num">{{ __('Internal usage') }}</th>
                <th class="wh-report-table__col-num">{{ __('Issued to unit') }}</th>
                <th class="wh-report-table__col-num">{{ __('Liquidation, sale') }}</th>
                <th class="wh-report-table__col-num">{{ __('Other') }}</th>
                <th class="wh-report-table__col-num">{{ __('Total Issued') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($bieu09['rows'] as $row)
                <tr>
                    <td class="wh-report-table__center">{{ $row['stt'] }}</td>
                    <td>
                        <a href="{{ route('reports.index', array_merge($baseQuery, ['tab' => 'so_kho', 'unit_id' => $row['unit_id']])) }}"
                           class="wh-report-link wh-report-link--plain">
                            {{ $row['unit_name'] }}
                        </a>
                    </td>
                    <td class="wh-report-table__num">{{ $fmt($row['opening'], true) }}</td>
                    <td class="wh-report-table__num">{{ $fmt($row['in_superior']) }}</td>
                    <td class="wh-report-table__num">{{ $fmt($row['in_self_purchase']) }}</td>
                    <td class="wh-report-table__num">{{ $fmt($row['in_other']) }}</td>
                    <td class="wh-report-table__num">{{ $fmt($row['in_total'], true) }}</td>
                    <td class="wh-report-table__num">{{ $fmt($row['out_use']) }}</td>
                    <td class="wh-report-table__num">{{ $fmt($row['out_transfer']) }}</td>
                    <td class="wh-report-table__num">{{ $fmt($row['out_sale_liquidation']) }}</td>
                    <td class="wh-report-table__num">{{ $fmt($row['out_other']) }}</td>
                    <td class="wh-report-table__num">{{ $fmt($row['out_total'], true) }}</td>
                    <td class="wh-report-table__num">{{ $fmt($row['closing'], true) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="13" class="wh-report-table__center wh-muted">{{ __('No warehouses available in scope.') }}</td>
                </tr>
            @endforelse
        </tbody>
        @if ($bieu09['rows']->isNotEmpty())
            @php $totals = $bieu09['totals']; @endphp
            <tfoot>
                <tr>
                    <td></td>
                    <td>{{ __('Total') }}</td>
                    <td class="wh-report-table__num">{{ $fmt($totals['opening'], true) }}</td>
                    <td class="wh-report-table__num">{{ $fmt($totals['in_superior'], true) }}</td>
                    <td class="wh-report-table__num">{{ $fmt($totals['in_self_purchase'], true) }}</td>
                    <td class="wh-report-table__num">{{ $fmt($totals['in_other'], true) }}</td>
                    <td class="wh-report-table__num">{{ $fmt($totals['in_total'], true) }}</td>
                    <td class="wh-report-table__num">{{ $fmt($totals['out_use'], true) }}</td>
                    <td class="wh-report-table__num">{{ $fmt($totals['out_transfer'], true) }}</td>
                    <td class="wh-report-table__num">{{ $fmt($totals['out_sale_liquidation'], true) }}</td>
                    <td class="wh-report-table__num">{{ $fmt($totals['out_other'], true) }}</td>
                    <td class="wh-report-table__num">{{ $fmt($totals['out_total'], true) }}</td>
                    <td class="wh-report-table__num">{{ $fmt($totals['closing'], true) }}</td>
                </tr>
            </tfoot>
        @endif
    </table>
</div>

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
