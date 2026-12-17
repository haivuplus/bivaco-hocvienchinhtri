@php
    $theKho = $report['the_kho'];
    $period = $report['period'];
    $selectedUnit = $report['selected_unit'];
    $selectedItem = $report['selected_item'];
@endphp

<div class="wh-report-sheet__head wh-report-sheet__head--top-aligned">
    <div class="wh-report-sheet__org">
        <div class="wh-report-sheet__org-main">
            {{ __('Unit') }}: {{ __('POLITICAL ACADEMY') }} &ndash; {{ $selectedUnit?->name ?? '—' }}
        </div>
        <div class="wh-report-sheet__address">
            {{ __('Address') }}: ..................
        </div>
    </div>
    <div class="wh-report-sheet__code wh-report-sheet__code--wide">
        <div class="wh-report-sheet__form-bold">{{ __('Form S12-DN') }}</div>
        <div class="wh-report-sheet__circular">
            <em>{{ __('(Issued under Circular 99/2025/TT-BTC dated October 27, 2025 of the Ministry of Finance)') }}</em>
        </div>
    </div>
</div>

<div class="wh-report-sheet__title-block">
    <h3 class="wh-report-sheet__title">{{ __('STOCK CARD') }}</h3>
    <div class="wh-report-sheet__card-meta">
        {{ __('Card date') }}: {{ now()->format('d/m/Y') }} &nbsp;&nbsp; {{ __('Sheet No.') }}: 01
    </div>
</div>

<div class="wh-report-card-info">
    <div>- {{ __('Material name, brand, specification') }}: <strong>{{ $selectedItem?->name ?? '—' }}</strong></div>
    <div>- {{ __('Unit of measure') }}: <strong>{{ $selectedItem?->unit_of_measure ?? '—' }}</strong></div>
    <div>- {{ __('Item code') }}: <strong>{{ $selectedItem?->code ?? '—' }}</strong></div>
</div>

<div class="wh-table-scroll">
    <table class="wh-report-table">
        <thead>
            <tr>
                <th rowspan="2" class="wh-report-table__col-stt">{{ __('Ordinal No.') }}</th>
                <th rowspan="2" class="wh-report-table__col-date">{{ __('Day, month') }}</th>
                <th colspan="2">{{ __('Document No.') }}</th>
                <th rowspan="2" class="wh-report-table__col-desc">{{ __('Voucher Description') }}</th>
                <th rowspan="2" class="wh-report-table__col-date">{{ __('In / Out Date') }}</th>
                <th colspan="3">{{ __('Quantity') }}</th>
                <th rowspan="2" class="wh-report-table__col-sign">{{ __('Accountant signature') }}</th>
            </tr>
            <tr>
                <th class="wh-report-table__col-doc">{{ __('Receipt') }}</th>
                <th class="wh-report-table__col-doc">{{ __('Issue') }}</th>
                <th class="wh-report-table__col-qty">{{ __('Receipt') }}</th>
                <th class="wh-report-table__col-qty">{{ __('Issue') }}</th>
                <th class="wh-report-table__col-qty">{{ __('Balance') }}</th>
            </tr>
            <tr class="wh-report-table__letters">
                <th>A</th>
                <th>B</th>
                <th>C</th>
                <th>D</th>
                <th>E</th>
                <th>F</th>
                <th>1</th>
                <th>2</th>
                <th>3</th>
                <th>G</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td><em>{{ __('Opening balance') }}</em></td>
                <td></td>
                <td></td>
                <td></td>
                <td class="wh-report-table__center">{{ format_qty($theKho['opening_qty']) }}</td>
                <td></td>
            </tr>
            @forelse ($theKho['rows'] as $row)
                <tr>
                    <td class="wh-report-table__center">{{ $row['stt'] }}</td>
                    <td class="wh-report-table__center">{{ $row['doc_date'] }}</td>
                    <td class="wh-report-table__center">{{ $row['receipt_code'] }}</td>
                    <td class="wh-report-table__center">{{ $row['issue_code'] }}</td>
                    <td>{{ $row['description'] }}</td>
                    <td class="wh-report-table__center">{{ $row['movement_date'] }}</td>
                    <td class="wh-report-table__center">{{ $row['in_qty'] !== null ? format_qty($row['in_qty']) : '' }}</td>
                    <td class="wh-report-table__center">{{ $row['out_qty'] !== null ? format_qty($row['out_qty']) : '' }}</td>
                    <td class="wh-report-table__center">{{ format_qty($row['balance_qty']) }}</td>
                    <td></td>
                </tr>
            @empty
                <tr>
                    <td colspan="10" class="wh-report-table__center wh-muted">{{ __('No stock movements recorded for this item in selected period.') }}</td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td>{{ __('Period total') }}</td>
                <td class="wh-report-table__center">x</td>
                <td class="wh-report-table__center">{{ format_qty($theKho['total_in']) }}</td>
                <td class="wh-report-table__center">{{ format_qty($theKho['total_out']) }}</td>
                <td class="wh-report-table__center">{{ format_qty($theKho['closing_qty']) }}</td>
                <td class="wh-report-table__center">x</td>
            </tr>
        </tfoot>
    </table>
</div>

<div class="wh-report-card-footer">
    <div>- {{ __('This ledger has :pages page(s), numbered from page 01 to page 01.', ['pages' => 1]) }}</div>
    <div>- {{ __('Ledger opening date') }}: {{ $period['from_formatted'] }}</div>
</div>

<div class="wh-report-signs">
    <div class="wh-report-signs__col">
        <div class="wh-report-signs__role">{{ __('STOREKEEPER') }}</div>
        <div class="wh-report-signs__hint">({{ __('Signature, full name') }})</div>
    </div>
    <div class="wh-report-signs__col">
        <div class="wh-report-signs__role">{{ __('HEAD OF DEPARTMENT (SECTION)') }}</div>
        <div class="wh-report-signs__hint">({{ __('Signature, full name') }})</div>
    </div>
    <div class="wh-report-signs__col">
        <div class="wh-report-signs__date">{{ __('Day ..... month ..... year .....') }}</div>
        <div class="wh-report-signs__role">{{ __('COMMANDER OF UNIT') }}</div>
        <div class="wh-report-signs__hint">({{ __('Signature, full name') }})</div>
    </div>
</div>
