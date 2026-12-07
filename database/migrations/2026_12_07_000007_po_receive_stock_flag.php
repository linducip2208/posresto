<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Idempotency penerimaan PO: stok hanya ditambah sekali walau
 * status disentuh ulang. Backward compatible (nullable).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_orders', function (Blueprint $table) {
            if (! Schema::hasColumn('purchase_orders', 'stock_received_at')) {
                $table->timestamp('stock_received_at')->nullable()->after('status');
            }
        });
    }

    public function down(): void
    {
        Schema::table('purchase_orders', function (Blueprint $table) {
            if (Schema::hasColumn('purchase_orders', 'stock_received_at')) {
                $table->dropColumn('stock_received_at');
            }
        });
    }
};
