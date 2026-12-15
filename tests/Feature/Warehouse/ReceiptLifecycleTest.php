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
