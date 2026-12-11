<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Expense;
use App\Models\JournalEntry;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\Retur;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Journal Service — auto-posting jurnal double-entry.
 * Dipanggil dari model events (Order, Payment, Expense, PurchaseOrder).
 */
class JournalService
{
    /**
     * Post journal saat order completed.
     * Debit: Piutang Usaha / Kas    Credit: Pendapatan
     *
     * KONVENSI AKUNTANSI (jangan diubah tanpa restatement):
     * - Pendapatan dicatat sebesar total_amount (= subtotal − diskon + pajak);
     *   tidak ada akun kewajiban pajak terpisah (pajak sudah termasuk).
     * - Piutang dicatat NETO setelah diskon (total − diskon) dengan debit
     *   penyeimbang ke akun Diskon Penjualan. Laba-rugi bersih tetap benar
     *   (Pendapatan − Diskon − HPP); hanya AR yang tersaji neto.
     * - HPP per item diambil dari resep AKTIF (cost_per_serving) bila produk
     *   punya resep; bila tidak, fallback ke products.cost_price. Ini yang
     *   membuat laba kotor resto benar (food cost dari BOM, bukan angka statis).
     * - Semua jurnal turunan (cancel/split/return) memakai mirror terbalik
     *   yang sama persis agar neto konsisten.
     */
    /**
     * HPP per unit: resep aktif > harga pokok produk.
     * Single source of truth = BOM; cost_price hanya fallback.
     * Public agar checkout bisa snapshot HPP saat item dibuat.
     */
    public static function resolveUnitCost(?Product $product): float
    {
        if ($product) {
            $headers = $product->relationLoaded('recipeHeaders')
                ? $product->recipeHeaders
                : $product->recipeHeaders()->get();
            $header = $headers->firstWhere('status', 'active') ?? $headers->first();
            if ($header) {
                $versions = $header->relationLoaded('versions')
                    ? $header->versions
                    : $header->versions()->latest()->get();
                $version = $versions->firstWhere('status', 'active') ?? $versions->first();
                if ($version && (float) $version->cost_per_serving > 0) {
                    return (float) $version->cost_per_serving;
                }
            }

            return (float) ($product->cost_price ?? 0);
        }

        return 0.0;
    }

