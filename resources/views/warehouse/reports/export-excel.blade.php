@php
    $activeTab = $report['active_tab'];
    $baseQuery = [];
@endphp
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('Reports') }}</title>
    <style>
        body {
            font-family: "Times New Roman", Times, serif;
            font-size: 12pt;
            color: #000000;
        }
        table {
            border-collapse: collapse;
            width: 100%;
        }
        th, td {
            border: 1px solid #000000;
            padding: 4px 6px;
            vertical-align: middle;
        }
        th {
            font-weight: bold;
            text-align: center;
            background-color: #f3f4f6;
        }
        .wh-report-table__num {
            text-align: right;
            mso-number-format: "\#\,\#\#0";
        }
        .wh-report-table__center {
            text-align: center;
        }
        .wh-report-sheet__title-block {
            text-align: center;
            margin: 12px 0;
        }
        .wh-report-signs {
            margin-top: 20px;
        }
        a {
            color: inherit;
            text-decoration: none;
        }
    </style>
</head>
<body>
    @if ($activeTab === 'so_kho')
        @include('warehouse.reports.partials._so_kho')
    @elseif ($activeTab === 'the_kho')
        @include('warehouse.reports.partials._the_kho')
    @elseif ($activeTab === 'tong_hop')
        @include('warehouse.reports.partials._tong_hop')
    @else
        @include('warehouse.reports.partials._bieu09')
    @endif
</body>
</html>
