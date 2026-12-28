<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_receipts', function (Blueprint $table) {
            $table->string('deliverer_name', 255)->nullable()->after('source_issue_id');
            $table->string('deliverer_address', 500)->nullable()->after('deliverer_name');
        });

        Schema::table('stock_issues', function (Blueprint $table) {
            $table->string('receiver_name', 255)->nullable()->after('source_doc_no');
            $table->string('receiver_address', 500)->nullable()->after('receiver_name');
        });
    }

    public function down(): void
    {
        Schema::table('stock_receipts', function (Blueprint $table) {
            $table->dropColumn(['deliverer_name', 'deliverer_address']);
        });

        Schema::table('stock_issues', function (Blueprint $table) {
            $table->dropColumn(['receiver_name', 'receiver_address']);
        });
    }
};
