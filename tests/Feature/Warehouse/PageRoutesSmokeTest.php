<?php

use App\Enums\IssueReason;
use App\Enums\ReceiptReason;
use App\Enums\ReceiptSourceType;
use App\Models\Item;
use App\Models\ItemCategory;
use App\Models\Role;
use App\Models\StockIssue;
use App\Models\StockReceipt;
use App\Models\StockReceiptItem;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\WarehouseDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('all warehouse web and ajax routes render cleanly without lazy-loading or view errors', function () {
    $this->seed([
        PermissionSeeder::class,
        RoleSeeder::class,
        WarehouseDemoSeeder::class,
    ]);

    $admin = User::where('username', 'admin')->firstOrFail();

    $this->actingAs($admin)->get(route('dashboard.index'))->assertOk();
    $this->actingAs($admin)->get(route('receipts.index'))
        ->assertOk()
        ->assertSee('Xưởng sản xuất');
    $this->actingAs($admin)->get(route('issues.index'))->assertOk();
    $this->actingAs($admin)->get(route('adjustments.index'))->assertOk();
    $this->actingAs($admin)->get(route('inventory.index'))->assertOk();
    $this->actingAs($admin)->get(route('reports.index'))->assertOk();
    $this->actingAs($admin)->get(route('units.index'))->assertOk();
    $this->actingAs($admin)->get(route('items.index'))->assertOk();
    $this->actingAs($admin)->get(route('users.index'))->assertOk();
    $this->actingAs($admin)->get(route('roles.index'))->assertOk();

    // Unissued receipt (PN0003) edit & show
    $unissued = StockReceipt::where('code', 'PN0003')->firstOrFail();
    $this->actingAs($admin)->get(route('receipts.show', $unissued))->assertOk();
    $this->actingAs($admin)->get(route('receipts.edit', $unissued))->assertOk();

    // Issued receipt (PN0001) detail & adjustment create & preview AJAX
    $issued = StockReceipt::where('code', 'PN0001')->firstOrFail();
    $this->actingAs($admin)->get(route('receipts.show', $issued))
        ->assertOk()
        ->assertSee('Kho trung tâm')
        ->assertSee('8%');
    $this->actingAs($admin)->get(route('receipts.adjustments.create', $issued))->assertOk();

    $lot = $issued->items()->firstOrFail();
    $this->actingAs($admin)
        ->postJson(route('receipts.adjustments.preview', $issued), [
            'items' => [[
                'stock_receipt_item_id' => $lot->id,
                'new_qty' => (float) $lot->effective_qty,
                'new_unit_price' => (float) $lot->effective_unit_price + 1000,
            ]],
        ])
        ->assertOk()
        ->assertJsonPath('error', false);

    // Issue show & FIFO preview AJAX (2-lot split check)
    $issue = StockIssue::where('code', 'PX0003')->firstOrFail();
    $this->actingAs($admin)->get(route('issues.show', $issue))->assertOk();

    $central = Unit::where('code', 'DV05')->firstOrFail();
    $paper = Item::where('code', 'HH001')->firstOrFail();

    $this->actingAs($admin)
        ->postJson(route('issues.preview-allocation'), [
            'unit_id' => $central->id,
            'items' => [['item_id' => $paper->id, 'qty' => 10]],
        ])
        ->assertOk()
        ->assertJsonPath('error', false);

    $this->actingAs($admin)
        ->getJson(route('inventory.lots', ['unit' => $central->id, 'item' => $paper->id]))
        ->assertOk()
        ->assertJsonPath('error', false);

    // Master CRUD create checks
    $this->actingAs($admin)->post(route('units.store'), [
        'code' => 'DV99',
        'name' => 'Test Warehouse',
        'type' => 'warehouse',
        'costing_method' => 'fifo',
        'is_active' => 1,
    ])->assertRedirect(route('units.index'));

    $catId = ItemCategory::value('id');
    $this->actingAs($admin)->post(route('items.store'), [
        'code' => 'HH999',
        'name' => 'Test Item',
        'item_category_id' => $catId,
        'unit_of_measure' => 'Box',
        'min_stock' => 5,
        'is_active' => 1,
    ])->assertRedirect(route('items.index'));

    $viewerRoleId = Role::where('name', 'viewer')->value('id');
    $this->actingAs($admin)->post(route('users.store'), [
        'name' => 'Test Staff',
        'username' => 'staff.test',
        'password' => 'password',
        'role_id' => $viewerRoleId,
        'is_active' => 1,
    ])->assertRedirect(route('users.index'));
});

