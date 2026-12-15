<?php

use App\Enums\CostingMethod;
use App\Enums\IssueReason;
use App\Enums\ReceiptReason;
use App\Enums\ReceiptSourceType;
use App\Enums\UnitType;
use App\Models\Item;
use App\Models\ItemCategory;
use App\Models\Role;
use App\Models\Unit;
use App\Models\User;
use App\Services\InventoryReportService;
use App\Services\StockIssueService;
use App\Services\StockReceiptService;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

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
        ->get(route('reports.index', ['from_date' => '2026-10-01', 'to_date' => '2026-10-31']))
        ->assertOk()
        ->assertSee('Paper A4');

    $this->actingAs($admin)
        ->get(route('reports.export', ['from_date' => '2026-10-01', 'to_date' => '2026-10-31']))
        ->assertOk();
});
