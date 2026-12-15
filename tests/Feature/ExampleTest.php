<?php

use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('the application redirects guests to login and renders dashboard for authenticated admin', function () {
    $this->get('/')->assertRedirect(route('login'));

    $this->seed([PermissionSeeder::class, RoleSeeder::class]);
    $roleId = \App\Models\Role::where('name', 'system_admin')->value('id');
    $user = User::factory()->create(['role_id' => $roleId, 'is_active' => true]);

    $this->actingAs($user)->get('/')->assertStatus(200);
});
