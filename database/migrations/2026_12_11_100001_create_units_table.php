<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('units', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 150);
            $table->string('type', 30)->default('warehouse');
            $table->string('manager_name', 120)->nullable();
            $table->string('costing_method', 30)->default('fifo');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['type', 'is_active'], 'idx_units_type_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('units');
    }
};
