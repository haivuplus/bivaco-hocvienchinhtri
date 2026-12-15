<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_receipts', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->foreignId('unit_id')->constrained('units')->restrictOnDelete();
            $table->date('receipt_date');
            $table->string('reason', 40);
            $table->string('source_doc_type', 40);
            $table->string('source_doc_no', 100)->nullable();
            $table->unsignedBigInteger('source_issue_id')->nullable();
            $table->text('note')->nullable();
            $table->decimal('subtotal_amount', 18, 2)->default(0);
            $table->decimal('vat_amount', 18, 2)->default(0);
            $table->decimal('total_amount', 18, 2)->default(0);
            $table->string('status', 30)->default('active');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('cancelled_at')->nullable();
            $table->text('cancel_reason')->nullable();
            $table->timestamps();

            $table->index(['unit_id', 'receipt_date'], 'idx_receipts_unit_date');
            $table->index(['status', 'receipt_date'], 'idx_receipts_status_date');
            $table->index('source_issue_id', 'idx_receipts_source_issue');
        });

        Schema::create('stock_receipt_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_receipt_id')->constrained('stock_receipts')->cascadeOnDelete();
            $table->foreignId('item_id')->constrained('items')->restrictOnDelete();
            $table->decimal('original_qty', 15, 3);
            $table->decimal('effective_qty', 15, 3);
            $table->decimal('issued_qty', 15, 3)->default(0);
            $table->decimal('remaining_qty', 15, 3);
            $table->decimal('unit_price', 18, 4);
            $table->decimal('effective_unit_price', 18, 4);
            $table->decimal('vat_rate', 5, 2)->default(0);
            $table->decimal('subtotal_amount', 18, 2)->default(0);
            $table->decimal('vat_amount', 18, 2)->default(0);
            $table->decimal('total_amount', 18, 2)->default(0);
            $table->timestamps();

            $table->index(['item_id', 'remaining_qty', 'id'], 'idx_receipt_items_fifo');
            $table->index(['stock_receipt_id', 'item_id'], 'idx_receipt_items_receipt_item');
        });

        Schema::create('receipt_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_receipt_id')->constrained('stock_receipts')->cascadeOnDelete();
            $table->string('disk', 30)->default('local');
            $table->string('file_path', 255);
            $table->string('original_name', 255);
            $table->string('mime_type', 100)->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index('stock_receipt_id', 'idx_receipt_attachments_receipt');
        });

        Schema::create('receipt_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_receipt_id')->constrained('stock_receipts')->cascadeOnDelete();
            $table->string('action', 40);
            $table->foreignId('changed_by')->constrained('users')->restrictOnDelete();
            $table->text('reason')->nullable();
            $table->json('before_data')->nullable();
            $table->json('after_data')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['stock_receipt_id', 'created_at'], 'idx_receipt_histories_receipt');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('receipt_histories');
        Schema::dropIfExists('receipt_attachments');
        Schema::dropIfExists('stock_receipt_items');
        Schema::dropIfExists('stock_receipts');
    }
};
