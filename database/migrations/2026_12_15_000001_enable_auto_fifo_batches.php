<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Auto FIFO/FEFO:
 * - semua bahan baku baru/eksisting dilacak per batch secara default,
 * - ledger ingredient_movements menyimpan biaya per batch yang dikonsumsi,
 * - stok eksisting tanpa batch dibuatkan batch OPENING agar FIFO langsung jalan.
 *
 * Forward-only + idempoten; aman dijalankan berulang.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ingredient_movements', function (Blueprint $table) {
            if (! Schema::hasColumn('ingredient_movements', 'unit_cost')) {
                $table->decimal('unit_cost', 15, 2)->nullable()->after('ingredient_batch_id');
            }
            if (! Schema::hasColumn('ingredient_movements', 'total_cost')) {
                $table->decimal('total_cost', 15, 2)->nullable()->after('unit_cost');
            }
        });

        // Aktifkan pelacakan batch + valuasi FIFO untuk semua bahan baku.
        DB::table('raw_materials')->update([
            'track_batch' => true,
            'track_expiry' => true,
            'valuation_method' => 'fifo',
        ]);

        $now = now();
        $materials = DB::table('raw_materials')
            ->where('current_stock', '>', 0)
            ->orderBy('id')
            ->get(['id', 'outlet_id', 'code', 'current_stock', 'cost_per_unit', 'track_expiry', 'deleted_at']);

        foreach ($materials as $material) {
            $hasBatch = DB::table('ingredient_batches')
                ->where('raw_material_id', $material->id)
                ->exists();
            if ($hasBatch) {
                continue;
            }

            $qty = (float) $material->current_stock;
            $cost = (float) ($material->cost_per_unit ?? 0);
            $batchId = DB::table('ingredient_batches')->insertGetId([
                'raw_material_id' => $material->id,
                'outlet_id' => $material->outlet_id,
                'batch_number' => 'OPEN-'.now()->format('Ymd').'-'.$material->id,
                'quantity_received' => $qty,
                'quantity_remaining' => $qty,
                'unit_cost' => $cost,
                'received_date' => now()->toDateString(),
                'expiry_date' => null,
                'status' => 'available',
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('ingredient_movements')->insert([
                'raw_material_id' => $material->id,
                'outlet_id' => $material->outlet_id,
                'ingredient_batch_id' => $batchId,
                'unit_cost' => $cost,
                'total_cost' => round($qty * $cost, 2),
                'type' => 'opening',
                'quantity' => $qty,
                'balance_after' => $qty,
                'reference_type' => 'opening',
                'reference_id' => null,
                'notes' => 'Saldo awal migrasi batch FIFO/FEFO',
                'created_by' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('ingredient_movements', function (Blueprint $table) {
            if (Schema::hasColumn('ingredient_movements', 'total_cost')) {
                $table->dropColumn('total_cost');
            }
            if (Schema::hasColumn('ingredient_movements', 'unit_cost')) {
                $table->dropColumn('unit_cost');
            }
        });
    }
};
