<?php

use App\Enums\CostingMethod;
use App\Enums\IssueReason;
use App\Enums\ReceiptHistoryAction;
use App\Enums\ReceiptReason;
use App\Enums\ReceiptSourceType;
use App\Enums\ReceiptStatus;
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
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('unissued receipt allows authorized edit and cancellation with audit history', function () {
    $this->seed([PermissionSeeder::class, RoleSeeder::class]);
    $adminRole = Role::where('name', 'system_admin')->firstOrFail();
    $admin = User::factory()->create(['role_id' => $adminRole->id, 'is_active' => true]);

    $unit = Unit::create(['code' => 'DV01', 'name' => 'Central', 'type' => UnitType::Warehouse, 'costing_method' => CostingMethod::Fifo]);
    $cat = ItemCategory::create(['name' => 'Office', 'slug' => 'office']);
    $item = Item::create(['code' => 'HH001', 'name' => 'Paper A4', 'item_category_id' => $cat->id, 'unit_of_measure' => 'Ream', 'min_stock' => 10]);

    /** @var StockReceiptService $receiptService */
    $receiptService = app(StockReceiptService::class);
    $receipt = $receiptService->create([
        'unit_id' => $unit->id,
        'receipt_date' => now()->toDateString(),
        'reason' => ReceiptReason::SelfPurchase->value,
        'source_doc_type' => ReceiptSourceType::Invoice->value,
        'source_doc_no' => 'INV-01',
        'items' => [['item_id' => $item->id, 'qty' => 10, 'unit_price' => 50000, 'vat_rate' => 10]],
    ], [], $admin);

    expect($receiptService->isLockedForDirectEdit($receipt))->toBeFalse();

    $this->actingAs($admin)->put(route('receipts.update', $receipt), [
        'unit_id' => $unit->id,
        'receipt_date' => now()->toDateString(),
        'reason' => ReceiptReason::SelfPurchase->value,
        'source_doc_type' => ReceiptSourceType::Invoice->value,
        'source_doc_no' => 'INV-01-FIX',
        'edit_reason' => 'Fix qty before any issue',
        'items' => [['item_id' => $item->id, 'qty' => 15, 'unit_price' => 52000, 'vat_rate' => 10]],
    ])->assertRedirect(route('receipts.show', $receipt));

    $stock = UnitItemStock::where('unit_id', $unit->id)->where('item_id', $item->id)->firstOrFail();
    expect((float) $stock->on_hand_qty)->toBe(15.0)
        ->and((float) $stock->total_value)->toBe(780000.0);

    $this->actingAs($admin)->post(route('receipts.cancel', $receipt), [
        'cancel_reason' => 'Duplicate entry',
    ])->assertRedirect(route('receipts.show', $receipt));

    $receipt->refresh();
    $stock->refresh();
    expect($receipt->status)->toBe(ReceiptStatus::Cancelled)
        ->and((float) $stock->on_hand_qty)->toBe(0.0)
        ->and($receipt->histories()->pluck('action')->all())->toContain(
            ReceiptHistoryAction::Created,
            ReceiptHistoryAction::Updated,
            ReceiptHistoryAction::Cancelled,
        );
});

test('receipt is locked from direct edit and cancellation once issued', function () {
    $this->seed([PermissionSeeder::class, RoleSeeder::class]);
    $adminRole = Role::where('name', 'system_admin')->firstOrFail();
    $admin = User::factory()->create(['role_id' => $adminRole->id, 'is_active' => true]);

    $unit = Unit::create(['code' => 'DV01', 'name' => 'Central', 'type' => UnitType::Warehouse, 'costing_method' => CostingMethod::Fifo]);
    $cat = ItemCategory::create(['name' => 'Office', 'slug' => 'office']);
    $item = Item::create(['code' => 'HH001', 'name' => 'Paper A4', 'item_category_id' => $cat->id, 'unit_of_measure' => 'Ream', 'min_stock' => 10]);

    $receiptService = app(StockReceiptService::class);
    $issueService = app(StockIssueService::class);

    $receipt = $receiptService->create([
        'unit_id' => $unit->id,
        'receipt_date' => now()->subDay()->toDateString(),
        'reason' => ReceiptReason::SelfPurchase->value,
        'source_doc_type' => ReceiptSourceType::Invoice->value,
        'items' => [['item_id' => $item->id, 'qty' => 20, 'unit_price' => 50000, 'vat_rate' => 0]],
    ], [], $admin);

    $issueService->create([
        'unit_id' => $unit->id,
        'issue_date' => now()->toDateString(),
        'reason' => IssueReason::InternalUse->value,
        'items' => [['item_id' => $item->id, 'qty' => 5]],
    ], $admin);

    expect($receiptService->isLockedForDirectEdit($receipt->fresh()))->toBeTrue();

    $this->actingAs($admin)->put(route('receipts.update', $receipt), [
        'unit_id' => $unit->id,
        'receipt_date' => now()->toDateString(),
        'reason' => ReceiptReason::SelfPurchase->value,
        'source_doc_type' => ReceiptSourceType::Invoice->value,
        'edit_reason' => 'Attempt forbidden direct edit',
        'items' => [['item_id' => $item->id, 'qty' => 10, 'unit_price' => 40000, 'vat_rate' => 0]],
    ])->assertSessionHasErrors('receipt');

    $this->actingAs($admin)->post(route('receipts.cancel', $receipt), [
        'cancel_reason' => 'Attempt forbidden cancel',
    ])->assertSessionHasErrors('receipt');
});

