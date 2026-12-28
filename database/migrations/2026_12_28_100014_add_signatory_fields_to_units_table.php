<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('units', function (Blueprint $table) {
            $table->string('storekeeper_name', 120)->nullable()->after('manager_name');
            $table->string('department_head_name', 120)->nullable()->after('storekeeper_name');
        });
    }

    public function down(): void
    {
        Schema::table('units', function (Blueprint $table) {
            $table->dropColumn(['storekeeper_name', 'department_head_name']);
        });
    }
};
