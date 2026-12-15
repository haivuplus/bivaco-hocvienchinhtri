<?php

use App\Enums\AdjustmentStatus;
use App\Enums\CostingMethod;
use App\Enums\DiscrepancyResolutionType;
use App\Enums\DiscrepancyStatus;
use App\Enums\IssueReason;
use App\Enums\IssueStatus;
use App\Enums\ReceiptReason;
use App\Enums\ReceiptSourceType;
use App\Enums\UnitType;
use App\Models\InventoryDiscrepancy;
use App\Models\Item;
use App\Models\ItemCategory;
use App\Models\Role;
use App\Models\StockIssue;
use App\Models\Unit;
use App\Models\UnitItemStock;
use App\Models\User;
use App\Services\DiscrepancyService;
use App\Services\ReceiptAdjustmentService;
use App\Services\StockIssueService;
use App\Services\StockReceiptService;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

test('price adjustment across 120 issue vouchers reconciles cogs and inventory without cancelling issues', function () {
    $this->seed([PermissionSeeder::class, RoleSeeder::class]);
    $keeperRole = Role::where('name', 'warehouse_keeper')->firstOrFail();
    $accountantRole = Role::where('name', 'accountant')->firstOrFail();

    $creator = User::factory()->create(['role_id' => $keeperRole->id, 'is_active' => true]);
    $approver = User::factory()->create(['role_id' => $accountantRole->id, 'is_active' => true]);

    $unit = Unit::create(['code' => 'DV05', 'name' => 'Central', 'type' => UnitType::Warehouse, 'costing_method' => CostingMethod::Fifo]);
    $cat = ItemCategory::create(['name' => 'Building', 'slug' => 'building']);
    $item = Item::create(['code' => 'HH005', 'name' => 'Cement', 'item_category_id' => $cat->id, 'unit_of_measure' => 'Bag', 'min_stock' => 10]);

    $receiptService = app(StockReceiptService::class);
    $issueService = app(StockIssueService::class);
    $adjustmentService = app(ReceiptAdjustmentService::class);

    // Receipt: 500 units @ 50,000 (total 25,000,000)
    $receipt = $receiptService->create([
        'unit_id' => $unit->id,
        'receipt_date' => '2026-10-01',
        'reason' => ReceiptReason::SelfPurchase->value,
        'source_doc_type' => ReceiptSourceType::Invoice->value,
        'items' => [['item_id' => $item->id, 'qty' => 500, 'unit_price' => 50000, 'vat_rate' => 0]],
    ], [], $creator);

    // Issue 120 separate vouchers x 2 units = 240 issued, 260 remaining
    for ($i = 0; $i < 120; $i++) {
        $issueService->create([
            'unit_id' => $unit->id,
            'issue_date' => '2026-10-05',
            'reason' => IssueReason::InternalUse->value,
            'items' => [['item_id' => $item->id, 'qty' => 2]],
        ], $creator);
    }

    $receiptItem = $receipt->items()->firstOrFail();

    // Creator adjusts unit price from 50,000 to 55,000 (+5,000/unit => +2,500,000 total)
    $adjustment = $adjustmentService->createRequest($receipt, [
        'reason' => 'Supplier revised invoice unit price to 55,000',
        'items' => [[
            'stock_receipt_item_id' => $receiptItem->id,
            'new_qty' => 500,
            'new_unit_price' => 55000,
        ]],
    ], $creator);

    expect($adjustment->affected_issue_count)->toBe(120)
        ->and((float) $adjustment->total_cogs_delta)->toBe(1200000.0)       // 240 * 5,000
        ->and((float) $adjustment->total_inventory_value_delta)->toBe(1300000.0); // 260 * 5,000

    // Self-approval is strictly blocked
    expect(fn () => $adjustmentService->approve($adjustment, 'Self try', $creator))
        ->toThrow(ValidationException::class);

    // Different authorized approver approves
    $approved = $adjustmentService->approve($adjustment, 'Verified invoice', $approver);

    expect($approved->status)->toBe(AdjustmentStatus::Approved)
        ->and($approved->approved_by)->toBe($approver->id);

    // All 120 historical issues remain Active with frozen original total_cogs_amount = 100,000 and cogs_adjustment_amount = 10,000
    expect(StockIssue::where('status', IssueStatus::Active->value)->count())->toBe(120);
    $sampleIssue = StockIssue::firstOrFail();
    expect((float) $sampleIssue->total_cogs_amount)->toBe(100000.0)
        ->and((float) $sampleIssue->cogs_adjustment_amount)->toBe(10000.0);

    // Remaining stock valuation reflects 260 * 55,000 = 14,300,000
    $stock = UnitItemStock::where('unit_id', $unit->id)->where('item_id', $item->id)->firstOrFail();
    expect((float) $stock->on_hand_qty)->toBe(260.0)
        ->and((float) $stock->total_value)->toBe(14300000.0);
});

