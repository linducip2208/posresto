<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tautkan kombo ke produk jual (is_combo) agar bisa di-checkout normal.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('menu_combos', function (Blueprint $table) {
            if (! Schema::hasColumn('menu_combos', 'product_id')) {
                $table->foreignId('product_id')->nullable()->after('outlet_id')->constrained()->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('menu_combos', function (Blueprint $table) {
            if (Schema::hasColumn('menu_combos', 'product_id')) {
                try {
                    $table->dropForeign(['product_id']);
                } catch (\Throwable) {
                }
                $table->dropColumn('product_id');
            }
        });
    }
};
