<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Kode bahan unik per outlet (bukan global) agar transfer antar outlet bisa.
 * Data existing dicek: tidak ada kode ganda antar outlet.
 */
return new class extends Migration
{
    public function up(): void
    {
        $dupes = DB::table('raw_materials')
            ->select('code', DB::raw('COUNT(DISTINCT outlet_id) as outlets'))
            ->groupBy('code')
            ->having('outlets', '>', 1)
            ->count();
        if ($dupes > 0) {
            throw new \RuntimeException('Ada kode bahan dipakai >1 outlet; rapikan dulu sebelum migrasi.');
        }

        Schema::table('raw_materials', function (Blueprint $table) {
            $table->dropUnique(['code']);
        });
        Schema::table('raw_materials', function (Blueprint $table) {
            $table->unique(['outlet_id', 'code'], 'raw_materials_outlet_code_unique');
        });
    }

    public function down(): void
    {
        Schema::table('raw_materials', function (Blueprint $table) {
            try {
                $table->dropUnique('raw_materials_outlet_code_unique');
            } catch (\Throwable) {
                // Index mungkin tidak ada (migrasi parsial) — lanjutkan.
            }
        });
        Schema::table('raw_materials', function (Blueprint $table) {
            $table->unique('code');
        });
    }
};
