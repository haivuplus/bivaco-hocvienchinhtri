<?php

use App\Models\Item;
use App\Models\ItemCategory;
use App\Models\Role;
use App\Models\StockIssue;
use App\Models\StockReceipt;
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
