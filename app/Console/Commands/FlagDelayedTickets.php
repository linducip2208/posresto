<?php

namespace App\Console\Commands;

use App\Services\KitchenService;
use Illuminate\Console\Command;

class FlagDelayedTickets extends Command
{
    protected $signature = 'kds:flag-delayed {--sla=15 : Menit batas sebelum tiket dianggap terlambat}';

    protected $description = 'Tandai tiket dapur aktif yang melewati SLA sebagai terlambat';

    public function handle(): int
    {
        $sla = max(1, (int) $this->option('sla'));
        $total = 0;
        foreach (\App\Models\Outlet::where('active', true)->pluck('id') as $outletId) {
            $total += KitchenService::flagDelayed((int) $outletId, $sla);
        }
        $this->info("Tiket ditandai terlambat: {$total} (SLA {$sla} mnt).");

        return self::SUCCESS;
    }
}
