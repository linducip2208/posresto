<?php

namespace App\Console\Commands;

use App\Services\PayrollService;
use Illuminate\Console\Command;

/**
 * Generate draft payroll bulanan (gaji pokok + tunjangan + komisi −
 * potongan telat − potongan lain). Owner me-finalize via UI;
 * saat finalize, Expense gaji diposting otomatis.
 */
class GeneratePayroll extends Command
{
    protected $signature = 'pos:generate-payroll
        {--month= : Bulan target format YYYY-MM (default bulan berjalan)}';

    protected $description = 'Generate draft payroll bulanan per outlet.';

    public function handle(): int
    {
        $month = $this->option('month') ?: now()->format('Y-m');
        if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
            $this->error('Format --month harus YYYY-MM.');

            return self::FAILURE;
        }
        [$year, $mon] = array_map('intval', explode('-', $month));

        $total = ['created' => 0, 'updated' => 0];
        foreach (\App\Models\Outlet::where('active', true)->pluck('id') as $outletId) {
            $r = PayrollService::generate((int) $outletId, $year, $mon);
            $total['created'] += $r['created'];
            $total['updated'] += $r['updated'];
        }

        $this->info("Payroll {$month}: {$total['created']} dibuat, {$total['updated']} diperbarui.");

        return self::SUCCESS;
    }
}
