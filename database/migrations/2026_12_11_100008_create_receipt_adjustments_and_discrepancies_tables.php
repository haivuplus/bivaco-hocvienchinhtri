<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('receipt_adjustments', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->foreignId('original_receipt_id')->constrained('stock_receipts')->restrictOnDelete();
            $table->foreignId('unit_id')->constrained('units')->restrictOnDelete();
            $table->string('adjustment_type', 30);
            $table->text('reason');
            $table->string('status', 30)->default('pending');
            $table->boolean('has_discrepancy')->default(false);
            $table->decimal('total_inventory_value_delta', 18, 2)->default(0);
            $table->decimal('total_cogs_delta', 18, 2)->default(0);
            $table->unsignedInteger('affected_issue_count')->default(0);
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('approval_note')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at'], 'idx_adjustments_status_created');
            $table->index(['original_receipt_id', 'status'], 'idx_adjustments_receipt_status');
        });

        Schema::create('receipt_adjustment_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('receipt_adjustment_id')->constrained('receipt_adjustments')->cascadeOnDelete();
            $table->foreignId('stock_receipt_item_id')->constrained('stock_receipt_items')->restrictOnDelete();
            $table->foreignId('item_id')->constrained('items')->restrictOnDelete();
            $table->decimal('old_qty', 15, 3);
            $table->decimal('new_qty', 15, 3);
            $table->decimal('qty_delta', 15, 3);
            $table->decimal('issued_qty_snapshot', 15, 3)->default(0);
            $table->decimal('lot_remaining_snapshot', 15, 3)->default(0);
            $table->decimal('applied_stock_qty_delta', 15, 3)->default(0);
            $table->decimal('shortage_discrepancy_qty', 15, 3)->default(0);
            $table->decimal('old_unit_price', 18, 4);
            $table->decimal('new_unit_price', 18, 4);
            $table->decimal('price_delta', 18, 4);
            $table->decimal('inventory_value_delta', 18, 2)->default(0);
            $table->decimal('cogs_value_delta', 18, 2)->default(0);
            $table->timestamps();

            $table->index('receipt_adjustment_id', 'idx_adj_items_adjustment');
        });

        Schema::create('receipt_adjustment_issue_impacts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('receipt_adjustment_id');
            $table->unsignedBigInteger('receipt_adjustment_item_id');
            $table->unsignedBigInteger('stock_issue_id');
            $table->unsignedBigInteger('stock_issue_allocation_id')->nullable();
            $table->decimal('affected_qty', 15, 3);
            $table->decimal('old_unit_cost', 18, 4);
            $table->decimal('new_unit_cost', 18, 4);
            $table->decimal('cogs_delta', 18, 2);
            $table->timestamps();

            $table->foreign('receipt_adjustment_id', 'fk_adj_impacts_adj')
                ->references('id')->on('receipt_adjustments')->cascadeOnDelete();
            $table->foreign('receipt_adjustment_item_id', 'fk_adj_impacts_adj_item')
                ->references('id')->on('receipt_adjustment_items')->cascadeOnDelete();
            $table->foreign('stock_issue_id', 'fk_adj_impacts_issue')
                ->references('id')->on('stock_issues')->restrictOnDelete();
            $table->foreign('stock_issue_allocation_id', 'fk_adj_impacts_alloc')
                ->references('id')->on('stock_issue_allocations')->nullOnDelete();

            $table->index(['receipt_adjustment_id', 'stock_issue_id'], 'idx_adj_impacts_adj_issue');
            $table->index('stock_issue_id', 'idx_adj_impacts_issue');
        });

        Schema::create('inventory_discrepancies', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->unsignedBigInteger('receipt_adjustment_id');
            $table->unsignedBigInteger('receipt_adjustment_item_id');
            $table->unsignedBigInteger('original_receipt_id');
            $table->unsignedBigInteger('stock_receipt_item_id');
            $table->unsignedBigInteger('unit_id');
            $table->unsignedBigInteger('item_id');
            $table->decimal('shortage_qty', 15, 3);
            $table->decimal('unit_cost', 18, 4);
            $table->decimal('shortage_value', 18, 2);
            $table->string('status', 30)->default('pending');
            $table->string('resolution_type', 40)->nullable();
            $table->text('resolution_note')->nullable();
            $table->string('related_voucher_code', 40)->nullable();
            $table->unsignedBigInteger('resolved_by')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->foreign('receipt_adjustment_id', 'fk_disc_adj')
                ->references('id')->on('receipt_adjustments')->restrictOnDelete();
            $table->foreign('receipt_adjustment_item_id', 'fk_disc_adj_item')
                ->references('id')->on('receipt_adjustment_items')->restrictOnDelete();
            $table->foreign('original_receipt_id', 'fk_disc_orig_receipt')
                ->references('id')->on('stock_receipts')->restrictOnDelete();
            $table->foreign('stock_receipt_item_id', 'fk_disc_receipt_item')
                ->references('id')->on('stock_receipt_items')->restrictOnDelete();
            $table->foreign('unit_id', 'fk_disc_unit')
                ->references('id')->on('units')->restrictOnDelete();
            $table->foreign('item_id', 'fk_disc_item')
                ->references('id')->on('items')->restrictOnDelete();
            $table->foreign('resolved_by', 'fk_disc_resolved_by')
                ->references('id')->on('users')->nullOnDelete();

            $table->index(['status', 'unit_id'], 'idx_discrepancies_status_unit');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_discrepancies');
        Schema::dropIfExists('receipt_adjustment_issue_impacts');
        Schema::dropIfExists('receipt_adjustment_items');
        Schema::dropIfExists('receipt_adjustments');
    }
};