test('comma-formatted money and numeric inputs render, normalize, and validate accurately', function () {
    $this->seed([
        PermissionSeeder::class,
        RoleSeeder::class,
        WarehouseDemoSeeder::class,
    ]);

    expect(format_numeric_input(60000, 2))->toBe('60,000')
        ->and(format_numeric_input(1250000.5, 3))->toBe('1,250,000.5')
        ->and(normalize_numeric_input('1,250,000.5'))->toBe('1250000.5')
        ->and(normalize_numeric_input('12,34'))->toBe('12,34');

    $admin = User::where('username', 'admin')->firstOrFail();
    $central = Unit::where('code', 'DV05')->firstOrFail();
    $paper = Item::where('code', 'HH001')->firstOrFail();
    $catId = ItemCategory::value('id');

    $this->actingAs($admin)->get(route('receipts.index'))
        ->assertOk()
        ->assertSee('value="60,000"', false)
        ->assertDontSee('type="number"', false);

    $this->actingAs($admin)->post(route('receipts.store'), [
        'unit_id' => $central->id,
        'receipt_date' => '2026-12-10',
        'reason' => ReceiptReason::SelfPurchase->value,
        'source_doc_type' => ReceiptSourceType::Invoice->value,
        'items' => [[
            'item_id' => $paper->id,
            'qty' => '1,000.5',
            'unit_price' => '1,250,000',
            'vat_rate' => '8',
        ]],
    ])->assertRedirect();

    $storedLine = StockReceiptItem::query()->orderByDesc('id')->firstOrFail();
    expect((float) $storedLine->original_qty)->toBe(1000.5)
        ->and((float) $storedLine->unit_price)->toBe(1250000.0);

    $this->actingAs($admin)
        ->postJson(route('issues.preview-allocation'), [
            'unit_id' => $central->id,
            'items' => [['item_id' => $paper->id, 'qty' => '1,000']],
        ])
        ->assertOk()
        ->assertJsonPath('error', false)
        ->assertJsonPath('data.has_shortage', false);

    $this->actingAs($admin)->post(route('issues.store'), [
        'unit_id' => $central->id,
        'issue_date' => '2026-12-11',
        'reason' => IssueReason::InternalUse->value,
        'items' => [['item_id' => $paper->id, 'qty' => '1,000']],
    ])->assertRedirect();

    $this->actingAs($admin)->post(route('items.store'), [
        'code' => 'HH888',
        'name' => 'Comma Item',
        'item_category_id' => $catId,
        'unit_of_measure' => 'Box',
        'min_stock' => '1,500',
        'is_active' => 1,
    ])->assertRedirect(route('items.index'));

    $createdItem = Item::where('code', 'HH888')->firstOrFail();
    expect((float) $createdItem->min_stock)->toBe(1500.0);

    $this->actingAs($admin)->post(route('items.store'), [
        'code' => 'HH889',
        'name' => 'Bad Comma Item',
        'item_category_id' => $catId,
        'unit_of_measure' => 'Box',
        'min_stock' => '12,34',
        'is_active' => 1,
    ])->assertSessionHasErrors('min_stock');

    $this->actingAs($admin)->get(route('inventory.index', [
        'min_qty' => '1,000',
        'max_qty' => '2,000',
    ]))->assertOk();
});

