@extends('layouts.warehouse')

@section('title', __('Overview'))
@section('breadcrumb', __('OVERVIEW'))
@section('page_title', __('Overview'))
@section('page_desc', __('Inventory control dashboard across units'))

@section('content')
    @if ($overview['pending_adjustment_count'] > 0 || $overview['pending_discrepancy_count'] > 0)
        <div class="wh-notice">
            <strong>{{ __('Pending Control Attention') }}:</strong>
            {{ __('There are :adj pending receipt adjustment(s) and :disc unresolved discrepancy record(s).', [
                'adj' => $overview['pending_adjustment_count'],
                'disc' => $overview['pending_discrepancy_count'],
            ]) }}
            @if (has_permission(['adjustments.view', 'discrepancies.view']))
                <a href="{{ route('adjustments.index') }}" class="wh-btn wh-btn--secondary wh-btn--sm">{{ __('Review Now') }}</a>
            @endif
        </div>
    @endif

    <div class="wh-cards">
        <div class="wh-metric">
            <div class="wh-metric__label">{{ __('Inventory Value (excl. VAT)') }}</div>
            <strong class="wh-metric__value">{{ format_money($overview['total_inventory_value']) }}</strong>
            <div class="wh-metric__meta">{{ __('Live calculated balance') }}</div>
        </div>
        <div class="wh-metric">
            <div class="wh-metric__label">{{ __('Receipts Value This Month') }}</div>
            <strong class="wh-metric__value">{{ format_money($overview['monthly_receipt_value']) }}</strong>
            <div class="wh-metric__meta">{{ __('Active posted receipts') }}</div>
        </div>
        <div class="wh-metric">
            <div class="wh-metric__label">{{ __('Issues COGS This Month') }}</div>
            <strong class="wh-metric__value">{{ format_money($overview['monthly_issue_value']) }}</strong>
            <div class="wh-metric__meta">{{ __('Includes COGS adjustments') }}</div>
        </div>
        <div class="wh-metric">
            <div class="wh-metric__label">{{ __('Managed Units / Warehouses') }}</div>
            <strong class="wh-metric__value">{{ $overview['active_unit_count'] }}</strong>
            <div class="wh-metric__meta {{ $overview['below_min_count'] > 0 ? 'wh-metric__meta--warn' : '' }}">
                {{ __(':count item(s) below minimum stock', ['count' => $overview['below_min_count']]) }}
            </div>
        </div>
    </div>

    <div class="wh-two-cols">
        <section class="wh-card">
            <h2 class="wh-card__title">{{ __('Inventory Value by Unit') }}</h2>
            @forelse ($overview['unit_bars'] as $bar)
                <div class="wh-barline">
                    <span class="wh-barline__name" title="{{ $bar['name'] }}">{{ $bar['name'] }}</span>
                    <progress class="wh-barline__progress" value="{{ $bar['percent'] }}" max="100"></progress>
                    <span class="wh-barline__num">{{ number_format($bar['total_value'] / 1000000, 1, '.', ',') }} {{ __('M') }}</span>
                </div>
            @empty
                <p class="wh-muted">{{ __('No inventory value recorded yet.') }}</p>
            @endforelse
            <p class="wh-subtle">{{ __('Calculated directly from active unit stock ledgers and approved adjustments.') }}</p>
        </section>

        <section class="wh-card">
            <h2 class="wh-card__title">{{ __('Overview by Control Module') }}</h2>
            <div class="wh-statrow">
                <span>{{ __('Goods Receipts') }}</span>
                <b>{{ __('Direct edit before issue; locked & adjusted after issue') }}</b>
            </div>
            <div class="wh-statrow">
                <span>{{ __('Goods Issues') }}</span>
                <b>{{ __('FIFO multi-lot split / Weighted Average / Specific Lot') }}</b>
            </div>
            <div class="wh-statrow">
                <span>{{ __('Adjustments & Discrepancies') }}</span>
                <b>{{ __('Non-negative check & multi-issue COGS reconciliation') }}</b>
            </div>
            <div class="wh-statrow">
                <span>{{ __('Reports') }}</span>
                <b>{{ __('In – Out – Stock & unit consolidation') }}</b>
            </div>
        </section>
    </div>

    <section class="wh-card">
        <h2 class="wh-card__title">{{ __('Recent Transactions') }}</h2>
        <div class="wh-table-scroll">
            <table class="wh-table">
                <thead>
                    <tr>
                        <th>{{ __('Voucher No') }}</th>
                        <th>{{ __('Date') }}</th>
                        <th>{{ __('Type') }}</th>
                        <th>{{ __('Unit / Warehouse') }}</th>
                        <th>{{ __('Item') }}</th>
                        <th class="wh-table__num">{{ __('Quantity') }}</th>
                        <th class="wh-table__num">{{ __('Unit Price') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($overview['recent_transactions'] as $tx)
                        <tr>
                            <td><a href="{{ $tx['url'] }}" class="wh-tag wh-tag--blue"><span class="wh-code">{{ $tx['code'] }}</span></a></td>
                            <td>{{ $tx['date']?->format('d/m/Y') }}</td>
                            <td>
                                @if ($tx['type'] === 'receipt')
                                    <span class="wh-tag wh-tag--ok">{{ __('Receipt') }}</span>
                                @else
                                    <span class="wh-tag wh-tag--warn">{{ __('Issue') }}</span>
                                @endif
                            </td>
                            <td>{{ $tx['unit_name'] }}</td>
                            <td>{{ $tx['item_name'] }}</td>
                            <td class="wh-table__num">{{ format_qty($tx['qty']) }}</td>
                            <td class="wh-table__num">{{ format_unit_price($tx['unit_price']) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="wh-muted">{{ __('No transactions posted yet.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="wh-card">
        <h2 class="wh-card__title">{{ __('Quick Access') }}</h2>
        <div class="wh-quick-links">
            @if (has_permission('receipts.view'))
                <a href="{{ route('receipts.index') }}" class="wh-quick-links__item">{{ __('Goods Receipts') }} <span>&rsaquo;</span></a>
            @endif
            @if (has_permission('issues.view'))
                <a href="{{ route('issues.index') }}" class="wh-quick-links__item">{{ __('Goods Issues') }} <span>&rsaquo;</span></a>
            @endif
            @if (has_permission(['adjustments.view', 'discrepancies.view']))
                <a href="{{ route('adjustments.index') }}" class="wh-quick-links__item">{{ __('Adjustments & Discrepancies') }} <span>&rsaquo;</span></a>
            @endif
            @if (has_permission('inventory.view'))
                <a href="{{ route('inventory.index') }}" class="wh-quick-links__item">{{ __('Inventory') }} <span>&rsaquo;</span></a>
            @endif
            @if (has_permission(['reports.view_unit', 'reports.view_all']))
                <a href="{{ route('reports.index') }}" class="wh-quick-links__item">{{ __('Reports') }} <span>&rsaquo;</span></a>
            @endif
        </div>
    </section>
@endsection