    /**
     * Post journal saat order completed.
     * Debit: Piutang Usaha (= total tagihan)    Credit: Pendapatan (= total − tip)
     * Debit: HPP (snapshot resep saat jual)     Credit: Persediaan
     * Tambahan bila ada: Titipan Tip (liabilitas), Deposit Pelanggan (pelunasan).
     *
     * KONVENSI AKUNTANSI (jangan diubah tanpa restatement):
     * - Metode NETO: pendapatan dicatat sebesar total_amount dikurangi tip
     *   (tip bukan pendapatan resto). Diskon TIDAK dijurnal terpisah karena
     *   sudah neto di total — menjurnalnya lagi akan menghitung diskon 2x.
     *   Rincian diskon tetap terlacak di order_items/order.
     * - Piutang = total_amount persis (utang pelanggan yang sebenarnya),
     *   tidak pernah negatif. Order Rp 0 (gratis/diskon 100%) hanya
     *   menjurnal HPP bila ada.
     * - HPP memakai snapshot unit_cost saat item dibuat (historis benar),
     *   fallback ke resep aktif, terakhir ke harga pokok produk.
     * - Semua jurnal turunan (cancel/split/return) memakai mirror terbalik
     *   yang sama persis agar neto konsisten.
     */
    public static function postOrderRevenue(Order $order): ?JournalEntry
    {
        $arAccount = static::getAccount('1-1100', 'Piutang Usaha');
        $revenueAccount = static::getAccount('4-1000', 'Pendapatan Penjualan');
        $cogsAccount = static::getAccount('5-1000', 'HPP');
        $inventoryAccount = static::getAccount('1-1300', 'Persediaan');
        $tipAccount = static::getAccount('2-5000', 'Titipan Tip Karyawan');
        $depositAccount = static::getAccount('2-4000', 'Deposit Pelanggan');

        if (! $revenueAccount) {
            Log::warning('Journal: revenue account not found');

            return null;
        }

        $items = [];
        $totalRevenue = round((float) $order->total_amount - (float) ($order->tip_amount ?? 0), 2);
        $totalTip = round((float) ($order->tip_amount ?? 0), 2);
        $depositUsed = round((float) ($order->deposit_amount ?? 0), 2);
        $totalCOGS = 0;

        $order->loadMissing('orderItems.product.recipeHeaders.versions');
        foreach ($order->orderItems as $item) {
            $cost = (float) ($item->unit_cost ?? static::resolveUnitCost($item->product));
            $totalCOGS += round($cost * (float) $item->quantity, 2);
        }

        // Piutang = total tagihan persis (tidak pernah negatif).
        if ($arAccount && (float) $order->total_amount > 0) {
            $items[] = ['account_id' => $arAccount->id, 'debit' => (float) $order->total_amount, 'credit' => 0, 'description' => 'Piutang penjualan'];
        }

        // Pendapatan neto (di luar tip).
        if ($totalRevenue > 0) {
            $items[] = ['account_id' => $revenueAccount->id, 'debit' => 0, 'credit' => $totalRevenue, 'description' => 'Pendapatan penjualan'];
        }

        // Tip = titipan, bukan pendapatan.
        if ($totalTip > 0 && $tipAccount) {
            $items[] = ['account_id' => $tipAccount->id, 'debit' => 0, 'credit' => $totalTip, 'description' => 'Titipan tip karyawan'];
        }

        // Deposit melunasi piutang.
        if ($depositUsed > 0 && $depositAccount && $arAccount) {
            $items[] = ['account_id' => $depositAccount->id, 'debit' => $depositUsed, 'credit' => 0, 'description' => 'Pakai deposit pelanggan'];
            $items[] = ['account_id' => $arAccount->id, 'debit' => 0, 'credit' => $depositUsed, 'description' => 'Pelunasan via deposit'];
        }

        // HPP
        if ($totalCOGS > 0 && $cogsAccount && $inventoryAccount) {
            $items[] = ['account_id' => $cogsAccount->id, 'debit' => $totalCOGS, 'credit' => 0, 'description' => 'HPP penjualan'];
            $items[] = ['account_id' => $inventoryAccount->id, 'debit' => 0, 'credit' => $totalCOGS, 'description' => 'Keluar persediaan'];
        }

        if (empty($items)) {
            return null;
        }

        return static::createJournal($order->created_at, $items, 'order', $order->id, "Penjualan #{$order->order_number}");
    }

    /**
     * Reverse journal saat order dicancel.
     * Mirror persis postOrderRevenue — hanya bila jurnal aslinya ada
     * (order pending yang belum posting tidak menghasilkan jurnal hantu).
     */
    public static function reverseOrderRevenue(Order $order): ?JournalEntry
    {
        $arAccount = static::getAccount('1-1100', 'Piutang Usaha');
        $revenueAccount = static::getAccount('4-1000', 'Pendapatan Penjualan');
        $cogsAccount = static::getAccount('5-1000', 'HPP');
        $inventoryAccount = static::getAccount('1-1300', 'Persediaan');
        $tipAccount = static::getAccount('2-5000', 'Titipan Tip Karyawan');
        $depositAccount = static::getAccount('2-4000', 'Deposit Pelanggan');

        if (! $revenueAccount) {
            Log::warning('Journal reverse: revenue account not found');

            return null;
        }

        // Tanpa jurnal asli: tidak ada yang perlu dibalik (anti hantu).
        $hasOriginal = JournalEntry::where('reference_type', 'order')
            ->where('reference_id', $order->id)->exists();
        if (! $hasOriginal) {
            return null;
        }

        $items = [];
        $totalRevenue = round((float) $order->total_amount - (float) ($order->tip_amount ?? 0), 2);
        $totalTip = round((float) ($order->tip_amount ?? 0), 2);
        $depositUsed = round((float) ($order->deposit_amount ?? 0), 2);
        $totalCOGS = 0;

        $order->loadMissing('orderItems.product.recipeHeaders.versions');
        foreach ($order->orderItems as $item) {
            $cost = (float) ($item->unit_cost ?? static::resolveUnitCost($item->product));
            $totalCOGS += round($cost * (float) $item->quantity, 2);
        }

        // Reverse Piutang / Kas → credit (dulu debit)
        if ($arAccount && (float) $order->total_amount > 0) {
            $items[] = ['account_id' => $arAccount->id, 'debit' => 0, 'credit' => (float) $order->total_amount, 'description' => 'Pembatalan piutang penjualan'];
        }

        // Reverse Pendapatan → debit (dulu credit)
        if ($totalRevenue > 0) {
            $items[] = ['account_id' => $revenueAccount->id, 'debit' => $totalRevenue, 'credit' => 0, 'description' => 'Pembatalan pendapatan penjualan'];
        }

        // Reverse Titipan tip → debit (dulu credit)
        if ($totalTip > 0 && $tipAccount) {
            $items[] = ['account_id' => $tipAccount->id, 'debit' => $totalTip, 'credit' => 0, 'description' => 'Pembatalan titipan tip'];
        }

        // Reverse pakai deposit → balik (dulu Dr Deposit / Cr AR)
        if ($depositUsed > 0 && $depositAccount && $arAccount) {
            $items[] = ['account_id' => $arAccount->id, 'debit' => $depositUsed, 'credit' => 0, 'description' => 'Batal pakai deposit'];
            $items[] = ['account_id' => $depositAccount->id, 'debit' => 0, 'credit' => $depositUsed, 'description' => 'Kembali deposit pelanggan'];
        }

        // Reverse HPP → credit (dulu debit), Persediaan → debit (dulu credit)
        if ($totalCOGS > 0 && $cogsAccount && $inventoryAccount) {
            $items[] = ['account_id' => $cogsAccount->id, 'debit' => 0, 'credit' => $totalCOGS, 'description' => 'Pembatalan HPP penjualan'];
            $items[] = ['account_id' => $inventoryAccount->id, 'debit' => $totalCOGS, 'credit' => 0, 'description' => 'Kembali persediaan'];
        }

        if (empty($items)) {
            return null;
        }

        $mirror = static::createJournal(now(), $items, 'order_cancel', $order->id, "Pembatalan order #{$order->order_number}");
        if ($mirror) {
            JournalEntry::where('reference_type', 'order')
                ->where('reference_id', $order->id)
                ->where('status', '!=', 'voided')
                ->update(['status' => 'voided']);
        }

        return $mirror;
    }

