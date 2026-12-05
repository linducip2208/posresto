<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tautkan bahan setengah-jadi ke produk beresep (sub-recipe) — forward-only.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('raw_materials', function (Blueprint $table) {
            if (! Schema::hasColumn('raw_materials', 'product_id')) {
                $table->foreignId('product_id')->nullable()->after('unit_id')->constrained()->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('raw_materials', function (Blueprint $table) {
            if (Schema::hasColumn('raw_materials', 'product_id')) {
                try {
                    $table->dropForeign(['product_id']);
                } catch (\Throwable) {
                }
                $table->dropColumn('product_id');
            }
        });
    }
};