test('over-received quantity reduction exceeding lot remaining routes excess to discrepancy workflow without negative stock', function () {
    $this->seed([PermissionSeeder::class, RoleSeeder::class]);
    $keeperRole = Role::where('name', 'warehouse_keeper')->firstOrFail();
    $accountantRole = Role::where('name', 'accountant')->firstOrFail();

    $creator = User::factory()->create(['role_id' => $keeperRole->id, 'is_active' => true]);
    $approver = User::factory()->create(['role_id' => $accountantRole->id, 'is_active' => true]);

    $unit = Unit::create(['code' => 'DV05', 'name' => 'Central', 'type' => UnitType::Warehouse, 'costing_method' => CostingMethod::Fifo]);
    $cat = ItemCategory::create(['name' => 'Office', 'slug' => 'office']);
    $item = Item::create(['code' => 'HH001', 'name' => 'Paper', 'item_category_id' => $cat->id, 'unit_of_measure' => 'Ream', 'min_stock' => 5]);

    $receiptService = app(StockReceiptService::class);
    $issueService = app(StockIssueService::class);
    $adjustmentService = app(ReceiptAdjustmentService::class);
    $discrepancyService = app(DiscrepancyService::class);

    // 100 received, 80 issued => 20 remaining
    $receipt = $receiptService->create([
        'unit_id' => $unit->id,
        'receipt_date' => '2026-10-01',
        'reason' => ReceiptReason::SelfPurchase->value,
        'source_doc_type' => ReceiptSourceType::Invoice->value,
        'items' => [['item_id' => $item->id, 'qty' => 100, 'unit_price' => 60000, 'vat_rate' => 0]],
    ], [], $creator);

    $issueService->create([
        'unit_id' => $unit->id,
        'issue_date' => '2026-10-05',
        'reason' => IssueReason::InternalUse->value,
        'items' => [['item_id' => $item->id, 'qty' => 80]],
    ], $creator);

    $receiptItem = $receipt->items()->firstOrFail();

    // Actual received was 65 (need to reduce 35, but only 20 remain => 15 shortage discrepancy)
    $adjustment = $adjustmentService->createRequest($receipt, [
        'reason' => 'Supplier actually delivered 65 instead of 100',
        'items' => [[
            'stock_receipt_item_id' => $receiptItem->id,
            'new_qty' => 65,
            'new_unit_price' => 60000,
        ]],
    ], $creator);

    $approved = $adjustmentService->approve($adjustment, 'Approved to discrepancy flow', $approver);

    $receiptItem->refresh();
    $stock = UnitItemStock::where('unit_id', $unit->id)->where('item_id', $item->id)->firstOrFail();

    // Stock NEVER goes negative!
    expect((float) $receiptItem->remaining_qty)->toBe(0.0)
        ->and((float) $receiptItem->effective_qty)->toBe(80.0)
        ->and((float) $stock->on_hand_qty)->toBe(0.0)
        ->and($approved->has_discrepancy)->toBeTrue();

    $discrepancy = InventoryDiscrepancy::where('receipt_adjustment_id', $approved->id)->firstOrFail();
    expect((float) $discrepancy->shortage_qty)->toBe(15.0)
        ->and((float) $discrepancy->shortage_value)->toBe(900000.0)
        ->and($discrepancy->status)->toBe(DiscrepancyStatus::Pending);

    $resolved = $discrepancyService->resolve($discrepancy, [
        'resolution_type' => DiscrepancyResolutionType::ReturnRecovery->value,
        'related_voucher_code' => 'BB-001',
        'resolution_note' => 'Recovered 15 excess reams from recipient department',
    ], $approver);

    expect($resolved->status)->toBe(DiscrepancyStatus::Resolved);
});