    /**
     * Jurnal penyeimbang split-bill: porsi yang dipindah ke order anak
     * dibalik dari induk (mirror dari jurnal pendapatan anak).
     * Ledger induk bersih = jurnal induk awal − porsi pindah; total
     * laporan (induk baru + anak) tetap sama dengan sebelum split.
     * Idempoten per ('order_split', child_id).
     */
    public static function postOrderSplit(Order $child): ?JournalEntry
    {
        $arAccount = static::getAccount('1-1100', 'Piutang Usaha');
        $revenueAccount = static::getAccount('4-1000', 'Pendapatan Penjualan');
        $cogsAccount = static::getAccount('5-1000', 'HPP');
        $inventoryAccount = static::getAccount('1-1300', 'Persediaan');

        if (! $revenueAccount) {
            Log::warning('Journal: revenue account not found');

            return null;
        }

        $items = [];
        $totalRevenue = (float) $child->total_amount;
        $totalCOGS = 0;

        $child->loadMissing('orderItems.product.recipeHeaders.versions');
        foreach ($child->orderItems as $item) {
            $cost = (float) ($item->unit_cost ?? static::resolveUnitCost($item->product));
            $totalCOGS += round($cost * (float) $item->quantity, 2);
        }

        // Reverse dari postOrderRevenue — balik semua debit/credit.
        if ($arAccount && $totalRevenue > 0) {
            $items[] = ['account_id' => $arAccount->id, 'debit' => 0, 'credit' => $totalRevenue, 'description' => 'Split bill — pindah piutang'];
        }

        if ($totalRevenue > 0) {
            $items[] = ['account_id' => $revenueAccount->id, 'debit' => $totalRevenue, 'credit' => 0, 'description' => 'Split bill — pindah pendapatan'];
        }

        if ($totalCOGS > 0 && $cogsAccount && $inventoryAccount) {
            $items[] = ['account_id' => $cogsAccount->id, 'debit' => 0, 'credit' => $totalCOGS, 'description' => 'Split bill — pindah HPP'];
            $items[] = ['account_id' => $inventoryAccount->id, 'debit' => $totalCOGS, 'credit' => 0, 'description' => 'Split bill — pindah persediaan'];
        }

        return static::createJournal(now(), $items, 'order_split', $child->id, "Split bill #{$child->order_number} dari induk");
    }

