<?php

namespace App\Services;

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
    public const FIXED_CATEGORIES = ['sewa', 'gaji', 'utilities', 'listrik', 'air', 'internet', 'administrasi'];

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

        // Delegasi ke Financial Intelligence Engine (matematika identik:
        // jurnal neto + order completed + expense kategori tetap). Output
        // disamakan persis (tanpa kunci start/end) demi kompatibilitas API.
        $r = \App\Services\FinancialIntelligenceService::bepRange($outletId, $start, $end);
        unset($r['start'], $r['end']);
        $r['year'] = $year;
        $r['month'] = $month;
        // Urutan kunci disamakan dengan format lama.
        $ordered = [
            'outlet_id' => $r['outlet_id'],
            'year' => $r['year'],
            'month' => $r['month'],
            'period' => date('F Y', strtotime($start)),
            'revenue' => $r['revenue'],
            'cogs' => $r['cogs'],
            'variable_expenses' => $r['variable_expenses'],
            'variable_total' => $r['variable_total'],
            'fixed_total' => $r['fixed_total'],
            'fixed_detail' => $r['fixed_detail'],
            'contribution' => $r['contribution'],
            'cm_ratio' => $r['cm_ratio'],
            'bep_rupiah' => $r['bep_rupiah'],
            'avg_price' => $r['avg_price'],
            'bep_units' => $r['bep_units'],
            'sold_units' => $r['sold_units'],
            'order_count' => $r['order_count'],
            'progress' => $r['progress'],
            'achieved' => $r['achieved'],
            'shortage' => $r['shortage'],
        ];

        return $ordered;
    }
}
