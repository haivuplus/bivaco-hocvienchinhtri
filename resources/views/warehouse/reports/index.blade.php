@extends('layouts.warehouse')

@section('title', __('Reports'))
@section('breadcrumb', __('REPORTS'))
@section('page_title', __('Warehouse Reports'))
@section('page_desc', __('Statutory turnover report (Form 09), warehouse ledger, stock card (S12-DN), and value consolidation'))

@section('content')
    @php
        $period = $report['period'];
        $activeTab = $report['active_tab'];
        $selectedUnit = $report['selected_unit'];
        $selectedItem = $report['selected_item'];

        $tabQuery = array_filter([
            'period_type' => $period['period_type'],
            'year' => $period['year'],
            'quarter' => $period['period_type'] === 'quarter' ? $period['quarter'] : null,
            'month' => $period['period_type'] === 'month' ? $period['month'] : null,
            'from_date' => $period['period_type'] === 'custom' ? $period['from_date'] : null,
            'to_date' => $period['period_type'] === 'custom' ? $period['to_date'] : null,
            'department_id' => $report['department_id'],
            'unit_id' => $selectedUnit?->id,
            'item_id' => $selectedItem?->id,
        ], static fn ($v) => $v !== null && $v !== '');

        $baseQuery = $tabQuery;
    @endphp

    <section class="wh-card wh-report-control wh-no-print">
        <h2 class="wh-card__title wh-report-control__title">{{ __('Statutory Reports') }}</h2>

        <div class="wh-tabs wh-report-tabs">
            <a href="{{ route('reports.index', array_merge($tabQuery, ['tab' => 'bieu09'])) }}"
               class="wh-tabs__item {{ $activeTab === 'bieu09' ? 'wh-tabs__item--active' : '' }}">
                {{ __('Turnover Report (Form 09)') }}
            </a>
            <a href="{{ route('reports.index', array_merge($tabQuery, ['tab' => 'so_kho'])) }}"
               class="wh-tabs__item {{ $activeTab === 'so_kho' ? 'wh-tabs__item--active' : '' }}">
                {{ __('Warehouse Ledger') }}
            </a>
            <a href="{{ route('reports.index', array_merge($tabQuery, ['tab' => 'the_kho'])) }}"
               class="wh-tabs__item {{ $activeTab === 'the_kho' ? 'wh-tabs__item--active' : '' }}">
                {{ __('Stock Card') }}
            </a>
            <a href="{{ route('reports.index', array_merge($tabQuery, ['tab' => 'tong_hop'])) }}"
               class="wh-tabs__item {{ $activeTab === 'tong_hop' ? 'wh-tabs__item--active' : '' }}">
                {{ __('Turnover Value Summary') }}
            </a>
        </div>

        <form method="GET" action="{{ route('reports.index') }}" class="wh-report-filter-bar js-report-filter-form">
            <input type="hidden" name="tab" value="{{ $activeTab }}">

            <div class="wh-report-filter-bar__fields">
                <div class="wh-field">
                    <label for="report_period_type">{{ __('Reporting Period') }}</label>
                    <select id="report_period_type" name="period_type" class="js-report-auto-submit">
                        <option value="quarter" @selected($period['period_type'] === 'quarter')>{{ __('Quarter') }}</option>
                        <option value="month" @selected($period['period_type'] === 'month')>{{ __('Month') }}</option>
                        <option value="year" @selected($period['period_type'] === 'year')>{{ __('Year') }}</option>
                        <option value="custom" @selected($period['period_type'] === 'custom')>{{ __('Custom Dates') }}</option>
                    </select>
                </div>

                @if ($period['period_type'] !== 'custom')
                    <div class="wh-field wh-field--compact">
                        <label for="report_year">{{ __('Year') }}</label>
                        <select id="report_year" name="year" class="js-report-auto-submit">
                            @foreach ($period['years'] as $yr)
                                <option value="{{ $yr }}" @selected((int) $period['year'] === (int) $yr)>{{ $yr }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                @if ($period['period_type'] === 'quarter')
                    <div class="wh-field wh-field--compact">
                        <label for="report_quarter">{{ __('Quarter') }}</label>
                        <select id="report_quarter" name="quarter" class="js-report-auto-submit">
                            @for ($q = 1; $q <= 4; $q++)
                                <option value="{{ $q }}" @selected((int) $period['quarter'] === $q)>{{ $q }}</option>
                            @endfor
                        </select>
                    </div>
                @elseif ($period['period_type'] === 'month')
                    <div class="wh-field wh-field--compact">
                        <label for="report_month">{{ __('Month') }}</label>
                        <select id="report_month" name="month" class="js-report-auto-submit">
                            @for ($m = 1; $m <= 12; $m++)
                                <option value="{{ $m }}" @selected((int) $period['month'] === $m)>{{ $m }}</option>
                            @endfor
                        </select>
                    </div>
                @elseif ($period['period_type'] === 'custom')
                    <div class="wh-field">
                        <label for="report_from_date">{{ __('From Date') }}</label>
                        <input id="report_from_date" type="date" name="from_date" value="{{ $period['from_date'] }}" class="js-report-auto-submit">
                    </div>
                    <div class="wh-field">
                        <label for="report_to_date">{{ __('To Date') }}</label>
                        <input id="report_to_date" type="date" name="to_date" value="{{ $period['to_date'] }}" class="js-report-auto-submit">
                    </div>
                @endif

                @if (in_array($activeTab, ['bieu09', 'tong_hop'], true) && ! $report['is_unit_scoped'])
                    <div class="wh-field">
                        <label for="report_department_id">{{ __('Department') }}</label>
                        <select id="report_department_id"
                                name="department_id"
                                class="js-select2-ajax js-report-auto-submit"
                                data-ajax-url="{{ route('lookups.departments') }}"
                                data-placeholder="{{ __('All departments') }}"
                                data-allow-clear="true">
                            <option value="">{{ __('All departments') }}</option>
                            @foreach ($report['departments'] as $dept)
                                @if ((int) ($report['department_id'] ?? 0) === $dept->id)
                                    <option value="{{ $dept->id }}" selected>{{ $dept->name }}</option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                @endif

                @if (in_array($activeTab, ['so_kho', 'the_kho'], true))
                    <div class="wh-field wh-field--wide">
                        <label for="report_unit_id">{{ __('Warehouse') }}</label>
                        <select id="report_unit_id"
                                name="unit_id"
                                class="js-select2-ajax js-report-auto-submit"
                                data-ajax-url="{{ route('lookups.units') }}"
                                data-scope="accessible"
                                data-placeholder="{{ __('Select warehouse') }}"
                                data-allow-clear="false"
                                @disabled($report['is_unit_scoped'])>
                            @if ($selectedUnit)
                                <option value="{{ $selectedUnit->id }}" selected>{{ $selectedUnit->name }}</option>
                            @endif
                        </select>
                    </div>
                @endif

                @if ($activeTab === 'the_kho')
                    <div class="wh-field wh-field--wide">
                        <label for="report_item_id">{{ __('Material / Goods') }}</label>
                        <select id="report_item_id"
                                name="item_id"
                                class="js-select2-ajax js-report-auto-submit"
                                data-ajax-url="{{ route('lookups.items') }}"
                                data-placeholder="{{ __('Select item') }}"
                                data-allow-clear="false">
                            @if ($selectedItem)
                                <option value="{{ $selectedItem->id }}" selected>{{ $selectedItem->code }} — {{ $selectedItem->name }}</option>
                            @endif
                        </select>
                    </div>
                @endif
            </div>

            @if (has_permission('reports.export'))
                <div class="wh-report-filter-bar__actions">
                    <button type="button" class="wh-btn js-print-page">
                        <i class="material-icons-outlined" aria-hidden="true">print</i>
                        <span>{{ __('Print / Export PDF') }}</span>
                    </button>
                    <a href="{{ route('reports.export', array_merge($tabQuery, ['tab' => $activeTab])) }}"
                       class="wh-btn wh-btn--soft">
                        <i class="material-icons-outlined" aria-hidden="true">table_view</i>
                        <span>{{ __('Export Excel') }}</span>
                    </a>
                </div>
            @endif
        </form>
    </section>

    <section class="wh-card wh-report-sheet">
        @if ($activeTab === 'so_kho')
            @include('warehouse.reports.partials._so_kho')
        @elseif ($activeTab === 'the_kho')
            @include('warehouse.reports.partials._the_kho')
        @elseif ($activeTab === 'tong_hop')
            @include('warehouse.reports.partials._tong_hop')
        @else
            @include('warehouse.reports.partials._bieu09')
        @endif
    </section>
@endsection
