<?php

use App\Enums\IssueReason;
use App\Enums\ReceiptReason;
use App\Enums\ReceiptSourceType;
use App\Models\Department;
use App\Models\Item;
use App\Models\ItemCategory;
use App\Models\Position;
use App\Models\Rank;
use App\Models\Role;
use App\Models\StockIssue;
use App\Models\StockReceipt;
use App\Models\StockReceiptItem;
use App\Models\Unit;
use App\Models\UnitGroup;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\PositionSeeder;
use Database\Seeders\RankSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\UnitGroupSeeder;
use Database\Seeders\UnitSeeder;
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
        'code' => 'DV98',
        'name' => 'Non Warehouse',
        'type' => 'department',
        'costing_method' => 'fifo',
        'is_active' => 1,
    ])->assertSessionHasErrors('type');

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

test('positions seeder populates default titles and users CRUD integrates positions cleanly', function () {
    $this->seed([
        PermissionSeeder::class,
        RoleSeeder::class,
        PositionSeeder::class,
    ]);

    expect(Position::query()->count())->toBe(13)
        ->and(Position::where('name', 'Chủ nhiệm hậu cần - kỹ thuật')->exists())->toBeTrue();

    $adminRole = Role::where('name', 'system_admin')->firstOrFail();
    $admin = User::factory()->create(['role_id' => $adminRole->id, 'is_active' => true]);

    $this->actingAs($admin)
        ->get(route('positions.index'))
        ->assertOk()
        ->assertSee('js-edit-position-modal')
        ->assertSee('Chủ nhiệm chính trị')
        ->assertSee('wh-pager')
        ->assertDontSee('Showing 1 to');

    $this->actingAs($admin)
        ->get(route('users.index'))
        ->assertOk()
        ->assertSee('js-create-position-modal')
        ->assertDontSee('js-edit-position-modal');

    $this->actingAs($admin)
        ->getJson(route('lookups.positions', ['q' => 'Chủ nhiệm']))
        ->assertOk()
        ->assertJsonPath('error', false)
        ->assertJsonCount(2, 'results');

    // Quick-add JSON endpoint
    $posRes = $this->actingAs($admin)
        ->postJson(route('positions.store'), ['name' => 'Chuyên viên kho'])
        ->assertCreated()
        ->assertJsonPath('error', false)
        ->assertJsonPath('data.name', 'Chuyên viên kho')
        ->assertJsonPath('data.slug', 'chuyen-vien-kho');

    $position = Position::findOrFail((int) $posRes->json('data.id'));

    // Duplicate position name is rejected
    $this->actingAs($admin)
        ->postJson(route('positions.store'), ['name' => 'Chuyên viên kho'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name']);

    // Assign position to a newly created user and filter by position
    $viewerRole = Role::where('name', 'viewer')->firstOrFail();
    $this->actingAs($admin)->post(route('users.store'), [
        'name' => 'Nhân sự Kiểm thử',
        'username' => 'staff.pos.test',
        'password' => 'secret123',
        'role_id' => $viewerRole->id,
        'position_id' => $position->id,
        'is_active' => '1',
    ])->assertRedirect(route('users.index'));

    $createdUser = User::where('username', 'staff.pos.test')->firstOrFail();
    expect($createdUser->position_id)->toBe($position->id);

    $this->actingAs($admin)
        ->get(route('users.index', ['position_id' => $position->id]))
        ->assertOk()
        ->assertSee('Nhân sự Kiểm thử');

    // Cannot delete position assigned to a user
    $this->actingAs($admin)
        ->delete(route('positions.destroy', $position))
        ->assertSessionHasErrors(['position']);
    expect(Position::whereKey($position->id)->exists())->toBeTrue();

    // Update position name
    $this->actingAs($admin)
        ->put(route('positions.update', $position), ['name' => 'Chuyên viên vật tư'])
        ->assertRedirect(route('positions.index'));
    expect($position->refresh()->name)->toBe('Chuyên viên vật tư');

    // Reassign user to another position then delete custom position
    $otherPosition = Position::where('name', 'Thủ kho')->firstOrFail();
    $this->actingAs($admin)->put(route('users.update', $createdUser), [
        'name' => $createdUser->name,
        'username' => $createdUser->username,
        'role_id' => $viewerRole->id,
        'position_id' => $otherPosition->id,
        'is_active' => '1',
    ])->assertRedirect(route('users.index'));

    $this->actingAs($admin)
        ->delete(route('positions.destroy', $position))
        ->assertRedirect(route('positions.index'));
    expect(Position::whereKey($position->id)->exists())->toBeFalse();
});

test('ranks seeder populates 17 military ranks and CRUD integrates with users cleanly', function () {
    $this->seed([
        PermissionSeeder::class,
        RoleSeeder::class,
        RankSeeder::class,
    ]);

    expect(Rank::query()->count())->toBe(17)
        ->and(Rank::where('name', 'Thiếu úy QNCN')->exists())->toBeTrue()
        ->and(Rank::where('name', 'Trung tướng')->exists())->toBeTrue();

    $adminRole = Role::where('name', 'system_admin')->firstOrFail();
    $admin = User::factory()->create(['role_id' => $adminRole->id, 'is_active' => true]);

    $this->actingAs($admin)
        ->get(route('ranks.index'))
        ->assertOk()
        ->assertSee('js-edit-rank-modal')
        ->assertSee('Thiếu úy QNCN')
        ->assertSee('wh-pager');

    $this->actingAs($admin)
        ->getJson(route('lookups.ranks', ['q' => 'QNCN']))
        ->assertOk()
        ->assertJsonPath('error', false)
        ->assertJsonCount(7, 'results');

    // Quick-add JSON endpoint
    $rankRes = $this->actingAs($admin)
        ->postJson(route('ranks.store'), ['name' => 'Thượng tướng'])
        ->assertCreated()
        ->assertJsonPath('error', false)
        ->assertJsonPath('data.name', 'Thượng tướng')
        ->assertJsonPath('data.slug', 'thuong-tuong');

    $rank = Rank::findOrFail((int) $rankRes->json('data.id'));

    // Duplicate rank name is rejected
    $this->actingAs($admin)
        ->postJson(route('ranks.store'), ['name' => 'Thượng tướng'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name']);

    // Assign rank to user and filter users by rank
    $viewerRole = Role::where('name', 'viewer')->firstOrFail();
    $this->actingAs($admin)->post(route('users.store'), [
        'name' => 'Cán bộ Kiểm thử',
        'username' => 'staff.rank.test',
        'password' => 'secret123',
        'role_id' => $viewerRole->id,
        'rank_id' => $rank->id,
        'is_active' => '1',
    ])->assertRedirect(route('users.index'));

    $createdUser = User::where('username', 'staff.rank.test')->firstOrFail();
    expect($createdUser->rank_id)->toBe($rank->id);

    $this->actingAs($admin)
        ->get(route('users.index', ['rank_id' => $rank->id]))
        ->assertOk()
        ->assertSee('Cán bộ Kiểm thử');

    // Cannot delete rank assigned to a user
    $this->actingAs($admin)
        ->delete(route('ranks.destroy', $rank))
        ->assertSessionHasErrors(['rank']);
    expect(Rank::whereKey($rank->id)->exists())->toBeTrue();

    // Update rank name
    $this->actingAs($admin)
        ->put(route('ranks.update', $rank), ['name' => 'Đại tướng'])
        ->assertRedirect(route('ranks.index'));
    expect($rank->refresh()->name)->toBe('Đại tướng');

    // Reassign user to another rank then delete custom rank
    $otherRank = Rank::where('name', 'Đại tá')->firstOrFail();
    $this->actingAs($admin)->put(route('users.update', $createdUser), [
        'name' => $createdUser->name,
        'username' => $createdUser->username,
        'role_id' => $viewerRole->id,
        'rank_id' => $otherRank->id,
        'is_active' => '1',
    ])->assertRedirect(route('users.index'));

    $this->actingAs($admin)
        ->delete(route('ranks.destroy', $rank))
        ->assertRedirect(route('ranks.index'));
    expect(Rank::whereKey($rank->id)->exists())->toBeFalse();
});

test('unit groups seeder populates 5 default groups and CRUD integrates with units cleanly', function () {
    $this->seed([
        PermissionSeeder::class,
        RoleSeeder::class,
        UnitGroupSeeder::class,
    ]);

    expect(UnitGroup::query()->count())->toBe(5)
        ->and(UnitGroup::where('name', 'Tham mưu')->exists())->toBeTrue()
        ->and(UnitGroup::where('name', 'Khác')->exists())->toBeTrue();

    $adminRole = Role::where('name', 'system_admin')->firstOrFail();
    $admin = User::factory()->create(['role_id' => $adminRole->id, 'is_active' => true]);

    $this->actingAs($admin)
        ->get(route('units.index'))
        ->assertOk()
        ->assertSee('unit-groups-section')
        ->assertSee('js-create-unit-group-modal')
        ->assertSee('js-edit-unit-group-modal')
        ->assertSee('Tham mưu');

    $this->actingAs($admin)
        ->getJson(route('lookups.unit-groups', ['q' => 'Kỹ']))
        ->assertOk()
        ->assertJsonPath('error', false)
        ->assertJsonCount(1, 'results');

    // Quick-add JSON endpoint
    $groupRes = $this->actingAs($admin)
        ->postJson(route('unit-groups.store'), ['name' => 'Đào tạo'])
        ->assertCreated()
        ->assertJsonPath('error', false)
        ->assertJsonPath('data.name', 'Đào tạo')
        ->assertJsonPath('data.slug', 'dao-tao');

    $group = UnitGroup::findOrFail((int) $groupRes->json('data.id'));

    // Duplicate unit group name is rejected
    $this->actingAs($admin)
        ->postJson(route('unit-groups.store'), ['name' => 'Đào tạo'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name']);

    // Assign group to a new unit and filter units by group
    $this->actingAs($admin)->post(route('units.store'), [
        'code' => 'DV77',
        'name' => 'Kho Đào tạo Test',
        'type' => 'warehouse',
        'unit_group_id' => $group->id,
        'costing_method' => 'fifo',
        'is_active' => '1',
    ])->assertRedirect(route('units.index'));

    $createdUnit = Unit::where('code', 'DV77')->firstOrFail();
    expect($createdUnit->unit_group_id)->toBe($group->id);

    $this->actingAs($admin)
        ->get(route('units.index', ['unit_group_id' => $group->id]))
        ->assertOk()
        ->assertSee('Kho Đào tạo Test');

    // Cannot delete unit group assigned to a unit
    $this->actingAs($admin)
        ->delete(route('unit-groups.destroy', $group))
        ->assertSessionHasErrors(['unit_group']);
    expect(UnitGroup::whereKey($group->id)->exists())->toBeTrue();

    // Update unit group name
    $this->actingAs($admin)
        ->put(route('unit-groups.update', $group), ['name' => 'Đào tạo sau ĐH'])
        ->assertRedirect(route('units.index'));
    expect($group->refresh()->name)->toBe('Đào tạo sau ĐH');

    // Reassign unit to another group then delete custom group
    $otherGroup = UnitGroup::where('name', 'Khác')->firstOrFail();
    $this->actingAs($admin)->put(route('units.update', $createdUnit), [
        'code' => $createdUnit->code,
        'name' => $createdUnit->name,
        'type' => 'warehouse',
        'unit_group_id' => $otherGroup->id,
        'costing_method' => 'fifo',
        'is_active' => '1',
    ])->assertRedirect(route('units.index'));

    $this->actingAs($admin)
        ->delete(route('unit-groups.destroy', $group))
        ->assertRedirect(route('units.index'));
    expect(UnitGroup::whereKey($group->id)->exists())->toBeFalse();

    // Non-admin viewer cannot create unit groups
    $viewerRole = Role::where('name', 'viewer')->firstOrFail();
    $viewer = User::factory()->create(['role_id' => $viewerRole->id, 'is_active' => true]);
    $this->actingAs($viewer)
        ->postJson(route('unit-groups.store'), ['name' => 'Unauthorized Group'])
        ->assertForbidden();
});

test('departments seeder maps all 14 warehouses across 6 departments and supports full CRUD', function () {
    $this->seed([
        PermissionSeeder::class,
        RoleSeeder::class,
        UnitSeeder::class,
    ]);

    expect(Department::query()->count())->toBe(6)
        ->and(Unit::query()->count())->toBe(14);

    $hckt = Department::where('name', 'Phòng Hậu cần, kỹ thuật')->firstOrFail();
    expect($hckt->units()->count())->toBe(7);

    $vanPhong = Department::where('name', 'Văn phòng')->firstOrFail();
    expect($vanPhong->units()->count())->toBe(3);

    $adminRole = Role::where('name', 'system_admin')->firstOrFail();
    $admin = User::factory()->create(['role_id' => $adminRole->id, 'is_active' => true]);

    $this->actingAs($admin)
        ->get(route('departments.index'))
        ->assertOk()
        ->assertSee('Phòng Hậu cần, kỹ thuật')
        ->assertSee('Kho Kỹ thuật - Vũ Khí đạn')
        ->assertSee('js-edit-department-modal');

    $this->actingAs($admin)
        ->getJson(route('lookups.departments', ['q' => 'Phòng']))
        ->assertOk()
        ->assertJsonPath('error', false)
        ->assertJsonCount(6, 'results');

    // Quick-add JSON endpoint from /units
    $deptRes = $this->actingAs($admin)
        ->postJson(route('departments.store'), ['name' => 'Phòng Tài chính Test'])
        ->assertCreated()
        ->assertJsonPath('error', false)
        ->assertJsonPath('data.name', 'Phòng Tài chính Test');

    $department = Department::findOrFail((int) $deptRes->json('data.id'));

    // Create warehouse assigned to this department and filter /units by department_id
    $this->actingAs($admin)->post(route('units.store'), [
        'code' => 'DV88',
        'name' => 'Kho Tài chính Test',
        'type' => 'warehouse',
        'department_id' => $department->id,
        'costing_method' => 'fifo',
        'is_active' => '1',
    ])->assertRedirect(route('units.index'));

    $createdUnit = Unit::where('code', 'DV88')->firstOrFail();
    expect($createdUnit->department_id)->toBe($department->id);

    $this->actingAs($admin)
        ->get(route('units.index', ['department_id' => $department->id]))
        ->assertOk()
        ->assertSee('Kho Tài chính Test');

    // Cannot delete department that still has warehouses
    $this->actingAs($admin)
        ->delete(route('departments.destroy', $department))
        ->assertSessionHasErrors(['department']);
    expect(Department::whereKey($department->id)->exists())->toBeTrue();

    // Update department name
    $this->actingAs($admin)
        ->put(route('departments.update', $department), [
            'code' => $department->code,
            'name' => 'Phòng Kế hoạch Test',
            'is_active' => '1',
        ])
        ->assertRedirect(route('departments.index'));
    expect($department->refresh()->name)->toBe('Phòng Kế hoạch Test');

    // Reassign warehouse away then delete custom department
    $this->actingAs($admin)->put(route('units.update', $createdUnit), [
        'code' => $createdUnit->code,
        'name' => $createdUnit->name,
        'type' => 'warehouse',
        'department_id' => $vanPhong->id,
        'costing_method' => 'fifo',
        'is_active' => '1',
    ])->assertRedirect(route('units.index'));

    $this->actingAs($admin)
        ->delete(route('departments.destroy', $department))
        ->assertRedirect(route('departments.index'));
    expect(Department::whereKey($department->id)->exists())->toBeFalse();
});
