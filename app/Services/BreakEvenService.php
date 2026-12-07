<?php

namespace App\Services;

use App\Models\Expense;
use App\Models\Order;
use Illuminate\Support\Facades\DB;

/**
 * Titik impas (BEP) restoran per outlet per bulan.
 *
 *   Biaya tetap    = pengeluaran kategori sewa/gaji/utilities
 *                    (termasuk yang diposting otomatis dari biaya rutin).
 *   Biaya variabel = HPP dari jurnal (akun 5-1000, referensi order/split/
 *                    retur/cancel yang terposting) + pengeluaran kategori lain.
 *   BEP (Rp)      = biaya tetap / rasio margin kontribusi.
 *   BEP (porsi)   = BEP (Rp) / harga jual rata-rata per porsi.
 *
 * Semua angka diambil dari database (jurnal + order + expense),
 * tanpa hardcode.
 */
class BreakEvenService
{
    public const FIXED_CATEGORIES = ['sewa', 'gaji', 'utilities'];

    /**
     * Mutasi neto sekumpulan akun jurnal pada satu basis:
     * journal_date + outlet dari order/retur terkait. Dengan mirror
     * (cancel/split/retur), angka sudah neto sendiri — tidak perlu
     * pengecualian status order.
     */
    protected static function journalNet(array $codes, ?int $outletId, string $start, string $end, string $direction = 'credit'): float
    {
        $q = DB::table('journal_entry_items as jei')
            ->join('journal_entries as je', 'je.id', '=', 'jei.journal_entry_id')
            ->join('accounts as a', 'a.id', '=', 'jei.account_id')
            ->leftJoin('orders as o', function ($j) {
                $j->on('o.id', '=', 'je.reference_id')
                    ->whereIn('je.reference_type', ['order', 'order_split', 'order_cancel']);
            })
            ->leftJoin('returns as r', function ($j) {
                $j->on('r.id', '=', 'je.reference_id')
                    ->where('je.reference_type', 'return');
            })
            ->where('je.status', 'posted')
            ->whereIn('a.code', $codes)
            ->whereDate('je.journal_date', '>=', $start)
            ->whereDate('je.journal_date', '<=', $end);
        if ($outletId) {
            $q->where(function ($qq) use ($outletId) {
                $qq->where('o.outlet_id', $outletId)
                    ->orWhere('r.outlet_id', $outletId);
            });
        }
        $expr = $direction === 'credit' ? 'COALESCE(SUM(jei.credit - jei.debit), 0)' : 'COALESCE(SUM(jei.debit - jei.credit), 0)';

        return (float) $q->selectRaw("{$expr} as net")->value('net');
    }

    public static function compute(?int $outletId, int $year, int $month): array
    {
        $start = sprintf('%04d-%02d-01', $year, $month);
        $end = date('Y-m-t', strtotime($start));

        // --- Omzet: neto akun pendapatan (4-1000 + kontra 4-1100 historis) ---
        // Basis jurnal (journal_date), konsisten dengan HPP.
        $revenue = round(static::journalNet(['4-1000', '4-1100'], $outletId, $start, $end, 'credit'), 2);
        $cogs = round(static::journalNet(['5-1000'], $outletId, $start, $end, 'debit'), 2);

        // Terjual & jumlah order tetap dari transaksi (untuk BEP porsi).
        $orders = Order::where('order_status', 'completed')
            ->whereDate('created_at', '>=', $start)
            ->whereDate('created_at', '<=', $end)
            ->when($outletId, fn ($q) => $q->where('outlet_id', $outletId));
        $orderCount = (int) (clone $orders)->count();
        $qty = (float) \App\Models\OrderItem::whereHas('order', fn ($q) => $q
            ->where('order_status', 'completed')
            ->whereDate('created_at', '>=', $start)
            ->whereDate('created_at', '<=', $end)
            ->when($outletId, fn ($qq) => $qq->where('outlet_id', $outletId)))
            ->sum('quantity');

        // --- Biaya: tetap (sewa/gaji/utilities) vs variabel (sisanya) ---
        $expenses = Expense::whereDate('expense_date', '>=', $start)
            ->whereDate('expense_date', '<=', $end)
            ->when($outletId, fn ($q) => $q->where('outlet_id', $outletId));
        $fixed = (float) (clone $expenses)->whereIn('category', self::FIXED_CATEGORIES)->sum('amount');
        $variableExp = (float) (clone $expenses)->whereNotIn('category', self::FIXED_CATEGORIES)->sum('amount');
        $fixedDetail = (clone $expenses)->whereIn('category', self::FIXED_CATEGORIES)
            ->selectRaw('category, COALESCE(SUM(amount),0) as total')
            ->groupBy('category')->pluck('total', 'category')->toArray();

        $variable = $cogs + $variableExp;
        $contribution = $revenue - $variable;
        $cmRatio = $revenue > 0 ? $contribution / $revenue : 0;
        $bepRupiah = $cmRatio > 0 ? $fixed / $cmRatio : null;
        $avgPrice = $qty > 0 ? $revenue / $qty : 0;
        $bepUnits = ($bepRupiah !== null && $avgPrice > 0) ? $bepRupiah / $avgPrice : null;
        $progress = ($bepRupiah && $bepRupiah > 0) ? min(100, $revenue / $bepRupiah * 100) : ($revenue > 0 && $fixed == 0 ? 100 : 0);

        return [
            'outlet_id' => $outletId,
            'year' => $year,
            'month' => $month,
            'period' => date('F Y', strtotime($start)),
            'revenue' => round($revenue, 2),
            'cogs' => round($cogs, 2),
            'variable_expenses' => round($variableExp, 2),
            'variable_total' => round($variable, 2),
            'fixed_total' => round($fixed, 2),
            'fixed_detail' => $fixedDetail,
            'contribution' => round($contribution, 2),
            'cm_ratio' => round($cmRatio * 100, 2),
            'bep_rupiah' => $bepRupiah === null ? null : round($bepRupiah, 2),
            'avg_price' => round($avgPrice, 2),
            'bep_units' => $bepUnits === null ? null : (int) ceil($bepUnits),
            'sold_units' => (int) $qty,
            'order_count' => $orderCount,
            'progress' => round($progress, 1),
            'achieved' => $bepRupiah !== null && $revenue >= $bepRupiah,
            'shortage' => $bepRupiah === null ? null : round(max(0, $bepRupiah - $revenue), 2),
        ];
    }
}
