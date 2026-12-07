<?php

namespace App\Console\Commands;

use App\Models\Expense;
use App\Models\RecurringExpense;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Posting biaya tetap bulanan (gaji, sewa, listrik/air, dll) menjadi
 * Expense pada tanggal 1 bulan berjalan. Idempotent: referensi
 * RUTIN-YYYYMM-outlet-id dicek dulu sehingga aman dijalankan ulang.
 *
 * Tanpa ini, laba rugi bulanan hanya berisi biaya variabel dan
 * terlihat lebih besar dari seharusnya.
 */
class PostRecurringExpenses extends Command
{
    protected $signature = 'pos:post-recurring-expenses
        {--month= : Bulan target format YYYY-MM (default bulan berjalan)}
        {--date= : Tanggal expense format YYYY-MM-DD (default tanggal 1 bulan target)}';

    protected $description = 'Posting biaya tetap bulanan per outlet menjadi pengeluaran (untuk laba rugi).';

    public function handle(): int
    {
        $month = $this->option('month') ?: Carbon::now()->format('Y-m');
        if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
            $this->error('Format --month harus YYYY-MM.');

            return self::FAILURE;
        }
        $ym = str_replace('-', '', $month);
        $date = $this->option('date') ?: $month . '-01';
        if (substr($date, 0, 7) !== $month) {
            $this->error('--date harus berada dalam bulan --month.');

            return self::FAILURE;
        }

        $rows = RecurringExpense::withoutGlobalScopes()
            ->where('active', true)
            ->orderBy('outlet_id')
            ->get();

        if ($rows->isEmpty()) {
            $this->info('Tidak ada biaya rutin aktif.');

            return self::SUCCESS;
        }

        $posted = 0;
        $skipped = 0;
        foreach ($rows as $row) {
            $reference = "RUTIN-{$ym}-{$row->outlet_id}-{$row->id}";
            $exists = Expense::withoutGlobalScopes()->where('reference_number', $reference)->exists();
            if ($exists) {
                $skipped++;
                continue;
            }
            // Kategori gaji dilewati bila payroll bulan itu sudah diposting
            // (ref GAJI-YYYYMM-outlet-*) agar tidak dobel-hitung.
            if ($row->category === 'gaji' && Expense::withoutGlobalScopes()
                    ->where('reference_number', 'like', "GAJI-{$ym}-{$row->outlet_id}-%")->exists()) {
                $skipped++;
                continue;
            }

            DB::transaction(function () use ($row, $reference, $date, $month) {
                Expense::create([
                    'outlet_id' => $row->outlet_id,
                    'user_id' => null,
                    'category' => $row->category,
                    'amount' => $row->amount,
                    'description' => "Biaya rutin {$month}: {$row->name}",
                    'expense_date' => $date,
                    'reference_number' => $reference,
                    'notes' => $row->notes,
                ]);
            });
            $posted++;
        }

        $this->info("Biaya rutin {$month}: {$posted} diposting, {$skipped} sudah ada (dilewati).");

        return self::SUCCESS;
    }
}