    /**
     * Akun penerimaan sesuai metode bayar (Kas/Bank/QRIS Clearing).
     * Fallback ke Kas untuk data lama yang belum punya mapping.
     */
    protected static function paymentAccount(Payment $payment): ?Account
    {
        $mappedId = $payment->paymentMethod?->account_id;
        if ($mappedId) {
            $mapped = Account::find($mappedId);
            if ($mapped) {
                return $mapped;
            }
        }

        return static::getAccount('1-1000', 'Kas');
    }

    /**
     * Post journal saat payment diterima.
     * Debit: akun metode bayar (neto setelah kembalian)    Credit: Piutang Usaha
     */
    public static function postPaymentReceived(Payment $payment): ?JournalEntry
    {
        $receiptAccount = static::paymentAccount($payment);
        $arAccount = static::getAccount('1-1100', 'Piutang Usaha');

        if (! $receiptAccount) {
            Log::warning('Journal: receipt account not found');

            return null;
        }

        // Kembalian tunai langsung keluar lagi — yang tercatat hanya kas bersih.
        $net = round((float) $payment->amount - (float) ($payment->change_amount ?? 0), 2);

        $items = [];
        $items[] = ['account_id' => $receiptAccount->id, 'debit' => max(0, $net), 'credit' => 0, 'description' => 'Penerimaan pembayaran'];

        if ($arAccount && $net > 0) {
            $items[] = ['account_id' => $arAccount->id, 'debit' => 0, 'credit' => $net, 'description' => 'Pelunasan piutang'];
        }

        if (empty($items) || $net <= 0) {
            return null;
        }

        return static::createJournal($payment->created_at, $items, 'payment', $payment->id, "Pembayaran order #{$payment->order?->order_number}");
    }

    /**
     * Reverse journal saat payment direfund karena order dicancel.
     * Reverse dari postPaymentReceived — balik debit/credit, pakai kas NETO.
     * Dilewati bila jurnal aslinya tidak ada (anti hantu).
     */
    public static function reversePaymentReceived(Payment $payment): ?JournalEntry
    {
        $receiptAccount = static::paymentAccount($payment);
        $arAccount = static::getAccount('1-1100', 'Piutang Usaha');

        if (! $receiptAccount) {
            Log::warning('Journal reverse: receipt account not found');

            return null;
        }

        $hasOriginal = JournalEntry::where('reference_type', 'payment')
            ->where('reference_id', $payment->id)->exists();
        if (! $hasOriginal) {
            return null;
        }
        $alreadyReversed = JournalEntry::where('reference_type', 'payment_refund')
            ->where('reference_id', $payment->id)
            ->where('status', '!=', 'voided')->exists();
        if ($alreadyReversed) {
            return null;
        }

        $net = round((float) $payment->amount - (float) ($payment->change_amount ?? 0), 2);
        if ($net <= 0) {
            return null;
        }

        $items = [];
        $items[] = ['account_id' => $receiptAccount->id, 'debit' => 0, 'credit' => $net, 'description' => 'Refund pembayaran'];

        if ($arAccount) {
            $items[] = ['account_id' => $arAccount->id, 'debit' => $net, 'credit' => 0, 'description' => 'Kembali piutang'];
        }

        $mirror = static::createJournal(now(), $items, 'payment_refund', $payment->id, "Refund pembayaran order #{$payment->order?->order_number}");
        if ($mirror) {
            JournalEntry::where('reference_type', 'payment')
                ->where('reference_id', $payment->id)
                ->where('status', '!=', 'voided')
                ->update(['status' => 'voided']);
        }

        return $mirror;
    }

