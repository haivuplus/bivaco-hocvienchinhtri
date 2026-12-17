<?php

use App\Enums\CostingMethod;
use App\Enums\IssueReason;
use App\Enums\ReceiptReason;
use App\Enums\ReceiptSourceType;
use App\Enums\UnitType;
use App\Models\Department;
use App\Models\Item;
use App\Models\ItemCategory;
use App\Models\Role;
use App\Models\Unit;
use App\Models\UnitGroup;
use App\Models\User;
use App\Services\DashboardService;
use App\Services\InventoryReportService;
use App\Services\StockIssueService;
use App\Services\StockReceiptService;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;

uses(RefreshDatabase::class);

test('in-out-stock report reconciles opening, receipts, issues, and closing balances across dates', function () {
    $this->seed([PermissionSeeder::class, RoleSeeder::class]);
    $adminRole = Role::where('name', 'system_admin')->firstOrFail();
    $admin = User::factory()->create(['role_id' => $adminRole->id, 'is_active' => true]);

    $unit = Unit::create(['code' => 'DV05', 'name' => 'Central', 'type' => UnitType::Warehouse, 'costing_method' => CostingMethod::Fifo]);
    $cat = ItemCategory::create(['name' => 'Office', 'slug' => 'office']);
    $item = Item::create(['code' => 'HH001', 'name' => 'Paper A4', 'item_category_id' => $cat->id, 'unit_of_measure' => 'Ream', 'min_stock' => 10]);

    $receiptService = app(StockReceiptService::class);
    $issueService = app(StockIssueService::class);
    $reportService = app(InventoryReportService::class);

    // Before period (opening = 20)
    $receiptService->create([
        'unit_id' => $unit->id,
        'receipt_date' => '2026-09-15',
        'reason' => ReceiptReason::SelfPurchase->value,
        'source_doc_type' => ReceiptSourceType::Invoice->value,
        'items' => [['item_id' => $item->id, 'qty' => 20, 'unit_price' => 50000, 'vat_rate' => 0]],
    ], [], $admin);

    // In period (in = 30, out = 12 => closing = 38)
    $receiptService->create([
        'unit_id' => $unit->id,
        'receipt_date' => '2026-10-05',
        'reason' => ReceiptReason::SelfPurchase->value,
        'source_doc_type' => ReceiptSourceType::Invoice->value,
        'items' => [['item_id' => $item->id, 'qty' => 30, 'unit_price' => 60000, 'vat_rate' => 0]],
    ], [], $admin);

    $issueService->create([
        'unit_id' => $unit->id,
        'issue_date' => '2026-10-12',
        'reason' => IssueReason::InternalUse->value,
        'items' => [['item_id' => $item->id, 'qty' => 12]],
    ], $admin);

    $report = $reportService->buildReports([
        'from_date' => '2026-10-01',
        'to_date' => '2026-10-31',
    ], $admin);

    $row = $report['in_out_rows']->first();
    expect($row)->not->toBeNull()
        ->and((float) $row->opening_qty)->toBe(20.0)
        ->and((float) $row->in_qty)->toBe(30.0)
        ->and((float) $row->out_qty)->toBe(12.0)
        ->and((float) $row->closing_qty)->toBe(38.0);

    $this->actingAs($admin)
        ->get(route('reports.index', ['tab' => 'so_kho', 'from_date' => '2026-10-01', 'to_date' => '2026-10-31']))
        ->assertOk()
        ->assertSee('Paper A4');

    $this->actingAs($admin)
        ->get(route('reports.export', ['from_date' => '2026-10-01', 'to_date' => '2026-10-31']))
        ->assertOk();
});

