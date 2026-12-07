<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Opname bahan baku + approval: item bisa menunjuk produk ATAU bahan.
 * Write-off masuk antre approval (status), bukan langsung memotong stok.
 * Transfer bahan dapat nomor referensi bersama untuk traceability.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_opname_items', function (Blueprint $table) {
            if (Schema::hasColumn('stock_opname_items', 'product_id')) {
                $table->unsignedBigInteger('product_id')->nullable()->change();
            }
            if (! Schema::hasColumn('stock_opname_items', 'raw_material_id')) {
                $table->foreignId('raw_material_id')->nullable()->after('product_variant_id')
                    ->constrained('raw_materials')->nullOnDelete();
            }
        });

        Schema::table('write_offs', function (Blueprint $table) {
            if (! Schema::hasColumn('write_offs', 'status')) {
                $table->string('status', 20)->default('pending')->after('reason');
            }
            if (! Schema::hasColumn('write_offs', 'approved_by')) {
                $table->foreignId('approved_by')->nullable()->after('user_id')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('write_offs', 'approved_at')) {
                $table->timestamp('approved_at')->nullable()->after('approved_by');
            }
        });

        Schema::table('ingredient_movements', function (Blueprint $table) {
            if (! Schema::hasColumn('ingredient_movements', 'reference_number')) {
                $table->string('reference_number', 60)->nullable()->after('reference_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('ingredient_movements', function (Blueprint $table) {
            if (Schema::hasColumn('ingredient_movements', 'reference_number')) {
                $table->dropColumn('reference_number');
            }
        });
        Schema::table('write_offs', function (Blueprint $table) {
            foreach (['approved_at', 'approved_by', 'status'] as $col) {
                if (Schema::hasColumn('write_offs', $col)) {
                    if (in_array($col, ['approved_by'])) {
                        $table->dropForeign(['approved_by']);
                    }
                    $table->dropColumn($col);
                }
            }
        });
        Schema::table('stock_opname_items', function (Blueprint $table) {
            if (Schema::hasColumn('stock_opname_items', 'raw_material_id')) {
                $table->dropForeign(['raw_material_id']);
                $table->dropColumn('raw_material_id');
            }
        });
    }
};