    /**
     * Post journal saat expense dibuat.
     * Debit: Beban    Credit: Kas
     * Idempoten per ('expense', id) — aman dipanggil ulang.
     */
    public static function postExpense(Expense $expense): ?JournalEntry
    {
        $existing = JournalEntry::where('reference_type', 'expense')->where('reference_id', $expense->id)->exists();
        if ($existing || (float) $expense->amount <= 0) {
            return null;
        }

        $categoryMap = [
            'operasional' => '5-2000', 'utilities' => '5-3000', 'sewa' => '5-4000',
            'gaji' => '5-5000', 'marketing' => '5-6000', 'maintenance' => '5-7000',
            'listrik' => '5-3000', 'air' => '5-3000', 'internet' => '5-3000', 'gas' => '5-3000',
            'perawatan' => '5-7000', 'transportasi' => '5-2000', 'peralatan' => '5-7000',
            'administrasi' => '5-2000',
            'lainnya' => '5-8000',
        ];

        $expenseCode = $categoryMap[$expense->category] ?? '5-8000';
        $expenseAccount = Account::where('code', $expenseCode)->first();
        if (! $expenseAccount) {
            $expenseAccount = static::getAccount('5-2000', 'Beban Operasional');
        }
        $cashAccount = static::getAccount('1-1000', 'Kas');

        if (! $expenseAccount || ! $cashAccount) {
            Log::warning('Journal: expense/cash account not found');

            return null;
        }

        $items = [
            ['account_id' => $expenseAccount->id, 'debit' => $expense->amount, 'credit' => 0, 'description' => $expense->description ?? 'Beban '.$expense->category],
            ['account_id' => $cashAccount->id, 'debit' => 0, 'credit' => $expense->amount, 'description' => 'Pembayaran beban'],
        ];

        return static::createJournal($expense->expense_date, $items, 'expense', $expense->id, "Beban: {$expense->description}");
    }

    /**
     * Balik jurnal expense (ubah/hapus): mirror persis dengan nilai lama,
     * lalu tandai jurnal asli void agar boleh diposting ulang.
     * Idempoten per ('expense_reverse', id).
     */
    public static function reverseExpense(Expense $expense, ?array $old = null): ?JournalEntry
    {
        $old = $old ?? $expense->getOriginal();
        $amount = (float) ($old['amount'] ?? $expense->amount);
        if ($amount <= 0) {
            return null;
        }
        $existing = JournalEntry::where('reference_type', 'expense_reverse')->where('reference_id', $expense->id)->exists();
        if ($existing) {
            return null;
        }

        $categoryMap = [
            'operasional' => '5-2000', 'utilities' => '5-3000', 'sewa' => '5-4000',
            'gaji' => '5-5000', 'marketing' => '5-6000', 'maintenance' => '5-7000',
            'listrik' => '5-3000', 'air' => '5-3000', 'internet' => '5-3000', 'gas' => '5-3000',
            'perawatan' => '5-7000', 'transportasi' => '5-2000', 'peralatan' => '5-7000',
            'administrasi' => '5-2000',
            'lainnya' => '5-8000',
        ];
        $expenseCode = $categoryMap[$old['category'] ?? $expense->category] ?? '5-8000';
        $expenseAccount = Account::where('code', $expenseCode)->first()
            ?? static::getAccount('5-2000', 'Beban Operasional');
        $cashAccount = static::getAccount('1-1000', 'Kas');

        if (! $expenseAccount || ! $cashAccount) {
            return null;
        }

        $reversed = static::createJournal(now(), [
            ['account_id' => $expenseAccount->id, 'debit' => 0, 'credit' => $amount, 'description' => 'Koreksi beban: '.($old['description'] ?? '')],
            ['account_id' => $cashAccount->id, 'debit' => $amount, 'credit' => 0, 'description' => 'Kembali kas koreksi beban'],
        ], 'expense_reverse', $expense->id, "Koreksi beban #{$expense->id}");

        if ($reversed) {
            JournalEntry::where('reference_type', 'expense')
                ->where('reference_id', $expense->id)
                ->where('status', '!=', 'voided')
                ->update(['status' => 'voided']);
        }

        return $reversed;
    }

