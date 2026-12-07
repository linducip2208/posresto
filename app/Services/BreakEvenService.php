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

    public static function compute(?int $outletId, int $year, int $month): array
    {
        $start = sprintf('%04d-%02d-01', $year, $month);
        $end = date('Y-m-t', strtotime($start));

        // --- Omzet: order completed pada bulan berjalan ---
        $orders = Order::where('order_status', 'completed')
            ->whereDate('created_at', '>=', $start)
            ->whereDate('created_at', '<=', $end)
            ->when($outletId, fn ($q) => $q->where('outlet_id', $outletId));
        $revenue = (float) (clone $orders)->sum('total_amount');
        $orderCount = (int) (clone $orders)->count();
        $qty = (float) \App\Models\OrderItem::whereHas('order', fn ($q) => $q
            ->where('order_status', 'completed')
            ->whereDate('created_at', '>=', $start)
            ->whereDate('created_at', '<=', $end)
            ->when($outletId, fn ($qq) => $qq->where('outlet_id', $outletId)))
            ->sum('quantity');

        // --- HPP: mutasi neto akun 5-1000 dari jurnal terposting ---
        $cogsQuery = DB::table('journal_entry_items as jei')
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
            ->where('a.code', '5-1000')
            ->whereDate('je.journal_date', '>=', $start)
            ->whereDate('je.journal_date', '<=', $end);
        if ($outletId) {
            $cogsQuery->where(function ($q) use ($outletId) {
                $q->where('o.outlet_id', $outletId)
                    ->orWhere('r.outlet_id', $outletId);
            });
        }
        $cogs = (float) $cogsQuery->selectRaw('COALESCE(SUM(jei.debit - jei.credit), 0) as cogs')->value('cogs');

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
