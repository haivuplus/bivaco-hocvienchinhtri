<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('unit_item_stocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
            $table->foreignId('item_id')->constrained('items')->cascadeOnDelete();
            $table->decimal('on_hand_qty', 15, 3)->default(0);
            $table->decimal('total_value', 18, 2)->default(0);
            $table->decimal('avg_unit_cost', 18, 4)->default(0);
            $table->timestamp('last_movement_at')->nullable();
            $table->timestamps();

            $table->unique(['unit_id', 'item_id'], 'uq_unit_item_stocks');
            $table->index(['item_id', 'on_hand_qty'], 'idx_stocks_item_qty');
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('unit_id')->constrained('units')->restrictOnDelete();
            $table->foreignId('item_id')->constrained('items')->restrictOnDelete();
            $table->date('movement_date');
            $table->string('movement_type', 40);
            $table->string('reference_type', 100);
            $table->unsignedBigInteger('reference_id');
            $table->string('reference_code', 40);
            $table->foreignId('stock_receipt_item_id')->nullable()->constrained('stock_receipt_items')->nullOnDelete();
            $table->decimal('qty_change', 15, 3);
            $table->decimal('unit_cost', 18, 4)->default(0);
            $table->decimal('value_change', 18, 2)->default(0);
            $table->decimal('balance_qty_after', 15, 3)->default(0);
            $table->decimal('balance_value_after', 18, 2)->default(0);
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['unit_id', 'item_id', 'movement_date', 'id'], 'idx_movements_ledger');
            $table->index(['reference_type', 'reference_id'], 'idx_movements_reference');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('unit_item_stocks');
    }
};