    /**
     * Post journal saat retur penjualan (customer return) selesai.
     * Reverse pendapatan & HPP sesuai nilai retur.
     */
    public static function postSalesReturn(Retur $retur): ?JournalEntry
    {
        $revenueAccount = static::getAccount('4-1000', 'Pendapatan Penjualan');
        $cogsAccount = static::getAccount('5-1000', 'HPP');
        $inventoryAccount = static::getAccount('1-1300', 'Persediaan');
        $arAccount = static::getAccount('1-1100', 'Piutang Usaha');

        if (! $revenueAccount) {
            Log::warning('Journal: revenue account not found');

            return null;
        }

        $totalRefund = $retur->total_amount;
        $totalCOGS = 0;

        $retur->loadMissing(['returnItems.product.recipeHeaders.versions', 'returnItems.orderItem', 'order.orderItems']);
        $orderCosts = [];
        if ($retur->order) {
            foreach ($retur->order->orderItems as $oi) {
                // Snapshot historis (tetap benar walau resep berubah kemudian).
                if (! isset($orderCosts[(int) $oi->product_id]) || (float) ($oi->unit_cost ?? 0) > 0) {
                    $orderCosts[(int) $oi->product_id] = (float) ($oi->unit_cost ?? 0);
                }
            }
        }
        foreach ($retur->returnItems as $item) {
            $unitCost = (float) ($item->orderItem->unit_cost ?? 0);
            if ($unitCost <= 0) {
                $unitCost = (float) ($orderCosts[(int) $item->product_id] ?? 0);
            }
            if ($unitCost <= 0) {
                $unitCost = static::resolveUnitCost($item->product);
            }
            $totalCOGS += round($unitCost * (float) $item->quantity, 2);
        }

        $items = [
            ['account_id' => $revenueAccount->id, 'debit' => $totalRefund, 'credit' => 0, 'description' => 'Retur penjualan'],
        ];

        if ($arAccount && $totalRefund > 0) {
            $items[] = ['account_id' => $arAccount->id, 'debit' => 0, 'credit' => $totalRefund, 'description' => 'Pengembalian piutang / refund'];
        }

        if ($totalCOGS > 0 && $cogsAccount && $inventoryAccount) {
            $items[] = ['account_id' => $cogsAccount->id, 'debit' => 0, 'credit' => $totalCOGS, 'description' => 'Pembatalan HPP retur'];
            $items[] = ['account_id' => $inventoryAccount->id, 'debit' => $totalCOGS, 'credit' => 0, 'description' => 'Kembali persediaan retur'];
        }

        return static::createJournal(now(), $items, 'return', $retur->id, "Retur #{$retur->return_number}");
    }

    /**
     * Reklasifikasi refund parsial: jurnal retur mengkredit AR, padahal
     * pelanggan sudah membayar. Pindahkan kredit ke akun metode bayar asli
     * (Kas/Bank/QRIS) agar kas & piutang tidak dobel.
     */
    public static function postReturnSettlement(Retur $retur, Payment $payment): ?JournalEntry
    {
        $arAccount = static::getAccount('1-1100', 'Piutang Usaha');
        $receiptAccount = static::paymentAccount($payment);
        $amount = round((float) $retur->total_amount, 2);

        if (! $arAccount || ! $receiptAccount || $amount <= 0) {
            return null;
        }

        return static::createJournal(now(), [
            ['account_id' => $arAccount->id, 'debit' => $amount, 'credit' => 0, 'description' => 'Reklasifikasi refund retur'],
            ['account_id' => $receiptAccount->id, 'debit' => 0, 'credit' => $amount, 'description' => 'Refund via '.$receiptAccount->name],
        ], 'return_settlement', $retur->id, "Refund retur #{$retur->return_number}");
    }

    /**
     * Post journal saat deposit pelanggan dipakai manual (di luar order).
     * Untuk pemakaian via checkout, jurnalnya sudah termasuk postOrderRevenue
     * (satu paket, idempoten) — jangan panggil ganda.
     * Debit: Deposit Pelanggan    Credit: Piutang Usaha
     */
    public static function postDepositUse(\App\Models\CustomerDeposit $log): ?JournalEntry
    {
        $depositAccount = static::getAccount('2-4000', 'Deposit Pelanggan');
        $arAccount = static::getAccount('1-1100', 'Piutang Usaha');

        if (! $depositAccount || ! $arAccount || (float) $log->amount <= 0) {
            return null;
        }

        return static::createJournal($log->created_at ?? now(), [
            ['account_id' => $depositAccount->id, 'debit' => (float) $log->amount, 'credit' => 0, 'description' => 'Pakai deposit pelanggan'],
            ['account_id' => $arAccount->id, 'debit' => 0, 'credit' => (float) $log->amount, 'description' => 'Pelunasan via deposit'],
        ], 'customer_deposit', $log->id, "Pakai deposit #{$log->id}");
    }

