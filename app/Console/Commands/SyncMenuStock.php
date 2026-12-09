<?php

namespace App\Console\Commands;

use App\Models\Outlet;
use App\Services\RecipeService;
use Illuminate\Console\Command;

/**
 * Samakan stok tampil semua menu beresep dengan porsi maksimal dari BOM.
 * Dijalankan manual + scheduler harian (pengaman bila ada jalur yang
 * mengubah stok bahan tanpa lewat sync otomatis).
 */
class SyncMenuStock extends Command
{
    protected $signature = 'menu:sync-stock {--outlet= : ID outlet (default: semua aktif)}';

    protected $description = 'Sinkron stok menu dari BOM resep';

    public function handle(): int
    {
        $query = Outlet::where('active', true);
        if ($this->option('outlet')) {
            $query->where('id', (int) $this->option('outlet'));
        }

        $total = $manual = 0;
        foreach ($query->get() as $outlet) {
            $r = RecipeService::syncOutletMenus((int) $outlet->id);
            $total += $r['synced'];
            $manual += $r['manual'];
            $this->line("Outlet {$outlet->name}: {$r['synced']} tersinkron, {$r['manual']} manual (tanpa resep).");
        }
        $this->info("Selesai: {$total} menu tersinkron, {$manual} manual.");

        return self::SUCCESS;
    }
}
