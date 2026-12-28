<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>{{ __('Goods Issue') }} {{ $issue->code }} | {{ __('Form C31-HD') }}</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/icon?family=Material+Icons+Outlined">
    <link rel="stylesheet" href="{{ asset('assets/css/c30-print.css') }}?v={{ $appVersion }}">
</head>
<body class="wh-c30-body">
    <div class="wh-c30-toolbar wh-no-print">
        <div class="wh-c30-toolbar__title">
            {{ __('Goods Issue') }} {{ $issue->code }} — {{ __('Form C31-HD') }}
        </div>
        <div class="wh-c30-toolbar__actions">
            <button type="button" class="wh-c30-btn js-print-page">
                <i class="material-icons-outlined" aria-hidden="true">print</i>
                <span>{{ __('Print Voucher') }}</span>
            </button>
            <a href="{{ route('issues.show', $issue) }}" class="wh-c30-btn wh-c30-btn--secondary">{{ __('Details') }}</a>
            <a href="{{ route('issues.index') }}" class="wh-c30-btn wh-c30-btn--secondary">{{ __('Back to List') }}</a>
        </div>
    </div>

    @php
        $issueDate = $issue->issue_date;
        $blankRowsCount = max(0, 10 - $issue->allocations->count());
        $deptName = $issue->unit?->department?->name ?? $issue->unit?->group?->name;
        $totalAmount = (float) $issue->total_cogs_amount + (float) $issue->cogs_adjustment_amount;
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
                <h1 class="wh-c30-header__title">PHIẾU XUẤT KHO</h1>
                <div class="wh-c30-header__date">
                    Ngày {{ $issueDate?->format('d') ?? '......' }}
                    tháng {{ $issueDate?->format('m') ?? '......' }}
                    năm {{ $issueDate?->format('Y') ?? '......' }}
                </div>
            </div>

            <div class="wh-c30-header__right">
                <div class="wh-c30-header__formcode">Mẫu số: C31-HD</div>
                <div class="wh-c30-header__acc">
                    <span>Số:</span>
                    <span class="wh-c30-dots">{{ $issue->code }}</span>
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
                <span>Họ tên người nhận hàng:</span>
                <span class="wh-c30-fill wh-c30-fill--md">{{ $issue->receiver_name }}</span>
                <span>Địa chỉ:</span>
                <span class="wh-c30-fill wh-c30-fill--grow">{{ $issue->receiver_address ?: ($issue->destinationUnit?->name ?? '') }}</span>
            </div>

            <div class="wh-c30-meta__row">
                <span>Lý do xuất kho:</span>
                <span class="wh-c30-fill wh-c30-fill--grow">
                    {{ $issue->reason?->label() }}{{ $issue->source_doc_no ? ' (' . $issue->source_doc_no . ')' : '' }}{{ $issue->note ? ' — ' . $issue->note : '' }}
                </span>
            </div>

            <div class="wh-c30-meta__row">
                <span>Xuất tại kho:</span>
                <span class="wh-c30-fill wh-c30-fill--md">{{ $issue->unit?->name }}</span>
                <span>địa điểm</span>
                <span class="wh-c30-fill wh-c30-fill--grow">Học viện Chính trị{{ $deptName ? ' — ' . $deptName : '' }}</span>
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
                        <th class="wh-c30-col-qty">Yêu cầu</th>
                        <th class="wh-c30-col-qty">Thực xuất</th>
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
                    @foreach ($issue->allocations as $index => $alloc)
                        @php
                            $lineAmount = (float) $alloc->amount + (float) $alloc->cogs_adjustment_amount;
                            $lineUnitPrice = (float) $alloc->qty > 0
                                ? ($lineAmount / (float) $alloc->qty)
                                : (float) $alloc->unit_price;
                        @endphp
                        <tr>
                            <td class="wh-c30-center">{{ $index + 1 }}</td>
                            <td>{{ $alloc->item?->name }}</td>
                            <td class="wh-c30-center">{{ $alloc->item?->code }}</td>
                            <td class="wh-c30-center">{{ $alloc->item?->unit_of_measure }}</td>
                            <td class="wh-c30-right">{{ format_qty($alloc->qty) }}</td>
                            <td class="wh-c30-right">{{ format_qty($alloc->qty) }}</td>
                            <td class="wh-c30-right">{{ format_money($lineUnitPrice, 'VND', 'vi', false) }}</td>
                            <td class="wh-c30-right">{{ format_money($lineAmount, 'VND', 'vi', false) }}</td>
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
                        <td class="wh-c30-right">{{ format_money($totalAmount, 'VND', 'vi', false) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="wh-c30-words">
            <strong>Tổng số tiền (viết bằng chữ):</strong>
            <span class="wh-c30-fill wh-c30-fill--grow">
                <em>{{ money_in_words_vi($totalAmount) }}</em>
            </span>
        </div>

        <div class="wh-c30-signs-date">
            Ngày {{ $issueDate?->format('d') ?? '.....' }}
            tháng {{ $issueDate?->format('m') ?? '...' }}
            năm {{ $issueDate?->format('Y') ?? '.....' }}
        </div>

        <section class="wh-c30-signs">
            <div class="wh-c30-signs__col">
                <div class="wh-c30-signs__role">NGƯỜI LẬP</div>
                <div class="wh-c30-signs__hint">(Ký, họ tên)</div>
                @if ($issue->creator?->name)
                    <div class="wh-c30-signs__name">{{ $issue->creator->name }}</div>
                @endif
            </div>
            <div class="wh-c30-signs__col">
                <div class="wh-c30-signs__role">PHỤ TRÁCH<br>BỘ PHẬN</div>
                <div class="wh-c30-signs__hint">(Ký, họ tên)</div>
                @if ($issue->unit?->manager_name)
                    <div class="wh-c30-signs__name">{{ $issue->unit->manager_name }}</div>
                @endif
            </div>
            <div class="wh-c30-signs__col">
                <div class="wh-c30-signs__role">NGƯỜI NHẬN<br>HÀNG</div>
                <div class="wh-c30-signs__hint">(Ký, họ tên)</div>
                @if ($issue->receiver_name)
                    <div class="wh-c30-signs__name">{{ $issue->receiver_name }}</div>
                @endif
            </div>
            <div class="wh-c30-signs__col">
                <div class="wh-c30-signs__role">THỦ KHO</div>
                <div class="wh-c30-signs__hint">(Ký, họ tên)</div>
                @if ($issue->unit?->storekeeper_name)
                    <div class="wh-c30-signs__name">{{ $issue->unit->storekeeper_name }}</div>
                @endif
            </div>
            <div class="wh-c30-signs__col">
                <div class="wh-c30-signs__role">TRƯỞNG PHÒNG (BAN)...</div>
                <div class="wh-c30-signs__hint">(Ký, họ tên)</div>
                @if ($issue->unit?->department_head_name)
                    <div class="wh-c30-signs__name">{{ $issue->unit->department_head_name }}</div>
                @endif
            </div>
        </section>
    </main>

    <script src="{{ asset('assets/lib/jquery/jquery.min.js') }}"></script>
    <script src="{{ asset('assets/js/warehouse.js') }}?v={{ $appVersion }}"></script>
</body>
</html>