    /**
     * Post journal saat topup deposit (uang titipan masuk).
     * Debit: Kas    Credit: Deposit Pelanggan
     */
    public static function postDepositTopup(\App\Models\CustomerDeposit $log): ?JournalEntry
    {
        $cashAccount = static::getAccount('1-1000', 'Kas');
        $depositAccount = static::getAccount('2-4000', 'Deposit Pelanggan');

        if (! $cashAccount || ! $depositAccount || (float) $log->amount <= 0) {
            return null;
        }

        return static::createJournal($log->created_at ?? now(), [
            ['account_id' => $cashAccount->id, 'debit' => (float) $log->amount, 'credit' => 0, 'description' => 'Terima titipan deposit'],
            ['account_id' => $depositAccount->id, 'debit' => 0, 'credit' => (float) $log->amount, 'description' => 'Hutang deposit pelanggan'],
        ], 'customer_deposit', $log->id, "Topup deposit #{$log->id}");
    }

    /**
     * Post journal saat deposit di-refund tunai.
     * Debit: Deposit Pelanggan    Credit: Kas
     */
    public static function postDepositRefund(\App\Models\CustomerDeposit $log): ?JournalEntry
    {
        $cashAccount = static::getAccount('1-1000', 'Kas');
        $depositAccount = static::getAccount('2-4000', 'Deposit Pelanggan');

        if (! $cashAccount || ! $depositAccount || (float) $log->amount <= 0) {
            return null;
        }

        return static::createJournal($log->created_at ?? now(), [
            ['account_id' => $depositAccount->id, 'debit' => (float) $log->amount, 'credit' => 0, 'description' => 'Refund deposit pelanggan'],
            ['account_id' => $cashAccount->id, 'debit' => 0, 'credit' => (float) $log->amount, 'description' => 'Kas keluar refund deposit'],
        ], 'customer_deposit', $log->id, "Refund deposit #{$log->id}");
    }

    /**
     * Post journal saat PO diterima.
     * Debit: Persediaan    Credit: Hutang Usaha
     */
    public static function postPOReceived(PurchaseOrder $po): ?JournalEntry
    {
        $inventoryAccount = static::getAccount('1-1300', 'Persediaan');
        $apAccount = static::getAccount('2-1000', 'Hutang Usaha');

        if (! $inventoryAccount || ! $apAccount) {
            Log::warning('Journal: inventory/ap account not found');

            return null;
        }

        $items = [
            ['account_id' => $inventoryAccount->id, 'debit' => $po->total_amount, 'credit' => 0, 'description' => 'Penerimaan barang PO'],
            ['account_id' => $apAccount->id, 'debit' => 0, 'credit' => $po->total_amount, 'description' => 'Hutang supplier'],
        ];

        return static::createJournal(now(), $items, 'purchase_order', $po->id, "PO #{$po->po_number}");
    }

    /**
     * Create a journal entry with items.
     *
     * Concurrency-safe: nomor dihitung dari MAX (bukan count) di dalam
     * transaksi dengan SELECT ... FOR UPDATE, plus retry saat tetap
     * terjadi duplicate-key (dua request lolos bersamaan). Idempoten
     * per (reference_type, reference_id) agar retry order tidak dobel.
     * Error DB/ketidakseimbangan dilempar (rollback transaksi pemanggil);
     * hanya akun hilang / nominal nol yang return null (ter-log).
     */
    protected static function createJournal($date, array $items, string $refType, int $refId, string $desc): ?JournalEntry
    {
        $totalDebit = collect($items)->sum('debit');
        $totalCredit = collect($items)->sum('credit');

        if (abs($totalDebit - $totalCredit) > 0.01) {
            Log::error("Journal unbalanced (bug): debit={$totalDebit} credit={$totalCredit} ref={$refType}#{$refId}");
            throw new \LogicException("Jurnal tidak seimbang: debit {$totalDebit} vs kredit {$totalCredit}.");
        }

        if ($totalDebit == 0 && $totalCredit == 0) {
            return null;
        }

        // Idempotency: jangan posting dua kali untuk referensi yang sama.
        // Jurnal yang sudah void TIDAK dihitung (boleh diposting ulang,
        // mis. koreksi expense) — void = pembatalan eksplisit.
        $existing = JournalEntry::where('reference_type', $refType)
            ->where('reference_id', $refId)
            ->where('status', '!=', 'voided')
            ->first();
        if ($existing) {
            return $existing;
        }

        $maxAttempts = 5;

        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            try {
                return DB::transaction(function () use ($date, $items, $refType, $refId, $desc) {
                    // Double-check idempotency di dalam transaksi (anti-race).
                    $existing = JournalEntry::where('reference_type', $refType)
                        ->where('reference_id', $refId)
                        ->where('status', '!=', 'voided')
                        ->lockForUpdate()
                        ->first();
                    if ($existing) {
                        return $existing;
                    }

                    $journal = JournalEntry::create([
                        'journal_number' => JournalEntry::generateNextNumber(withLock: true),
                        'journal_date' => $date,
                        'reference_type' => $refType,
                        'reference_id' => $refId,
                        'description' => $desc,
                        'status' => 'posted',
                        'posted_at' => now(),
                    ]);

                    foreach ($items as $item) {
                        $journal->items()->create($item);
                    }

                    return $journal;
                });
            } catch (\Illuminate\Database\QueryException $e) {
                if (JournalEntry::isDuplicateKeyException($e) && $attempt < $maxAttempts) {
                    Log::warning("Journal duplicate number, retry {$attempt}/{$maxAttempts} for {$refType}#{$refId}");
                    usleep(50000 * $attempt); // backoff 50ms, 100ms, ...

                    continue;
                }

                Log::error('Journal create failed: '.$e->getMessage());

                throw $e;
            } catch (\Throwable $e) {
                Log::error('Journal create failed: '.$e->getMessage());

                throw $e;
            }
        }