test('select2 ajax lookups paginate search results and enforce permissions and unit scope', function () {
    $this->seed([
        PermissionSeeder::class,
        RoleSeeder::class,
        WarehouseDemoSeeder::class,
    ]);

    $admin = User::where('username', 'admin')->firstOrFail();
    $central = Unit::where('code', 'DV05')->firstOrFail();
    $paper = Item::where('code', 'HH001')->firstOrFail();

    // Seed enough extra items to verify pagination (> 20)
    $catId = ItemCategory::value('id');
    for ($i = 100; $i < 125; $i++) {
        Item::create([
            'code' => "HH{$i}",
            'name' => "Pagination Item {$i}",
            'item_category_id' => $catId,
            'unit_of_measure' => 'Piece',
            'min_stock' => 1,
            'is_active' => true,
        ]);
    }

    $this->actingAs($admin)
        ->getJson(route('lookups.items', ['page' => 1, 'active_only' => 1, 'with_uom' => 1]))
        ->assertOk()
        ->assertJsonPath('error', false)
        ->assertJsonPath('pagination.more', true)
        ->assertJsonCount(20, 'results');

    $this->actingAs($admin)
        ->getJson(route('lookups.items', ['q' => 'HH120']))
        ->assertOk()
        ->assertJsonPath('pagination.more', false)
        ->assertJsonPath('results.0.code', 'HH120');

    $this->actingAs($admin)
        ->getJson(route('lookups.units', ['scope' => 'manage', 'include_all_units' => 1]))
        ->assertOk()
        ->assertJsonPath('error', false)
        ->assertJsonPath('results.0.id', 'all_units');

    $this->actingAs($admin)
        ->getJson(route('lookups.item-categories'))
        ->assertOk()
        ->assertJsonPath('error', false);

    $this->actingAs($admin)
        ->getJson(route('lookups.transfer-issues'))
        ->assertOk()
        ->assertJsonPath('error', false);

    $this->actingAs($admin)
        ->getJson(route('issues.available-lots', ['unit_id' => $central->id, 'item_id' => $paper->id]))
        ->assertOk()
        ->assertJsonPath('error', false)
        ->assertJsonStructure(['data' => ['on_hand_qty', 'lots', 'pagination' => ['more']]]);

    // Unit-scoped keeper only sees their assigned unit on accessible scope and is blocked from manage scope
    $keeperRole = Role::where('name', 'warehouse_keeper')->firstOrFail();
    $scopedKeeper = User::factory()->create([
        'role_id' => $keeperRole->id,
        'unit_id' => $central->id,
        'is_active' => true,
    ]);

    $unitRes = $this->actingAs($scopedKeeper)
        ->getJson(route('lookups.units', ['scope' => 'accessible']))
        ->assertOk()
        ->json('results');

    expect($unitRes)->toHaveCount(1)
        ->and((int) $unitRes[0]['id'])->toBe($central->id);

    $this->actingAs($scopedKeeper)
        ->getJson(route('lookups.units', ['scope' => 'manage']))
        ->assertForbidden();

    // Receipt page pre-renders Select2 hook without embedding unbounded catalog lists
    $this->actingAs($admin)->get(route('receipts.index'))
        ->assertOk()
        ->assertSee('js-select2-ajax')
        ->assertDontSee('HH120');

    // Items page separates Activity (In Use / Declared) and Status (Active / Inactive) cleanly
    $inactiveItem = Item::where('code', 'HH120')->firstOrFail();
    $this->actingAs($admin)->put(route('items.update', $inactiveItem), [
        'code' => $inactiveItem->code,
        'name' => $inactiveItem->name,
        'item_category_id' => $catId,
        'unit_of_measure' => $inactiveItem->unit_of_measure,
        'min_stock' => '1',
        'is_active' => '0',
    ])->assertRedirect(route('items.index'));

    expect($inactiveItem->refresh()->is_active)->toBeFalse();

    $this->actingAs($admin)->get(route('items.index', ['is_active' => '0']))
        ->assertOk()
        ->assertSee('HH120')
        ->assertSee(__('Inactive'))
        ->assertDontSee('HH001');
});

test('item categories CRUD supports JSON quick-add, validation, permissions, and safe deletion', function () {
    $this->seed([
        PermissionSeeder::class,
        RoleSeeder::class,
        WarehouseDemoSeeder::class,
    ]);

    $admin = User::where('username', 'admin')->firstOrFail();

    $this->actingAs($admin)
        ->get(route('items.index'))
        ->assertOk()
        ->assertSee('item-categories-section')
        ->assertSee('js-create-category-modal')
        ->assertSee('js-edit-category-modal');

    // Quick-add AJAX JSON endpoint returns id, name, and Vietnamese ASCII slug
    $jsonRes = $this->actingAs($admin)
        ->postJson(route('item-categories.store'), ['name' => 'Vật tư phụ trợ'])
        ->assertCreated()
        ->assertJsonPath('error', false)
        ->assertJsonPath('data.name', 'Vật tư phụ trợ')
        ->assertJsonPath('data.slug', 'vat-tu-phu-tro');

    $category = ItemCategory::findOrFail((int) $jsonRes->json('data.id'));

    // Duplicate category name is rejected cleanly
    $this->actingAs($admin)
        ->postJson(route('item-categories.store'), ['name' => 'Vật tư phụ trợ'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name']);

    // Update category name and slug
    $this->actingAs($admin)
        ->put(route('item-categories.update', $category), ['name' => 'Phụ trợ tổng hợp'])
        ->assertRedirect(route('items.index'));

    expect($category->refresh()->name)->toBe('Phụ trợ tổng hợp')
        ->and($category->slug)->toBe('phu-tro-tong-hop');

    // Deleting a category that still has items is blocked
    $usedCategory = ItemCategory::has('items')->firstOrFail();
    $this->actingAs($admin)
        ->delete(route('item-categories.destroy', $usedCategory))
        ->assertSessionHasErrors(['category']);

    expect(ItemCategory::whereKey($usedCategory->id)->exists())->toBeTrue();

    // Deleting an empty category succeeds
    $this->actingAs($admin)
        ->delete(route('item-categories.destroy', $category))
        ->assertRedirect(route('items.index'));

    expect(ItemCategory::whereKey($category->id)->exists())->toBeFalse();

    // Unauthorized role cannot create categories
    $viewerRole = Role::where('name', 'viewer')->firstOrFail();
    $viewer = User::factory()->create([
        'role_id' => $viewerRole->id,
        'is_active' => true,
    ]);

    $this->actingAs($viewer)
        ->postJson(route('item-categories.store'), ['name' => 'Unauthorized Cat'])
        ->assertForbidden();
});
