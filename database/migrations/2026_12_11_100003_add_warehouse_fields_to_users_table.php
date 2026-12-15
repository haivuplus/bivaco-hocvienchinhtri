<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 80)->nullable()->unique()->after('name');
            $table->foreignId('role_id')->nullable()->after('password')->constrained('roles')->nullOnDelete();
            $table->foreignId('unit_id')->nullable()->after('role_id')->constrained('units')->nullOnDelete();
            $table->boolean('is_active')->default(true)->after('unit_id');
            $table->timestamp('expires_at')->nullable()->after('is_active');

            $table->index(['unit_id', 'is_active'], 'idx_users_unit_active');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['role_id']);
            $table->dropForeign(['unit_id']);
            $table->dropIndex('idx_users_unit_active');
            $table->dropUnique(['username']);
            $table->dropColumn(['username', 'role_id', 'unit_id', 'is_active', 'expires_at']);
        });
    }
};