        return null;
    }

    /**
     * Get or create a standard account by code.
     */
    protected static function getAccount(string $code, string $name): ?Account
    {
        $account = Account::where('code', $code)->first();
        if (! $account) {
            $typeMap = [
                '1-' => 'asset', '2-' => 'liability', '3-' => 'equity',
                '4-' => 'revenue', '5-' => 'expense', '6-' => 'cogs',
            ];
            $prefix = substr($code, 0, 2);
            $type = $typeMap[$prefix] ?? 'expense';
            $normal = in_array($type, ['asset', 'expense', 'cogs']) ? 'debit' : 'credit';

            $account = Account::create([
                'code' => $code,
                'name' => $name,
                'type' => $type,
                'normal_balance' => $normal,
                'active' => true,
            ]);
        }

        return $account;
    }

    /**
     * Seed default Chart of Accounts.
     */
    public static function seedDefaultCOA(): void
    {
        $accounts = [
            // Aset (1-)
            ['1-1000', 'Kas', 'asset'],
            ['1-1010', 'Bank', 'asset'],
            ['1-1020', 'QRIS Clearing', 'asset'],
            ['1-1100', 'Piutang Usaha', 'asset'],
            ['1-1200', 'Piutang Karyawan', 'asset'],
            ['1-1300', 'Persediaan', 'asset'],
            ['1-2000', 'Peralatan', 'asset'],
            ['1-3000', 'Akumulasi Penyusutan', 'asset'],

            // Liabilitas (2-)
            ['2-1000', 'Hutang Usaha', 'liability'],
            ['2-2000', 'Hutang Bank', 'liability'],
            ['2-3000', 'Pendapatan Diterima Dimuka', 'liability'],
            ['2-4000', 'Deposit Pelanggan', 'liability'],
            ['2-5000', 'Titipan Tip Karyawan', 'liability'],

            // Ekuitas (3-)
            ['3-1000', 'Modal Pemilik', 'equity'],
            ['3-2000', 'Prive', 'equity'],
            ['3-3000', 'Laba Ditahan', 'equity'],

            // Pendapatan (4-)
            ['4-1000', 'Pendapatan Penjualan', 'revenue'],
            ['4-1100', 'Diskon Penjualan', 'revenue'],
            ['4-2000', 'Pendapatan Lain-lain', 'revenue'],

            // Beban (5-)
            ['5-1000', 'HPP', 'cogs'],
            ['5-2000', 'Beban Operasional', 'expense'],
            ['5-3000', 'Beban Listrik & Air', 'expense'],
            ['5-4000', 'Beban Sewa', 'expense'],
            ['5-5000', 'Beban Gaji', 'expense'],
            ['5-6000', 'Beban Marketing', 'expense'],
            ['5-7000', 'Beban Perbaikan', 'expense'],
            ['5-8000', 'Beban Lain-lain', 'expense'],
            ['5-9000', 'Beban Penyusutan', 'expense'],
        ];

        foreach ($accounts as [$code, $name, $type]) {
            $normal = in_array($type, ['asset', 'expense', 'cogs']) ? 'debit' : 'credit';
            Account::firstOrCreate(
                ['code' => $code],
                ['name' => $name, 'type' => $type, 'normal_balance' => $normal, 'active' => true]
            );
        }
    }
}
