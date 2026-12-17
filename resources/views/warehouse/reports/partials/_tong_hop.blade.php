@php
    $tongHop = $report['tong_hop'];
    $period = $report['period'];
    $fmt = static fn (float $value, bool $alwaysZero = false): string => abs($value) >= 0.01
        ? format_money($value, withSymbol: false)
        : ($alwaysZero ? '0' : '');
@endphp

<div class="wh-report-sheet__head">
    <div class="wh-report-sheet__org">
        <div class="wh-report-sheet__org-main">{{ __('MINISTRY OF NATIONAL DEFENCE') }}</div>
        <div class="wh-report-sheet__org-main">{{ __('POLITICAL ACADEMY') }}</div>
    </div>
</div>

<div class="wh-report-sheet__title-block">
    <h3 class="wh-report-sheet__title">
        {{ __('CONSOLIDATED VALUE OF MATERIALS AND GOODS TURNOVER THROUGH WAREHOUSES :period', ['period' => $period['period_upper']]) }}
    </h3>
</div>

<div class="wh-report-sheet__currency-right">
    <em>{{ __('Unit of currency: VND (TitleCase)') }}</em>
</div>

<div class="wh-table-scroll">
    <table class="wh-report-table wh-report-table--wide">
        <thead>
            <tr>
                <th rowspan="2" class="wh-report-table__col-name">{{ __('Content') }}</th>
                <th rowspan="2" class="wh-report-table__col-num">{{ __('Opening :unit inventory', ['unit' => $period['period_noun']]) }}</th>
                <th colspan="4">{{ __('Receipts during :unit', ['unit' => $period['period_noun']]) }}</th>
                <th colspan="5">{{ __('Issues during :unit', ['unit' => $period['period_noun']]) }}</th>
                <th rowspan="2" class="wh-report-table__col-num">{{ __('Closing :unit inventory', ['unit' => $period['period_noun']]) }}</th>
            </tr>
            <tr>
                <th class="wh-report-table__col-num">{{ __('From superior') }}</th>
                <th class="wh-report-table__col-num">{{ __('Self-purchased') }}</th>
                <th class="wh-report-table__col-num">{{ __('Other') }}</th>
                <th class="wh-report-table__col-num">{{ __('Total receipts') }}</th>
                <th class="wh-report-table__col-num">{{ __('Internal usage') }}</th>
                <th class="wh-report-table__col-num">{{ __('Issued to unit') }}</th>
                <th class="wh-report-table__col-num">{{ __('Liquidation, sale') }}</th>
                <th class="wh-report-table__col-num">{{ __('Other') }}</th>
                <th class="wh-report-table__col-num">{{ __('Total issues') }}</th>
            </tr>
            <tr class="wh-report-table__letters">
                <th>A</th>
                <th>1</th>
                <th>2</th>
                <th>3</th>
                <th>4</th>
                <th>5=2+3+4</th>
                <th>6</th>
                <th>7</th>
                <th>8</th>
                <th>9</th>
                <th>10=6+7+8+9</th>
                <th>11=1+5-10</th>
            </tr>
        </thead>
        <tbody>
            @php $self = $tongHop['self_totals']; @endphp
            <tr class="wh-report-table__row-section">
                <td><strong>{{ __('I. HEADQUARTERS') }}</strong></td>
                <td class="wh-report-table__num"><strong>{{ $fmt($self['opening'], true) }}</strong></td>
                <td class="wh-report-table__num"><strong>{{ $fmt($self['in_superior'], true) }}</strong></td>
                <td class="wh-report-table__num"><strong>{{ $fmt($self['in_self_purchase'], true) }}</strong></td>
                <td class="wh-report-table__num"><strong>{{ $fmt($self['in_other'], true) }}</strong></td>
                <td class="wh-report-table__num"><strong>{{ $fmt($self['in_total'], true) }}</strong></td>
                <td class="wh-report-table__num"><strong>{{ $fmt($self['out_use'], true) }}</strong></td>
                <td class="wh-report-table__num"><strong>{{ $fmt($self['out_transfer'], true) }}</strong></td>
                <td class="wh-report-table__num"><strong>{{ $fmt($self['out_sale_liquidation'], true) }}</strong></td>
                <td class="wh-report-table__num"><strong>{{ $fmt($self['out_other'], true) }}</strong></td>
                <td class="wh-report-table__num"><strong>{{ $fmt($self['out_total'], true) }}</strong></td>
                <td class="wh-report-table__num"><strong>{{ $fmt($self['closing'], true) }}</strong></td>
            </tr>

            @foreach ($tongHop['groups'] as $group)
                @php $gTot = $group['totals']; @endphp
                <tr class="wh-report-table__row-group">
                    <td><strong>{{ $group['label'] }}</strong></td>
                    <td class="wh-report-table__num"><strong>{{ $fmt($gTot['opening'], true) }}</strong></td>
                    <td class="wh-report-table__num"><strong>{{ $fmt($gTot['in_superior'], true) }}</strong></td>
                    <td class="wh-report-table__num"><strong>{{ $fmt($gTot['in_self_purchase'], true) }}</strong></td>
                    <td class="wh-report-table__num"><strong>{{ $fmt($gTot['in_other'], true) }}</strong></td>
                    <td class="wh-report-table__num"><strong>{{ $fmt($gTot['in_total'], true) }}</strong></td>
                    <td class="wh-report-table__num"><strong>{{ $fmt($gTot['out_use'], true) }}</strong></td>
                    <td class="wh-report-table__num"><strong>{{ $fmt($gTot['out_transfer'], true) }}</strong></td>
                    <td class="wh-report-table__num"><strong>{{ $fmt($gTot['out_sale_liquidation'], true) }}</strong></td>
                    <td class="wh-report-table__num"><strong>{{ $fmt($gTot['out_other'], true) }}</strong></td>
                    <td class="wh-report-table__num"><strong>{{ $fmt($gTot['out_total'], true) }}</strong></td>
                    <td class="wh-report-table__num"><strong>{{ $fmt($gTot['closing'], true) }}</strong></td>
                </tr>
                @foreach ($group['children'] as $child)
                    <tr>
                        <td>{{ $child['label'] }}</td>
                        <td class="wh-report-table__num">{{ $fmt($child['opening'], true) }}</td>
                        <td class="wh-report-table__num">{{ $fmt($child['in_superior']) }}</td>
                        <td class="wh-report-table__num">{{ $fmt($child['in_self_purchase']) }}</td>
                        <td class="wh-report-table__num">{{ $fmt($child['in_other']) }}</td>
                        <td class="wh-report-table__num">{{ $fmt($child['in_total'], true) }}</td>
                        <td class="wh-report-table__num">{{ $fmt($child['out_use']) }}</td>
                        <td class="wh-report-table__num">{{ $fmt($child['out_transfer']) }}</td>
                        <td class="wh-report-table__num">{{ $fmt($child['out_sale_liquidation']) }}</td>
                        <td class="wh-report-table__num">{{ $fmt($child['out_other']) }}</td>
                        <td class="wh-report-table__num">{{ $fmt($child['out_total'], true) }}</td>
                        <td class="wh-report-table__num">{{ $fmt($child['closing'], true) }}</td>
                    </tr>
                @endforeach
            @endforeach

            <tr class="wh-report-table__row-group">
                <td><strong>{{ __('II. SUBORDINATE UNITS') }}</strong></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
            </tr>
        </tbody>
        @php $grand = $tongHop['grand_totals']; @endphp
        <tfoot>
            <tr>
                <td>{{ __('GRAND TOTAL (I+II)') }}</td>
                <td class="wh-report-table__num">{{ $fmt($grand['opening'], true) }}</td>
                <td class="wh-report-table__num">{{ $fmt($grand['in_superior'], true) }}</td>
                <td class="wh-report-table__num">{{ $fmt($grand['in_self_purchase'], true) }}</td>
                <td class="wh-report-table__num">{{ $fmt($grand['in_other'], true) }}</td>
                <td class="wh-report-table__num">{{ $fmt($grand['in_total'], true) }}</td>
                <td class="wh-report-table__num">{{ $fmt($grand['out_use'], true) }}</td>
                <td class="wh-report-table__num">{{ $fmt($grand['out_transfer'], true) }}</td>
                <td class="wh-report-table__num">{{ $fmt($grand['out_sale_liquidation'], true) }}</td>
                <td class="wh-report-table__num">{{ $fmt($grand['out_other'], true) }}</td>
                <td class="wh-report-table__num">{{ $fmt($grand['out_total'], true) }}</td>
                <td class="wh-report-table__num">{{ $fmt($grand['closing'], true) }}</td>
            </tr>
        </tfoot>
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
