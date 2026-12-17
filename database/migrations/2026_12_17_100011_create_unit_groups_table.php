<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('unit_groups', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120)->unique();
            $table->string('slug', 140)->unique();
            $table->timestamps();
        });

        Schema::table('units', function (Blueprint $table) {
            $table->foreignId('unit_group_id')->nullable()->after('type')->constrained('unit_groups')->nullOnDelete();
            $table->index('unit_group_id', 'idx_units_group_id');
        });
    }

    public function down(): void
    {
        Schema::table('units', function (Blueprint $table) {
            $table->dropForeign(['unit_group_id']);
            $table->dropIndex('idx_units_group_id');
            $table->dropColumn('unit_group_id');
        });

        Schema::dropIfExists('unit_groups');
    }
};
