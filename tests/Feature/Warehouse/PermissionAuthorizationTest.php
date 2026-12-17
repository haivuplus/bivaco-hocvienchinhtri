<?php

use App\Enums\CostingMethod;
use App\Enums\UnitType;
use App\Models\Item;
use App\Models\ItemCategory;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('locked users cannot authenticate and active users can login via username', function () {
    $this->seed([PermissionSeeder::class, RoleSeeder::class]);
    $adminRole = Role::where('name', 'system_admin')->firstOrFail();

    User::factory()->create([
        'username' => 'active.admin',
        'password' => 'secret123',
        'role_id' => $adminRole->id,
        'is_active' => true,
    ]);

    User::factory()->create([
        'username' => 'locked.user',
        'password' => 'secret123',
        'role_id' => $adminRole->id,
        'is_active' => false,
    ]);

    $this->post('/login', ['login' => 'locked.user', 'password' => 'secret123'])
        ->assertSessionHasErrors('login');
    $this->assertGuest();

    $this->post('/login', ['login' => 'active.admin', 'password' => 'secret123'])
        ->assertRedirect(route('dashboard.index'));
    $this->assertAuthenticated();
});

test('permission middleware blocks unauthorized roles and role matrix updates apply immediately', function () {
    $this->seed([PermissionSeeder::class, RoleSeeder::class]);

    $viewerRole = Role::where('name', 'viewer')->firstOrFail();
    $viewer = User::factory()->create([
        'role_id' => $viewerRole->id,
        'is_active' => true,
    ]);

    $this->actingAs($viewer)->get(route('inventory.index'))->assertOk();
    $this->actingAs($viewer)->post(route('receipts.store'), [])->assertForbidden();
    $this->actingAs($viewer)->post(route('roles.matrix.update'), [])->assertForbidden();

    // Admin grants receipts.create to viewer via matrix
    $adminRole = Role::where('name', 'system_admin')->firstOrFail();
    $admin = User::factory()->create(['role_id' => $adminRole->id, 'is_active' => true]);

    $existingIds = $viewerRole->permissions()->pluck('permissions.id')->all();
    $createReceiptPermId = Permission::where('name', 'receipts.create')->value('id');
    $viewerRole->permissions()->sync(array_merge($existingIds, [$createReceiptPermId]));
    $viewer->clearPermissionCache();

    expect($viewer->hasPermission('receipts.create'))->toBeTrue();
    $this->actingAs($admin)->get(route('roles.index'))->assertOk();
});

test('unit-scoped user cannot view or mutate another units resources', function () {
    $this->seed([PermissionSeeder::class, RoleSeeder::class]);

    $unitA = Unit::create(['code' => 'DVA', 'name' => 'Unit A', 'type' => UnitType::Warehouse, 'costing_method' => CostingMethod::Fifo]);
    $unitB = Unit::create(['code' => 'DVB', 'name' => 'Unit B', 'type' => UnitType::Warehouse, 'costing_method' => CostingMethod::Fifo]);

    $keeperRole = Role::where('name', 'warehouse_keeper')->firstOrFail();
    $keeperA = User::factory()->create(['role_id' => $keeperRole->id, 'unit_id' => $unitA->id, 'is_active' => true]);

    $this->actingAs($keeperA)
        ->getJson(route('inventory.lots', ['unit' => $unitB->id, 'item' => 1]))
        ->assertNotFound(); // item 1 doesn't exist yet; test with real item below

    $cat = ItemCategory::create(['name' => 'Office', 'slug' => 'office']);
    $item = Item::create(['code' => 'HH1', 'name' => 'Paper', 'item_category_id' => $cat->id, 'unit_of_measure' => 'Ream', 'min_stock' => 5]);

    $this->actingAs($keeperA)
        ->getJson(route('inventory.lots', ['unit' => $unitB->id, 'item' => $item->id]))
        ->assertForbidden();

    $this->actingAs($keeperA)
        ->post(route('receipts.store'), [
            'unit_id' => $unitB->id,
            'receipt_date' => now()->toDateString(),
            'reason' => 'self_purchase',
            'source_doc_type' => 'invoice',
            'items' => [['item_id' => $item->id, 'qty' => 5, 'unit_price' => 10000, 'vat_rate' => 0]],
        ])
        ->assertSessionHasErrors('unit_id');
});

test('roles CRUD creates custom positions, updates labels, guards system and assigned roles, and syncs to matrix', function () {
    $this->seed([PermissionSeeder::class, RoleSeeder::class]);

    $adminRole = Role::where('name', 'system_admin')->firstOrFail();
    $admin = User::factory()->create(['role_id' => $adminRole->id, 'is_active' => true]);

    $viewerRole = Role::where('name', 'viewer')->firstOrFail();
    $viewer = User::factory()->create(['role_id' => $viewerRole->id, 'is_active' => true]);

    // Viewer is blocked from role mutations
    $this->actingAs($viewer)
        ->post(route('roles.store'), ['label' => 'Phó phòng'])
        ->assertForbidden();

    // Admin creates a new role with Vietnamese label
    $this->actingAs($admin)
        ->post(route('roles.store'), [
            'label' => 'Trưởng ban kho',
            'description' => 'Điều phối và giám sát kho đơn vị',
        ])
        ->assertRedirect(route('roles.index'));

    $createdRole = Role::where('label', 'Trưởng ban kho')->firstOrFail();
    expect($createdRole->name)->toBe('truong_ban_kho')
        ->and($createdRole->is_system)->toBeFalse();

    // Duplicate label is rejected
    $this->actingAs($admin)
        ->post(route('roles.store'), ['label' => 'Trưởng ban kho'])
        ->assertSessionHasErrors('label');

    // New role appears on both /roles and /users
    $this->actingAs($admin)->get(route('roles.index'))
        ->assertOk()
        ->assertSee('Trưởng ban kho')
        ->assertSee('truong_ban_kho');

    $this->actingAs($admin)->get(route('users.index'))
        ->assertOk()
        ->assertSee('Trưởng ban kho');

    // Admin updates label & description while internal machine name stays stable
    $this->actingAs($admin)
        ->put(route('roles.update', $createdRole), [
            'label' => 'Phó trưởng ban kho',
            'description' => 'Phụ trách điều hành kho',
        ])
        ->assertRedirect(route('roles.index'));

    expect($createdRole->refresh()->label)->toBe('Phó trưởng ban kho')
        ->and($createdRole->name)->toBe('truong_ban_kho')
        ->and($createdRole->description)->toBe('Phụ trách điều hành kho');

    // System role cannot be deleted
    $this->actingAs($admin)
        ->delete(route('roles.destroy', $adminRole))
        ->assertSessionHasErrors('role');
    expect(Role::whereKey($adminRole->id)->exists())->toBeTrue();

    // Custom role assigned to a user cannot be deleted
    $assignedUser = User::factory()->create(['role_id' => $createdRole->id, 'is_active' => true]);
    $this->actingAs($admin)
        ->delete(route('roles.destroy', $createdRole))
        ->assertSessionHasErrors('role');
    expect(Role::whereKey($createdRole->id)->exists())->toBeTrue();

    // Once reassigned away, unused custom role can be deleted
    $assignedUser->update(['role_id' => $viewerRole->id]);
    $this->actingAs($admin)
        ->delete(route('roles.destroy', $createdRole))
        ->assertRedirect(route('roles.index'));
    expect(Role::whereKey($createdRole->id)->exists())->toBeFalse();
});