test('weighted average unit price adjustment recalculates downstream cogs and stock valuation accurately', function () {
    $this->seed([PermissionSeeder::class, RoleSeeder::class]);
    $keeperRole = Role::where('name', 'warehouse_keeper')->firstOrFail();
    $accountantRole = Role::where('name', 'accountant')->firstOrFail();

    $creator = User::factory()->create(['role_id' => $keeperRole->id, 'is_active' => true]);
    $approver = User::factory()->create(['role_id' => $accountantRole->id, 'is_active' => true]);

    $unit = Unit::create(['code' => 'DV09', 'name' => 'Workshop', 'type' => UnitType::Workshop, 'costing_method' => CostingMethod::WeightedAverage]);
    $cat = ItemCategory::create(['name' => 'Building', 'slug' => 'building']);
    $item = Item::create(['code' => 'HH005', 'name' => 'Cement', 'item_category_id' => $cat->id, 'unit_of_measure' => 'Bag', 'min_stock' => 10]);

    $receiptService = app(StockReceiptService::class);
    $issueService = app(StockIssueService::class);
    $adjustmentService = app(ReceiptAdjustmentService::class);

    // 100 @ 90,000 + 50 @ 96,000 => pool 150, value 13,800,000 => avg 92,000
    $r1 = $receiptService->create([
        'unit_id' => $unit->id,
        'receipt_date' => '2026-10-01',
        'reason' => ReceiptReason::SelfPurchase->value,
        'source_doc_type' => ReceiptSourceType::Invoice->value,
        'items' => [['item_id' => $item->id, 'qty' => 100, 'unit_price' => 90000, 'vat_rate' => 0]],
    ], [], $creator);

    $receiptService->create([
        'unit_id' => $unit->id,
        'receipt_date' => '2026-10-05',
        'reason' => ReceiptReason::SelfPurchase->value,
        'source_doc_type' => ReceiptSourceType::Invoice->value,
        'items' => [['item_id' => $item->id, 'qty' => 50, 'unit_price' => 96000, 'vat_rate' => 0]],
    ], [], $creator);

    // Issue 60 @ avg 92,000 = 5,520,000 (90 remaining @ 92,000 = 8,280,000)
    $issue = $issueService->create([
        'unit_id' => $unit->id,
        'issue_date' => '2026-10-10',
        'reason' => IssueReason::InternalUse->value,
        'items' => [['item_id' => $item->id, 'qty' => 60]],
    ], $creator);

    // Adjust r1 price 90,000 -> 93,000 (+300,000 total receipt value)
    // New pool = 14,100,000 / 150 = 94,000 => issue COGS becomes 60 * 94,000 = 5,640,000 (+120,000 delta)
    // Remaining stock value becomes 90 * 94,000 = 8,460,000 (+180,000 delta)
    $r1Item = $r1->items()->firstOrFail();
    $adjustment = $adjustmentService->createRequest($r1, [
        'reason' => 'Adjust weighted average receipt unit price',
        'items' => [[
            'stock_receipt_item_id' => $r1Item->id,
            'new_qty' => 100,
            'new_unit_price' => 93000,
        ]],
    ], $creator);

    $adjustmentService->approve($adjustment, 'Confirmed', $approver);

    $issue->refresh();
    $stock = UnitItemStock::where('unit_id', $unit->id)->where('item_id', $item->id)->firstOrFail();

    expect((float) $issue->total_cogs_amount)->toBe(5520000.0)
        ->and((float) $issue->cogs_adjustment_amount)->toBe(120000.0)
        ->and((float) $stock->total_value)->toBe(8460000.0)
        ->and((float) $stock->avg_unit_cost)->toBe(94000.0);
});
