<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 150)->unique();
            $table->string('slug', 160)->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('units', function (Blueprint $table) {
            $table->foreignId('department_id')->nullable()->after('unit_group_id')->constrained('departments')->nullOnDelete();
            $table->index('department_id', 'idx_units_department_id');
        });
    }

    public function down(): void
    {
        Schema::table('units', function (Blueprint $table) {
            $table->dropForeign(['department_id']);
            $table->dropIndex('idx_units_department_id');
            $table->dropColumn('department_id');
        });

        Schema::dropIfExists('departments');
    }
};
