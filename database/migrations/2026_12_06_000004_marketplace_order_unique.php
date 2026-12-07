<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Idempotency webhook marketplace: 1 platform_order_id = 1 baris.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Bersihkan duplikat historis (simpan yang tertua) sebelum pasang unique.
        $dupes = DB::table('marketplace_orders')
            ->select('platform', 'platform_order_id', DB::raw('MIN(id) as keep_id'))
            ->whereNotNull('platform_order_id')
            ->groupBy('platform', 'platform_order_id')
            ->havingRaw('COUNT(*) > 1')
            ->get();
        foreach ($dupes as $d) {
            DB::table('marketplace_orders')
                ->where('platform', $d->platform)
                ->where('platform_order_id', $d->platform_order_id)
                ->where('id', '!=', $d->keep_id)
                ->delete();
        }

        Schema::table('marketplace_orders', function (Blueprint $table) {
            $table->unique(['platform', 'platform_order_id'], 'mp_platform_order_unique');
        });
    }

    public function down(): void
    {
        Schema::table('marketplace_orders', function (Blueprint $table) {
            $table->dropUnique('mp_platform_order_unique');
        });
    }
};
