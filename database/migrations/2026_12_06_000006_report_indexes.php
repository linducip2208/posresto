<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Index komposit untuk query laporan & kasir per outlet + periode.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->index(['outlet_id', 'created_at', 'order_status'], 'orders_outlet_created_status_idx');
        });
        Schema::table('kitchen_tickets', function (Blueprint $table) {
            $table->index(['created_at'], 'kitchen_tickets_created_idx');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex('orders_outlet_created_status_idx');
        });
        Schema::table('kitchen_tickets', function (Blueprint $table) {
            $table->dropIndex('kitchen_tickets_created_idx');
        });
    }
};
