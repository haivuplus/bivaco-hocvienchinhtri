<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_issues', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->foreignId('unit_id')->constrained('units')->restrictOnDelete();
            $table->date('issue_date');
            $table->string('reason', 40);
            $table->foreignId('destination_unit_id')->nullable()->constrained('units')->nullOnDelete();
            $table->string('source_doc_no', 100)->nullable();
            $table->string('costing_method', 30)->default('fifo');
            $table->text('note')->nullable();
            $table->decimal('total_cogs_amount', 18, 2)->default(0);
            $table->decimal('cogs_adjustment_amount', 18, 2)->default(0);
            $table->string('status', 30)->default('active');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('cancelled_at')->nullable();
            $table->text('cancel_reason')->nullable();
            $table->timestamps();

            $table->index(['unit_id', 'issue_date'], 'idx_issues_unit_date');
            $table->index(['status', 'issue_date'], 'idx_issues_status_date');
        });

        Schema::table('stock_receipts', function (Blueprint $table) {
            $table->foreign('source_issue_id', 'fk_receipts_source_issue')
                ->references('id')
                ->on('stock_issues')
                ->nullOnDelete();
        });

        Schema::create('stock_issue_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_issue_id')->constrained('stock_issues')->cascadeOnDelete();
            $table->foreignId('item_id')->constrained('items')->restrictOnDelete();
            $table->decimal('requested_qty', 15, 3);
            $table->foreignId('requested_receipt_item_id')->nullable()->constrained('stock_receipt_items')->nullOnDelete();
            $table->decimal('avg_unit_cost', 18, 4)->default(0);
            $table->decimal('total_amount', 18, 2)->default(0);
            $table->decimal('cogs_adjustment_amount', 18, 2)->default(0);
            $table->timestamps();

            $table->index(['stock_issue_id', 'item_id'], 'idx_issue_items_issue_item');
        });

        Schema::create('stock_issue_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_issue_id')->constrained('stock_issues')->cascadeOnDelete();
            $table->foreignId('stock_issue_item_id')->constrained('stock_issue_items')->cascadeOnDelete();
            $table->foreignId('stock_receipt_item_id')->nullable()->constrained('stock_receipt_items')->restrictOnDelete();
            $table->foreignId('item_id')->constrained('items')->restrictOnDelete();
            $table->decimal('qty', 15, 3);
            $table->decimal('unit_price', 18, 4);
            $table->decimal('amount', 18, 2);
            $table->decimal('cogs_adjustment_amount', 18, 2)->default(0);
            $table->timestamps();

            $table->index('stock_receipt_item_id', 'idx_allocations_receipt_item');
            $table->index(['stock_issue_id', 'item_id'], 'idx_allocations_issue_item');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_issue_allocations');
        Schema::dropIfExists('stock_issue_items');
        Schema::table('stock_receipts', function (Blueprint $table) {
            $table->dropForeign('fk_receipts_source_issue');
        });
        Schema::dropIfExists('stock_issues');
    }
};
