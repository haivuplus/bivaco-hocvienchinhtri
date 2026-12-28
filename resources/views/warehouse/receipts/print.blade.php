<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>{{ __('Goods Receipt') }} {{ $receipt->code }} | {{ __('Form C30-HD') }}</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/icon?family=Material+Icons+Outlined">
    <link rel="stylesheet" href="{{ asset('assets/css/c30-print.css') }}?v={{ $appVersion }}">
</head>
<body class="wh-c30-body">
    <div class="wh-c30-toolbar wh-no-print">
        <div class="wh-c30-toolbar__title">
            {{ __('Goods Receipt') }} {{ $receipt->code }} — {{ __('Form C30-HD') }}
        </div>
        <div class="wh-c30-toolbar__actions">
            <button type="button" class="wh-c30-btn js-print-page">
                <i class="material-icons-outlined" aria-hidden="true">print</i>
                <span>{{ __('Print Voucher') }}</span>
            </button>
            <a href="{{ route('receipts.show', $receipt) }}" class="wh-c30-btn wh-c30-btn--secondary">{{ __('Details') }}</a>
            <a href="{{ route('receipts.index') }}" class="wh-c30-btn wh-c30-btn--secondary">{{ __('Back to List') }}</a>
        </div>
    </div>

    @php
        $receiptDate = $receipt->receipt_date;
        $docDate = $receipt->sourceIssue?->issue_date ?? $receiptDate;
        $blankRowsCount = max(0, 10 - $receipt->items->count());
        $deptName = $receipt->unit?->department?->name ?? $receipt->unit?->group?->name;
    @endphp

    <main class="wh-c30-sheet {{ $autoPrint ? 'js-auto-print' : '' }}">
        <header class="wh-c30-header">
            <div class="wh-c30-header__left">
                <div class="wh-c30-header__academy">HỌC VIỆN CHÍNH TRỊ</div>
                <div class="wh-c30-header__dept">
                    {{ $deptName ?: 'PHÒNG (BAN)....' }}
                </div>
            </div>

            <div class="wh-c30-header__center">
                <h1 class="wh-c30-header__title">PHIẾU NHẬP KHO</h1>
                <div class="wh-c30-header__date">
                    Ngày {{ $receiptDate?->format('d') ?? '......' }}
                    tháng {{ $receiptDate?->format('m') ?? '......' }}
                    năm {{ $receiptDate?->format('Y') ?? '......' }}
                </div>
            </div>

            <div class="wh-c30-header__right">
                <div class="wh-c30-header__formcode">Mẫu số: C30-HD</div>
                <div class="wh-c30-header__acc">
                    <span>Số:</span>
                    <span class="wh-c30-dots">{{ $receipt->code }}</span>
                </div>
                <div class="wh-c30-header__acc">
                    <span>Nợ:</span>
                    <span class="wh-c30-dots"></span>
                </div>
                <div class="wh-c30-header__acc">
                    <span>Có:</span>
                    <span class="wh-c30-dots"></span>
                </div>
            </div>
        </header>

        <section class="wh-c30-meta">
            <div class="wh-c30-meta__row">
                <span>Họ tên người giao hàng:</span>
                <span class="wh-c30-fill wh-c30-fill--md">{{ $receipt->deliverer_name }}</span>
                <span>Địa chỉ:</span>
                <span class="wh-c30-fill wh-c30-fill--grow">{{ $receipt->deliverer_address }}</span>
            </div>

            <div class="wh-c30-meta__row">
                <span>Theo:</span>
                <span class="wh-c30-fill">{{ $receipt->source_doc_type?->label() }}</span>
                <span>Số:</span>
                <span class="wh-c30-fill">{{ $receipt->source_doc_no ?: ($receipt->sourceIssue?->code ?? '') }}</span>
                <span>ngày</span>
                <span class="wh-c30-fill wh-c30-fill--xs">{{ $docDate?->format('d') }}</span>
                <span>tháng</span>
                <span class="wh-c30-fill wh-c30-fill--xs">{{ $docDate?->format('m') }}</span>
                <span>năm</span>
                <span class="wh-c30-fill wh-c30-fill--sm">{{ $docDate?->format('Y') }}</span>
                <span>của</span>
                <span class="wh-c30-fill wh-c30-fill--grow">{{ $receipt->sourceIssue?->unit?->name }}</span>
            </div>

            <div class="wh-c30-meta__row">
                <span>Nhập tại kho:</span>
                <span class="wh-c30-fill wh-c30-fill--md">{{ $receipt->unit?->name }}</span>
                <span>địa điểm</span>
                <span class="wh-c30-fill wh-c30-fill--grow">Học viện Chính trị{{ $deptName ? ' — ' . $deptName : '' }}</span>
            </div>

            <div class="wh-c30-meta__row">
                <span>Lý do nhập:</span>
                <span class="wh-c30-fill wh-c30-fill--grow">
                    {{ $receipt->reason?->label() }}{{ $receipt->note ? ' — ' . $receipt->note : '' }}
                </span>
            </div>
        </section>

        <div class="wh-c30-table-wrap">
            <table class="wh-c30-table">
                <thead>
                    <tr>
                        <th rowspan="2" class="wh-c30-col-stt">STT</th>
                        <th rowspan="2">Tên, nhãn hiệu, quy cách, phẩm chất vật tư hàng hóa, dụng cụ</th>
                        <th rowspan="2" class="wh-c30-col-code">Mã số</th>
                        <th rowspan="2" class="wh-c30-col-uom">Đơn vị tính</th>
                        <th colspan="2">Số lượng</th>
                        <th rowspan="2" class="wh-c30-col-price">Đơn giá</th>
                        <th rowspan="2" class="wh-c30-col-total">Thành tiền</th>
                    </tr>
                    <tr>
                        <th class="wh-c30-col-qty">Theo<br>chứng từ</th>
                        <th class="wh-c30-col-qty">Thực nhập</th>
                    </tr>
                    <tr class="wh-c30-table__letters">
                        <th>A</th>
                        <th>B</th>
                        <th>C</th>
                        <th>D</th>
                        <th>1</th>
                        <th>2</th>
                        <th>3</th>
                        <th>4</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($receipt->items as $index => $line)
                        <tr>
                            <td class="wh-c30-center">{{ $index + 1 }}</td>
                            <td>
                                {{ $line->item?->name }}
                                @if ((float) $line->vat_rate > 0)
                                    <small>(VAT {{ format_qty($line->vat_rate) }}%: {{ format_money($line->vat_amount, 'VND', 'vi', false) }})</small>
                                @endif
                            </td>
                            <td class="wh-c30-center">{{ $line->item?->code }}</td>
                            <td class="wh-c30-center">{{ $line->item?->unit_of_measure }}</td>
                            <td class="wh-c30-right">{{ format_qty($line->effective_qty) }}</td>
                            <td class="wh-c30-right">{{ format_qty($line->effective_qty) }}</td>
                            <td class="wh-c30-right">{{ format_money($line->effective_unit_price, 'VND', 'vi', false) }}</td>
                            <td class="wh-c30-right">{{ format_money($line->total_amount, 'VND', 'vi', false) }}</td>
                        </tr>
                    @endforeach

                    @for ($row = 0; $row < $blankRowsCount; $row++)
                        <tr>
                            <td>&nbsp;</td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                        </tr>
                    @endfor
                </tbody>
                <tfoot>
                    <tr>
                        <td></td>
                        <td class="wh-c30-center">Cộng</td>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td class="wh-c30-right">{{ format_money($receipt->total_amount, 'VND', 'vi', false) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="wh-c30-words">
            <strong>Tổng số tiền (viết bằng chữ):</strong>
            <span class="wh-c30-fill wh-c30-fill--grow">
                <em>{{ money_in_words_vi($receipt->total_amount) }}</em>
            </span>
        </div>

        <div class="wh-c30-signs-date">
            Ngày {{ $receiptDate?->format('d') ?? '.....' }}
            tháng {{ $receiptDate?->format('m') ?? '.....' }}
            năm {{ $receiptDate?->format('Y') ?? '.....' }}
        </div>

        <section class="wh-c30-signs">
            <div class="wh-c30-signs__col">
                <div class="wh-c30-signs__role">NGƯỜI LẬP</div>
                <div class="wh-c30-signs__hint">(Ký, họ tên)</div>
                @if ($receipt->creator?->name)
                    <div class="wh-c30-signs__name">{{ $receipt->creator->name }}</div>
                @endif
            </div>
            <div class="wh-c30-signs__col">
                <div class="wh-c30-signs__role">NGƯỜI GIAO<br>HÀNG</div>
                <div class="wh-c30-signs__hint">(Ký, họ tên)</div>
                @if ($receipt->deliverer_name)
                    <div class="wh-c30-signs__name">{{ $receipt->deliverer_name }}</div>
                @endif
            </div>
            <div class="wh-c30-signs__col">
                <div class="wh-c30-signs__role">THỦ KHO</div>
                <div class="wh-c30-signs__hint">(Ký, họ tên)</div>
                @if ($receipt->unit?->storekeeper_name)
                    <div class="wh-c30-signs__name">{{ $receipt->unit->storekeeper_name }}</div>
                @endif
            </div>
            <div class="wh-c30-signs__col">
                <div class="wh-c30-signs__role">PHỤ TRÁCH<br>BỘ PHẬN</div>
                <div class="wh-c30-signs__hint">(Ký, họ tên)</div>
                @if ($receipt->unit?->manager_name)
                    <div class="wh-c30-signs__name">{{ $receipt->unit->manager_name }}</div>
                @endif
            </div>
            <div class="wh-c30-signs__col">
                <div class="wh-c30-signs__role">TRƯỞNG PHÒNG (BAN)</div>
                <div class="wh-c30-signs__hint">(Ký, họ tên)</div>
                @if ($receipt->unit?->department_head_name)
                    <div class="wh-c30-signs__name">{{ $receipt->unit->department_head_name }}</div>
                @endif
            </div>
        </section>
    </main>

    <script src="{{ asset('assets/lib/jquery/jquery.min.js') }}"></script>
    <script src="{{ asset('assets/js/warehouse.js') }}?v={{ $appVersion }}"></script>
</body>
</html>
