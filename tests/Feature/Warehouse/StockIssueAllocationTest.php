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

test('duplicate items are rejected on goods issue creation, preview, and item lookup exclusion', function () {
    $this->seed([PermissionSeeder::class, RoleSeeder::class]);
    $adminRole = Role::where('name', 'system_admin')->firstOrFail();
    $admin = User::factory()->create(['role_id' => $adminRole->id, 'is_active' => true]);

    $unit = Unit::create(['code' => 'DV06', 'name' => 'Branch 6', 'type' => UnitType::Warehouse, 'costing_method' => CostingMethod::Fifo]);
    $cat = ItemCategory::create(['name' => 'Office', 'slug' => 'office']);
    $itemA = Item::create(['code' => 'HH001', 'name' => 'Item A', 'item_category_id' => $cat->id, 'unit_of_measure' => 'Piece', 'min_stock' => 1]);
    $itemB = Item::create(['code' => 'HH002', 'name' => 'Item B', 'item_category_id' => $cat->id, 'unit_of_measure' => 'Piece', 'min_stock' => 1]);

    app(StockReceiptService::class)->create([
        'unit_id' => $unit->id,
        'receipt_date' => '2026-10-01',
        'reason' => ReceiptReason::SelfPurchase->value,
        'source_doc_type' => ReceiptSourceType::Invoice->value,
        'items' => [['item_id' => $itemA->id, 'qty' => 20, 'unit_price' => 10000, 'vat_rate' => 0]],
    ], [], $admin);

    // Lookup excludes already selected items
    $lookupRes = $this->actingAs($admin)
        ->getJson(route('lookups.items', ['active_only' => 1, 'exclude_ids' => [$itemA->id]]))
        ->assertOk()
        ->json('results');

    expect(collect($lookupRes)->pluck('id')->all())->toBe([$itemB->id]);

    // StoreStockIssueRequest rejects duplicate item_id
    $this->actingAs($admin)
        ->post(route('issues.store'), [
            'unit_id' => $unit->id,
            'issue_date' => '2026-10-02',
            'reason' => IssueReason::InternalUse->value,
            'items' => [
                ['item_id' => $itemA->id, 'qty' => 2],
                ['item_id' => $itemA->id, 'qty' => 3],
            ],
        ])
        ->assertSessionHasErrors('items.1.item_id');

    // PreviewAllocationRequest rejects duplicate item_id
    $this->actingAs($admin)
        ->postJson(route('issues.preview-allocation'), [
            'unit_id' => $unit->id,
            'items' => [
                ['item_id' => $itemA->id, 'qty' => 2],
                ['item_id' => $itemA->id, 'qty' => 3],
            ],
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('items.1.item_id');

    // Service rejects duplicate item_id directly
    expect(fn () => app(StockIssueService::class)->create([
        'unit_id' => $unit->id,
        'issue_date' => '2026-10-02',
        'reason' => IssueReason::InternalUse->value,
        'items' => [
            ['item_id' => $itemA->id, 'qty' => 2],
            ['item_id' => $itemA->id, 'qty' => 3],
        ],
    ], $admin))->toThrow(ValidationException::class);
});

test('issue print route renders C31-HD form cleanly and enforces print permission and unit scope', function () {
    $this->seed([PermissionSeeder::class, RoleSeeder::class]);

    $adminRole = Role::where('name', 'system_admin')->firstOrFail();
    $admin = User::factory()->create(['name' => 'Người lập Test', 'role_id' => $adminRole->id, 'is_active' => true]);

    $unitA = Unit::create([
        'code' => 'DV01',
        'name' => 'Kho Tham mưu - Thông tin',
        'type' => UnitType::Warehouse,
        'costing_method' => CostingMethod::Fifo,
        'manager_name' => 'Trần Phụ Trách',
        'storekeeper_name' => 'Lê Thủ Kho',
        'department_head_name' => 'Phạm Trưởng Phòng',
    ]);
    $unitB = Unit::create(['code' => 'DV02', 'name' => 'Kho Hậu cần', 'type' => UnitType::Warehouse, 'costing_method' => CostingMethod::Fifo]);

    $keeperRole = Role::where('name', 'warehouse_keeper')->firstOrFail();
    $keeperB = User::factory()->create(['role_id' => $keeperRole->id, 'unit_id' => $unitB->id, 'is_active' => true]);

    $viewerRole = Role::where('name', 'viewer')->firstOrFail();
    $viewer = User::factory()->create(['role_id' => $viewerRole->id, 'is_active' => true]);

    $cat = ItemCategory::create(['name' => 'Văn phòng phẩm', 'slug' => 'van-phong-pham']);
    $item = Item::create(['code' => 'HH001', 'name' => 'Giấy A4 Double A', 'item_category_id' => $cat->id, 'unit_of_measure' => 'Ram', 'min_stock' => 10]);

    app(StockReceiptService::class)->create([
        'unit_id' => $unitA->id,
        'receipt_date' => '2026-12-17',
        'reason' => ReceiptReason::SelfPurchase->value,
        'source_doc_type' => ReceiptSourceType::Invoice->value,
        'items' => [['item_id' => $item->id, 'qty' => 100, 'unit_price' => 85000, 'vat_rate' => 0]],
    ], [], $admin);

    $issue = app(StockIssueService::class)->create([
        'unit_id' => $unitA->id,
        'issue_date' => '2026-12-17',
        'reason' => IssueReason::InternalUse->value,
        'source_doc_no' => 'PXK-0001',
        'receiver_name' => 'Trần Văn Nhận',
        'receiver_address' => 'Phòng Đào tạo, Học viện Chính trị',
        'items' => [['item_id' => $item->id, 'qty' => 20]],
    ], $admin);

    // Issues list renders Print button pointing to C31-HD route
    $this->actingAs($admin)
        ->get(route('issues.index'))
        ->assertOk()
        ->assertSee(route('issues.print', $issue));

    // Printable C31-HD view includes exact form metadata, line items, and Vietnamese total in words
    $this->actingAs($admin)
        ->get(route('issues.print', $issue))
        ->assertOk()
        ->assertSee('Mẫu số: C31-HD')
        ->assertSee('PHIẾU XUẤT KHO')
        ->assertSee('HỌC VIỆN CHÍNH TRỊ')
        ->assertSee($issue->code)
        ->assertSee('Kho Tham mưu - Thông tin')
        ->assertSee('Giấy A4 Double A')
        ->assertSee('Trần Văn Nhận')
        ->assertSee('Phòng Đào tạo, Học viện Chính trị')
        ->assertSee('Trần Phụ Trách')
        ->assertSee('Lê Thủ Kho')
        ->assertSee('Phạm Trưởng Phòng')
        ->assertSee('1,700,000')
        ->assertSee('Một triệu bảy trăm nghìn đồng')
        ->assertDontSee('Đóng dấu treo Học viện Chính trị');

    // Unit-scoped user cannot print another unit's issue; viewer lacks issues.print permission
    $this->actingAs($keeperB)->get(route('issues.print', $issue))->assertForbidden();
    $this->actingAs($viewer)->get(route('issues.print', $issue))->assertForbidden();
});