test('all four statutory report tabs render accurately, reconcile values, export excel, and enforce unit scope', function () {
    $this->seed([PermissionSeeder::class, RoleSeeder::class]);
    $adminRole = Role::where('name', 'system_admin')->firstOrFail();
    $keeperRole = Role::where('name', 'warehouse_keeper')->firstOrFail();

    $admin = User::factory()->create(['role_id' => $adminRole->id, 'is_active' => true]);

    $deptA = Department::create(['code' => 'PB01', 'name' => 'Văn phòng', 'slug' => 'van-phong', 'is_active' => true]);
    $deptB = Department::create(['code' => 'PB02', 'name' => 'Phòng Đào tạo', 'slug' => 'phong-dao-tao', 'is_active' => true]);
    $groupA = UnitGroup::create(['name' => 'Tham mưu', 'slug' => 'tham-muu']);
    $groupB = UnitGroup::create(['name' => 'Khác', 'slug' => 'khac']);

    $unitA = Unit::create([
        'code' => 'DV01',
        'name' => 'Kho TM - Thông tin',
        'type' => UnitType::Warehouse,
        'unit_group_id' => $groupA->id,
        'department_id' => $deptA->id,
        'costing_method' => CostingMethod::Fifo,
    ]);
    $unitB = Unit::create([
        'code' => 'DV02',
        'name' => 'Kho Vật chất - Đào tạo',
        'type' => UnitType::Warehouse,
        'unit_group_id' => $groupB->id,
        'department_id' => $deptB->id,
        'costing_method' => CostingMethod::Fifo,
    ]);

    $keeperA = User::factory()->create(['role_id' => $keeperRole->id, 'unit_id' => $unitA->id, 'is_active' => true]);

    $cat = ItemCategory::create(['name' => 'Văn phòng phẩm', 'slug' => 'vpp']);
    $paper = Item::create(['code' => 'HH001', 'name' => 'Giấy A4 Double A', 'item_category_id' => $cat->id, 'unit_of_measure' => 'Ram', 'min_stock' => 5]);

    $receiptService = app(StockReceiptService::class);
    $issueService = app(StockIssueService::class);
    $reportService = app(InventoryReportService::class);

    // Opening in Q3 2026: 10 * 50,000 = 500,000
    $receiptService->create([
        'unit_id' => $unitA->id,
        'receipt_date' => '2026-09-20',
        'reason' => ReceiptReason::SuperiorAllocation->value,
        'source_doc_type' => ReceiptSourceType::Invoice->value,
        'items' => [['item_id' => $paper->id, 'qty' => 10, 'unit_price' => 50000, 'vat_rate' => 0]],
    ], [], $admin);

    // Receipt in Q4 2026 (self purchase): 20 * 60,000 = 1,200,000
    $receiptService->create([
        'unit_id' => $unitA->id,
        'receipt_date' => '2026-10-10',
        'reason' => ReceiptReason::SelfPurchase->value,
        'source_doc_type' => ReceiptSourceType::Invoice->value,
        'items' => [['item_id' => $paper->id, 'qty' => 20, 'unit_price' => 60000, 'vat_rate' => 0]],
    ], [], $admin);

    // Issue in Q4 2026 (internal use): 5 * 50,000 (FIFO) = 250,000 => closing 25 items, 1,450,000 VND
    $issueService->create([
        'unit_id' => $unitA->id,
        'issue_date' => '2026-11-05',
        'reason' => IssueReason::InternalUse->value,
        'items' => [['item_id' => $paper->id, 'qty' => 5]],
    ], $admin);

    // 1. Service check for Bieu 09
    $bieu09 = $reportService->buildStatutoryReport([
        'tab' => 'bieu09',
        'period_type' => 'quarter',
        'year' => 2026,
        'quarter' => 4,
    ], $admin);

    $rowA = $bieu09['bieu09']['rows']->firstWhere('unit_id', $unitA->id);
    expect($rowA)->not->toBeNull()
        ->and($rowA['opening'])->toBe(500000.0)
        ->and($rowA['in_self_purchase'])->toBe(1200000.0)
        ->and($rowA['in_total'])->toBe(1200000.0)
        ->and($rowA['out_use'])->toBe(250000.0)
        ->and($rowA['out_total'])->toBe(250000.0)
        ->and($rowA['closing'])->toBe(1450000.0);

    // 2. Service check for So kho
    $soKho = $reportService->buildStatutoryReport([
        'tab' => 'so_kho',
        'period_type' => 'quarter',
        'year' => 2026,
        'quarter' => 4,
        'unit_id' => $unitA->id,
    ], $admin);

    $paperRow = $soKho['so_kho']['rows']->firstWhere('item_id', $paper->id);
    expect($paperRow)->not->toBeNull()
        ->and($paperRow['opening_qty'])->toBe(10.0)
        ->and($paperRow['in_qty'])->toBe(20.0)
        ->and($paperRow['out_qty'])->toBe(5.0)
        ->and($paperRow['closing_qty'])->toBe(25.0)
        ->and($paperRow['closing_value'])->toBe(1450000.0);

    // 3. Service check for The kho (S12-DN)
    $theKho = $reportService->buildStatutoryReport([
        'tab' => 'the_kho',
        'period_type' => 'quarter',
        'year' => 2026,
        'quarter' => 4,
        'unit_id' => $unitA->id,
        'item_id' => $paper->id,
    ], $admin);

    expect($theKho['the_kho']['opening_qty'])->toBe(10.0)
        ->and($theKho['the_kho']['total_in'])->toBe(20.0)
        ->and($theKho['the_kho']['total_out'])->toBe(5.0)
        ->and($theKho['the_kho']['closing_qty'])->toBe(25.0)
        ->and($theKho['the_kho']['rows'])->toHaveCount(2);

    // 4. Service check for Tong hop tri gia
    $tongHop = $reportService->buildStatutoryReport([
        'tab' => 'tong_hop',
        'period_type' => 'quarter',
        'year' => 2026,
        'quarter' => 4,
    ], $admin);

    expect($tongHop['tong_hop']['grand_totals']['opening'])->toBe(500000.0)
        ->and($tongHop['tong_hop']['grand_totals']['in_total'])->toBe(1200000.0)
        ->and($tongHop['tong_hop']['grand_totals']['out_total'])->toBe(250000.0)
        ->and($tongHop['tong_hop']['grand_totals']['closing'])->toBe(1450000.0);

    // 5. HTTP & real XLSX Excel export checks for all 4 tabs
    foreach ([
        'bieu09' => 'Bieu 09',
        'so_kho' => 'So kho',
        'the_kho' => 'The kho S12-DN',
        'tong_hop' => 'Tong hop tri gia',
    ] as $tab => $expectedSheetTitle) {
        $params = [
            'tab' => $tab,
            'period_type' => 'quarter',
            'year' => 2026,
            'quarter' => 4,
            'unit_id' => $unitA->id,
            'item_id' => $paper->id,
        ];

        $this->actingAs($admin)->get(route('reports.index', $params))->assertOk();

        $exportRes = $this->actingAs($admin)->get(route('reports.export', $params))->assertOk();
        expect($exportRes->headers->get('content-type'))
            ->toContain('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->and($exportRes->headers->get('content-disposition'))
            ->toContain('.xlsx');

        $binary = $exportRes->streamedContent();
        expect(substr($binary, 0, 2))->toBe('PK');

        $tmpFile = tempnam(sys_get_temp_dir(), 'xlsx_test_').'.xlsx';
        file_put_contents($tmpFile, $binary);
        try {
            $loaded = IOFactory::load($tmpFile);
            expect($loaded->getActiveSheet()->getTitle())->toBe($expectedSheetTitle);
        } finally {
            @unlink($tmpFile);
        }
    }

    // 6. Unit-scoped keeper only sees their own unit even if requesting unitB
    $scopedRes = $reportService->buildStatutoryReport([
        'tab' => 'bieu09',
        'period_type' => 'quarter',
        'year' => 2026,
        'quarter' => 4,
        'unit_id' => $unitB->id,
    ], $keeperA);

    expect($scopedRes['selected_unit']?->id)->toBe($unitA->id)
        ->and($scopedRes['bieu09']['rows'])->toHaveCount(1)
        ->and($scopedRes['bieu09']['rows']->first()['unit_id'])->toBe($unitA->id);
});

test('dashboard overview computes real monthly turnover, unit bars, and issue reason structure without fake data', function () {
    $this->seed([PermissionSeeder::class, RoleSeeder::class]);
    $adminRole = Role::where('name', 'system_admin')->firstOrFail();
    $admin = User::factory()->create(['role_id' => $adminRole->id, 'is_active' => true]);

    $unit = Unit::create(['code' => 'DV01', 'name' => 'Kho TM - Thông tin', 'type' => UnitType::Warehouse, 'costing_method' => CostingMethod::Fifo]);
    $cat = ItemCategory::create(['name' => 'VPP', 'slug' => 'vpp']);
    $paper = Item::create(['code' => 'HH001', 'name' => 'Giấy A4 Double A', 'item_category_id' => $cat->id, 'unit_of_measure' => 'Ram', 'min_stock' => 5]);

    $receiptService = app(StockReceiptService::class);
    $issueService = app(StockIssueService::class);
    $dashboardService = app(DashboardService::class);

    $today = now()->toDateString();
    $lastMonth = now()->subMonthNoOverflow()->startOfMonth()->toDateString();

    $receiptService->create([
        'unit_id' => $unit->id,
        'receipt_date' => $lastMonth,
        'reason' => ReceiptReason::SelfPurchase->value,
        'source_doc_type' => ReceiptSourceType::Invoice->value,
        'items' => [['item_id' => $paper->id, 'qty' => 10, 'unit_price' => 100000, 'vat_rate' => 0]],
    ], [], $admin);

    $receiptService->create([
        'unit_id' => $unit->id,
        'receipt_date' => $today,
        'reason' => ReceiptReason::SuperiorAllocation->value,
        'source_doc_type' => ReceiptSourceType::Invoice->value,
        'items' => [['item_id' => $paper->id, 'qty' => 20, 'unit_price' => 100000, 'vat_rate' => 0]],
    ], [], $admin);

    $issueService->create([
        'unit_id' => $unit->id,
        'issue_date' => $today,
        'reason' => IssueReason::InternalUse->value,
        'items' => [['item_id' => $paper->id, 'qty' => 5]],
    ], $admin);

    $issueService->create([
        'unit_id' => $unit->id,
        'issue_date' => $today,
        'reason' => IssueReason::Sale->value,
        'items' => [['item_id' => $paper->id, 'qty' => 5]],
    ], $admin);

    $overview = $dashboardService->getOverview($admin);

    expect($overview['monthly_chart']['labels'])->toHaveCount(3)
        ->and($overview['monthly_chart']['receipts'][1])->toBe(1000000.0)
        ->and($overview['monthly_chart']['receipts'][2])->toBe(2000000.0)
        ->and($overview['monthly_chart']['issues'][2])->toBe(1000000.0)
        ->and($overview['unit_bars']->first()['total_value'])->toBe(2000000.0)
        ->and($overview['issue_reason_chart']['has_data'])->toBeTrue()
        ->and($overview['issue_reason_chart']['items'][0]['percent'])->toBe(50)
        ->and($overview['issue_reason_chart']['items'][2]['percent'])->toBe(50);

    $this->actingAs($admin)
        ->get(route('dashboard.index'))
        ->assertOk()
        ->assertSee('js-dashboard-monthly-chart')
        ->assertSee('js-dashboard-reason-chart');
});