test('receipt source document image upload validates security and serves authorized users', function () {
    Storage::fake('local');
    $this->seed([PermissionSeeder::class, RoleSeeder::class]);

    $adminRole = Role::where('name', 'system_admin')->firstOrFail();
    $admin = User::factory()->create(['role_id' => $adminRole->id, 'is_active' => true]);

    $unitA = Unit::create(['code' => 'DV01', 'name' => 'Unit A', 'type' => UnitType::Warehouse, 'costing_method' => CostingMethod::Fifo]);
    $unitB = Unit::create(['code' => 'DV02', 'name' => 'Unit B', 'type' => UnitType::Warehouse, 'costing_method' => CostingMethod::Fifo]);
    $keeperRole = Role::where('name', 'warehouse_keeper')->firstOrFail();
    $keeperB = User::factory()->create(['role_id' => $keeperRole->id, 'unit_id' => $unitB->id, 'is_active' => true]);

    $cat = ItemCategory::create(['name' => 'Office', 'slug' => 'office']);
    $item = Item::create(['code' => 'HH001', 'name' => 'Paper A4', 'item_category_id' => $cat->id, 'unit_of_measure' => 'Ream', 'min_stock' => 10]);

    $receiptService = app(StockReceiptService::class);
    $image = UploadedFile::fake()->image('invoice.png', 400, 300);

    $receipt = $receiptService->create([
        'unit_id' => $unitA->id,
        'receipt_date' => now()->toDateString(),
        'reason' => ReceiptReason::SelfPurchase->value,
        'source_doc_type' => ReceiptSourceType::Invoice->value,
        'items' => [['item_id' => $item->id, 'qty' => 5, 'unit_price' => 10000, 'vat_rate' => 0]],
    ], [$image], $admin);

    $attachment = $receipt->attachments()->firstOrFail();
    Storage::disk('local')->assertExists($attachment->file_path);

    $this->actingAs($admin)
        ->get(route('receipts.attachments.show', [$receipt, $attachment]))
        ->assertOk();

    $this->actingAs($keeperB)
        ->get(route('receipts.attachments.show', [$receipt, $attachment]))
        ->assertForbidden();

    // Disguised php payload rejected
    $malicious = UploadedFile::fake()->createWithContent('shell.php', '<?php echo 1;');
    $this->actingAs($admin)->post(route('receipts.attachments.store', $receipt), [
        'attachments' => [$malicious],
    ])->assertSessionHasErrors('attachments.0');
});

test('receipt print route renders C30-HD form cleanly and enforces print permission and unit scope', function () {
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

    $receipt = app(StockReceiptService::class)->create([
        'unit_id' => $unitA->id,
        'receipt_date' => '2026-12-17',
        'reason' => ReceiptReason::SelfPurchase->value,
        'source_doc_type' => ReceiptSourceType::Invoice->value,
        'source_doc_no' => 'HD-0001',
        'deliverer_name' => 'Nguyễn Văn Giao',
        'deliverer_address' => 'Số 123 Đường ABC, Hà Nội',
        'items' => [['item_id' => $item->id, 'qty' => 100, 'unit_price' => 85000, 'vat_rate' => 8]],
    ], [], $admin);

    // Receipts list renders Print button pointing to C30-HD route
    $this->actingAs($admin)
        ->get(route('receipts.index'))
        ->assertOk()
        ->assertSee(route('receipts.print', $receipt));

    // Printable C30-HD view includes exact form metadata, line items, and Vietnamese total in words
    $this->actingAs($admin)
        ->get(route('receipts.print', $receipt))
        ->assertOk()
        ->assertSee('Mẫu số: C30-HD')
        ->assertSee('PHIẾU NHẬP KHO')
        ->assertSee('HỌC VIỆN CHÍNH TRỊ')
        ->assertSee($receipt->code)
        ->assertSee('Kho Tham mưu - Thông tin')
        ->assertSee('Giấy A4 Double A')
        ->assertSee('Nguyễn Văn Giao')
        ->assertSee('Số 123 Đường ABC, Hà Nội')
        ->assertSee('Trần Phụ Trách')
        ->assertSee('Lê Thủ Kho')
        ->assertSee('Phạm Trưởng Phòng')
        ->assertSee('9,180,000')
        ->assertSee('Chín triệu một trăm tám mươi nghìn đồng')
        ->assertDontSee('Đóng dấu treo Học viện Chính trị');

    expect(money_in_words_vi(0))->toBe('Không đồng')
        ->and(money_in_words_vi(105000))->toBe('Một trăm linh năm nghìn đồng')
        ->and(money_in_words_vi(21500))->toBe('Hai mươi mốt nghìn năm trăm đồng');

    // Unit-scoped user cannot print another unit's receipt; viewer lacks receipts.print permission
    $this->actingAs($keeperB)->get(route('receipts.print', $receipt))->assertForbidden();
    $this->actingAs($viewer)->get(route('receipts.print', $receipt))->assertForbidden();
});
