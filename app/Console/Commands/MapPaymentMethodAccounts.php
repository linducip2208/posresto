<?php

namespace App\Console\Commands;

use App\Models\PaymentMethod;
use App\Services\JournalService;
use Illuminate\Console\Command;

class MapPaymentMethodAccounts extends Command
{
    protected $signature = 'payment-methods:map-accounts
                            {--force : Timpa mapping yang sudah ada}';

    protected $description = 'Petakan metode pembayaran ke akun COA (Kas/Bank/QRIS) untuk jurnal yang benar';

    public function handle(): int
    {
        // Pastikan akun dasar ada (idempoten).
        JournalService::seedDefaultCOA();

        $accountIds = \App\Models\Account::whereIn('code', ['1-1000', '1-1010', '1-1020'])
            ->pluck('id', 'code');

        $updated = 0;
        $skipped = 0;

        PaymentMethod::query()->orderBy('id')->each(function (PaymentMethod $method) use ($accountIds, &$updated, &$skipped) {
            if ($method->account_id && ! $this->option('force')) {
                $skipped++;

                return;
            }

            $needle = strtolower(trim($method->code.' '.$method->name));
            $type = strtolower((string) $method->type);

            if (str_contains($needle, 'cash') || str_contains($needle, 'tunai') || str_contains($needle, 'kas')) {
                $code = '1-1000';
            } elseif ($type === 'qris' || str_contains($needle, 'qris')) {
                $code = '1-1020';
            } else {
                // Transfer, e-wallet, kartu debit/kredit, gateway → Bank.
                $code = '1-1010';
            }

            $accountId = $accountIds[$code] ?? null;
            if (! $accountId) {
                $this->warn("Akun {$code} tidak ditemukan; metode #{$method->id} dilewati.");

                return;
            }

            $method->update(['account_id' => $accountId]);
            $updated++;
            $this->line("  #{$method->id} {$method->name} ({$method->code}) → {$code}");
        });

        $this->info("Selesai: {$updated} metode dipetakan, {$skipped} sudah punya akun.");

        return self::SUCCESS;
    }
}
