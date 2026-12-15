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
use App\Models\UnitItemStock;
use App\Models\User;
use App\Services\StockIssueService;
use App\Services\StockReceiptService;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

test('fifo issue across two lots produces two separate allocation rows with distinct prices', function () {
    $this->seed([PermissionSeeder::class, RoleSeeder::class]);
    $adminRole = Role::where('name', 'system_admin')->firstOrFail();
    $admin = User::factory()->create(['role_id' => $adminRole->id, 'is_active' => true]);

    $unit = Unit::create(['code' => 'DV05', 'name' => 'Central', 'type' => UnitType::Warehouse, 'costing_method' => CostingMethod::Fifo]);
    $cat = ItemCategory::create(['name' => 'Office', 'slug' => 'office']);
    $item = Item::create(['code' => 'HH001', 'name' => 'Item X', 'item_category_id' => $cat->id, 'unit_of_measure' => 'Piece', 'min_stock' => 2]);

    $receiptService = app(StockReceiptService::class);
    $issueService = app(StockIssueService::class);

    // Old batch: 2 units @ 60,000
    $rOld = $receiptService->create([
        'unit_id' => $unit->id,
        'receipt_date' => '2026-10-01',
        'reason' => ReceiptReason::SelfPurchase->value,
        'source_doc_type' => ReceiptSourceType::Invoice->value,
        'items' => [['item_id' => $item->id, 'qty' => 2, 'unit_price' => 60000, 'vat_rate' => 0]],
    ], [], $admin);

    // New batch: 10 units @ 75,000
    $rNew = $receiptService->create([
        'unit_id' => $unit->id,
        'receipt_date' => '2026-10-10',
        'reason' => ReceiptReason::SelfPurchase->value,
        'source_doc_type' => ReceiptSourceType::Invoice->value,
        'items' => [['item_id' => $item->id, 'qty' => 10, 'unit_price' => 75000, 'vat_rate' => 0]],
    ], [], $admin);

    // Issue 10 units -> 2 from rOld @ 60,000 + 8 from rNew @ 75,000
    $issue = $issueService->create([
        'unit_id' => $unit->id,
        'issue_date' => '2026-10-15',
        'reason' => IssueReason::InternalUse->value,
        'items' => [['item_id' => $item->id, 'qty' => 10]],
    ], $admin);

    expect($issue->allocations)->toHaveCount(2)
        ->and((float) $issue->allocations[0]->qty)->toBe(2.0)
        ->and((float) $issue->allocations[0]->unit_price)->toBe(60000.0)
        ->and((float) $issue->allocations[1]->qty)->toBe(8.0)
        ->and((float) $issue->allocations[1]->unit_price)->toBe(75000.0)
        ->and((float) $issue->total_cogs_amount)->toBe(720000.0);

    $stock = UnitItemStock::where('unit_id', $unit->id)->where('item_id', $item->id)->firstOrFail();
    expect((float) $stock->on_hand_qty)->toBe(2.0)
        ->and((float) $stock->total_value)->toBe(150000.0);

    // Money and unit price helpers format consistently with comma separators
    expect(format_money(1234567))->toBe('1,234,567 ₫')
        ->and(format_unit_price(60000))->toBe('60,000 ₫');

    // UI displays both FIFO lot lines
    $this->actingAs($admin)
        ->get(route('issues.index'))
        ->assertOk()
        ->assertSee($rOld->code)
        ->assertSee($rNew->code)
        ->assertSee('60,000 ₫')
        ->assertSee('75,000 ₫')
        ->assertDontSee('60.000')
        ->assertDontSee('75.000');
});

test('issue exceeding stock is blocked and never produces negative inventory', function () {
    $this->seed([PermissionSeeder::class, RoleSeeder::class]);
    $adminRole = Role::where('name', 'system_admin')->firstOrFail();
    $admin = User::factory()->create(['role_id' => $adminRole->id, 'is_active' => true]);

    $unit = Unit::create(['code' => 'DV05', 'name' => 'Central', 'type' => UnitType::Warehouse, 'costing_method' => CostingMethod::Fifo]);
    $cat = ItemCategory::create(['name' => 'Office', 'slug' => 'office']);
    $item = Item::create(['code' => 'HH001', 'name' => 'Item X', 'item_category_id' => $cat->id, 'unit_of_measure' => 'Piece', 'min_stock' => 2]);

    $receiptService = app(StockReceiptService::class);
    $issueService = app(StockIssueService::class);

    $receiptService->create([
        'unit_id' => $unit->id,
        'receipt_date' => '2026-10-01',
        'reason' => ReceiptReason::SelfPurchase->value,
        'source_doc_type' => ReceiptSourceType::Invoice->value,
        'items' => [['item_id' => $item->id, 'qty' => 5, 'unit_price' => 10000, 'vat_rate' => 0]],
    ], [], $admin);

    expect(fn () => $issueService->create([
        'unit_id' => $unit->id,
        'issue_date' => '2026-10-02',
        'reason' => IssueReason::InternalUse->value,
        'items' => [['item_id' => $item->id, 'qty' => 6]],
    ], $admin))->toThrow(ValidationException::class);

    $stock = UnitItemStock::where('unit_id', $unit->id)->where('item_id', $item->id)->firstOrFail();
    expect((float) $stock->on_hand_qty)->toBe(5.0);
});
