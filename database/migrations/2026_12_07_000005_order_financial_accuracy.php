<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Akurasi finansial: simpan kembalian per pembayaran, ongkir per order,
 * dan HPP snapshot per item (agar jurnal historis tidak berubah saat
 * resep/harga berubah). Semua kolom nullable/default — backward compatible.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            if (! Schema::hasColumn('payments', 'change_amount')) {
                $table->decimal('change_amount', 15, 2)->default(0)->after('amount');
            }
        });

        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'delivery_fee')) {
                $table->decimal('delivery_fee', 15, 2)->default(0)->after('service_charge_amount');
            }
        });

        // Catatan: fee antar historis tidak tersimpan di DB sebelumnya
        // (hanya dihitung saat checkout), jadi tidak bisa di-backfill.
        // Mulai migrasi ini fee tersimpan di orders.delivery_fee.

        Schema::table('order_items', function (Blueprint $table) {
            if (! Schema::hasColumn('order_items', 'unit_cost')) {
                $table->decimal('unit_cost', 15, 2)->nullable()->after('unit_price');
            }
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn('unit_cost');
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('delivery_fee');
        });
        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn('change_amount');
        });
    }
};
