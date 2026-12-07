<?php

namespace App\Services;

use App\Models\CustomerDeposit;
use App\Models\Expense;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PayablePayment;
use App\Models\Payment;
use App\Models\Product;
use App\Models\RawMaterial;
use App\Models\ReturnItem;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Financial Intelligence Engine — satu-satunya sumber angka keuangan.
 *
 * Prinsip:
 * - Semua angka dari database transaksi (order, jurnal, expense, payment,
 *   deposit, payable, stok). Tanpa dummy, tanpa hardcoded.
 * - Periode memakai zona aplikasi (default Asia/Jakarta); timestamp
 *   tersimpan sebagai wall-time zona aplikasi sehingga batas hari WIB benar.
 * - Omzet (operasional) dan pendapatan (akuntansi/jurnal) dilaporkan
 *   berdampingan agar bisa direkonsiliasi, bukan dicampur.
 * - HPP = harga pokok yang SUDAH TERJUAL (snapshot unit_cost per item +
 *   jurnal 5-1000). Pembelian / nilai stok TIDAK dihitung sebagai HPP.
 */
class FinancialIntelligenceService
{
    public const REVENUE_CODES = ['4-1000', '4-1100'];

    public const COGS_CODES = ['5-1000'];

    public const SIM_LEVELS = [25, 50, 75, 100, 125, 150, 200];

    // ── Periode (zona aplikasi) ──────────────────────────────────────

    public static function resolveRange(?string $preset, ?string $start = null, ?string $end = null): array
    {
        $now = now();
        switch ($preset ?? 'month') {
            case 'today':
                return [$now->copy()->startOfDay(), $now->copy()->endOfDay()];
            case 'yesterday':
                $y = $now->copy()->subDay();
                return [$y->copy()->startOfDay(), $y->copy()->endOfDay()];
            case 'week':
                return [$now->copy()->startOfWeek(), $now->copy()->endOfWeek()];
            case 'last_month':
                $m = $now->copy()->subMonthNoOverflow();
                return [$m->copy()->startOfMonth(), $m->copy()->endOfMonth()];
            case 'year':
                return [$now->copy()->startOfYear(), $now->copy()->endOfYear()];
            case 'custom':
                $s = $start ? Carbon::parse($start)->startOfDay() : $now->copy()->startOfMonth();
                $e = $end ? Carbon::parse($end)->endOfDay() : $now->copy()->endOfDay();
                if ($e->lt($s)) {
                    [$s, $e] = [$e->copy()->startOfDay(), $s->copy()->endOfDay()];
                }
                return [$s, $e];
            case 'month':
            default:
                return [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()];
        }
    }

    // ── Jurnal neto (dipindah dari BreakEvenService, digeneralisasi) ──

    public static function journalNet(array $codes, ?int $outletId, string $start, string $end, string $direction = 'credit'): float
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

    // ── BEP untuk rentang arbitrer (superset BreakEvenService::compute) ─

    public static function bepRange(?int $outletId, string $start, string $end, ?string $label = null): array
    {
        $revenue = round(static::journalNet(static::REVENUE_CODES, $outletId, $start, $end, 'credit'), 2);
        $cogs = round(static::journalNet(static::COGS_CODES, $outletId, $start, $end, 'debit'), 2);

        $orders = Order::whereIn('order_status', ['completed'])
            ->whereDate('created_at', '>=', $start)
            ->whereDate('created_at', '<=', $end)
            ->when($outletId, fn ($q) => $q->where('outlet_id', $outletId));
        $orderCount = (int) (clone $orders)->count();
        $qty = (float) OrderItem::whereHas('order', fn ($q) => $q
            ->whereIn('order_status', ['completed'])
            ->whereDate('created_at', '>=', $start)
            ->whereDate('created_at', '<=', $end)
            ->when($outletId, fn ($qq) => $qq->where('outlet_id', $outletId)))
            ->sum('quantity');

        $expenses = Expense::whereDate('expense_date', '>=', $start)
            ->whereDate('expense_date', '<=', $end)
            ->when($outletId, fn ($q) => $q->where('outlet_id', $outletId));
        $fixed = (float) (clone $expenses)->whereIn('category', BreakEvenService::FIXED_CATEGORIES)->sum('amount');
        $variableExp = (float) (clone $expenses)->whereNotIn('category', BreakEvenService::FIXED_CATEGORIES)->sum('amount');
        $fixedDetail = (clone $expenses)->whereIn('category', BreakEvenService::FIXED_CATEGORIES)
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
            'start' => $start,
            'end' => $end,
            'period' => $label ?? ($start . ' s/d ' . $end),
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

    // ── Ringkasan laba rugi operasional + akuntansi ──────────────────

    public static function summary(?int $outletId, string $start, string $end): array
    {
        $orderScope = fn ($q) => $q
            ->whereDate('created_at', '>=', $start)
            ->whereDate('created_at', '<=', $end)
            ->when($outletId, fn ($qq) => $qq->where('outlet_id', $outletId));

        $sold = (clone $orderScope)(Order::query())->whereIn('order_status', ['completed', 'refunded']);
        $gross = (float) (clone $sold)->sum('subtotal');
        $discount = (float) (clone $sold)->sum('discount_amount');
        $tax = (float) (clone $sold)->sum('tax_amount');
        $service = (float) (clone $sold)->sum('service_charge_amount');
        $delivery = (float) (clone $sold)->sum('delivery_fee');
        $tip = (float) (clone $sold)->sum('tip_amount');

        $refunded = (float) (clone $orderScope)(Order::query())->where('order_status', 'refunded')->sum('total_amount');
        // Retur yang sudah diterapkan (completed) atas order yang TIDAK full-refund.
        $partial = (float) \App\Models\Retur::where('status', 'completed')
            ->whereDate('created_at', '>=', $start)->whereDate('created_at', '<=', $end)
            ->when($outletId, fn ($q) => $q->where('outlet_id', $outletId))
            ->whereNotIn('order_id', function ($q) {
                $q->select('id')->from('orders')->where('order_status', 'refunded');
            })->sum('total_amount');
        $refund = round($refunded + $partial, 2);

        $netSales = round($gross - $discount - $refund, 2);

        // Akuntansi (jurnal): pendapatan neto + HPP neto — sudah termasuk
        // mirror cancel/retur/split, jadi bisa direkonsiliasi dengan operasional.
        $revJournal = round(static::journalNet(static::REVENUE_CODES, $outletId, $start, $end, 'credit'), 2);
        $cogs = round(static::journalNet(static::COGS_CODES, $outletId, $start, $end, 'debit'), 2);

        $expenses = Expense::whereDate('expense_date', '>=', $start)
            ->whereDate('expense_date', '<=', $end)
            ->when($outletId, fn ($q) => $q->where('outlet_id', $outletId));
        $fixed = (float) (clone $expenses)->whereIn('category', BreakEvenService::FIXED_CATEGORIES)->sum('amount');
        $variableExp = (float) (clone $expenses)->whereNotIn('category', BreakEvenService::FIXED_CATEGORIES)->sum('amount');
        $opex = round($fixed + $variableExp, 2);

        $grossProfit = round($revJournal - $cogs, 2);
        $opProfit = round($grossProfit - $opex, 2);

        // Kas: masuk dari pembayaran sukses (neto kembalian) + topup deposit;
        // keluar dari beban + pembayaran hutang supplier (via PO outlet).
        $payQ = Payment::where('status', 'success')
            ->whereDate('paid_at', '>=', $start)->whereDate('paid_at', '<=', $end)
            ->whereHas('order', fn ($q) => $q->when($outletId, fn ($qq) => $qq->where('outlet_id', $outletId)));
        $cashInPay = (float) (clone $payQ)->sum(DB::raw('amount - change_amount'));
        $change = (float) (clone $payQ)->sum('change_amount');
        $depositIn = (float) CustomerDeposit::where('type', 'topup')
            ->whereDate('created_at', '>=', $start)->whereDate('created_at', '<=', $end)
            ->when($outletId, fn ($q) => $q->where('outlet_id', $outletId))->sum('amount');
        $supplierOut = (float) PayablePayment::whereDate('payment_date', '>=', $start)
            ->whereDate('payment_date', '<=', $end)
            ->when($outletId, fn ($q) => $q->whereHas('supplierPayable.purchaseOrder', fn ($qq) => $qq->where('outlet_id', $outletId)))
            ->sum('amount');

        $cashIn = round($cashInPay + $depositIn, 2);
        $cashOut = round($fixed + $variableExp + $supplierOut, 2);

        $inventory = static::inventoryValue($outletId);
        $orderCount = (int) (clone $sold)->count();

        return [
            'outlet_id' => $outletId, 'start' => $start, 'end' => $end,
            'gross_sales' => round($gross, 2),
            'discount_total' => round($discount, 2),
            'refund_total' => $refund,
            'net_sales' => $netSales,
            'tax_total' => round($tax, 2),
            'service_total' => round($service, 2),
            'delivery_total' => round($delivery, 2),
            'tip_total' => round($tip, 2),
            'revenue_journal' => $revJournal,
            'cogs' => $cogs,
            'gross_profit' => $grossProfit,
            'fixed_total' => round($fixed, 2),
            'variable_expenses' => round($variableExp, 2),
            'opex_total' => $opex,
            'operating_profit' => $opProfit,
            'net_profit' => $opProfit,
            'cash_in' => $cashIn,
            'cash_in_payments' => round($cashInPay, 2),
            'change_given' => round($change, 2),
            'cash_in_deposit' => round($depositIn, 2),
            'cash_out' => $cashOut,
            'cash_out_supplier' => round($supplierOut, 2),
            'cash_net' => round($cashIn - $cashOut, 2),
            'inventory_value' => $inventory['total'],
            'inventory_detail' => $inventory,
            'order_count' => $orderCount,
        ];
    }

    // ── Nilai persediaan (produk + bahan, harga pokok terakhir) ──────

    public static function inventoryValue(?int $outletId): array
    {
        $products = (float) Product::when($outletId, fn ($q) => $q->where('outlet_id', $outletId))
            ->sum(DB::raw('COALESCE(current_stock,0) * COALESCE(cost_price,0)'));
        $materials = (float) RawMaterial::when($outletId, fn ($q) => $q->where('outlet_id', $outletId))
            ->sum(DB::raw('COALESCE(current_stock,0) * COALESCE(cost_per_unit,0)'));

        return [
            'products' => round($products, 2),
            'materials' => round($materials, 2),
            'total' => round($products + $materials, 2),
        ];
    }

    // ── Simulasi BEP 25–200% (murni, tanpa DB) ────────────────────────

    public static function simulate(float $fixed, float $cmRatio): array
    {
        $bep = $cmRatio > 0 ? $fixed / $cmRatio : null;
        $rows = [];
        foreach (static::SIM_LEVELS as $pct) {
            $sales = $bep === null ? null : $bep * $pct / 100;
            $profit = $sales === null ? null : $sales * $cmRatio - $fixed;
            $rows[] = [
                'level' => $pct,
                'sales' => $sales === null ? null : round($sales, 2),
                'profit' => $profit === null ? null : round($profit, 2),
            ];
        }

        return ['fixed' => round($fixed, 2), 'cm_ratio' => round($cmRatio * 100, 2), 'bep' => $bep === null ? null : round($bep, 2), 'rows' => $rows];
    }

    // ── Target harian + proyeksi (hari operasional aktual) ────────────

    public static function dailyTarget(?int $outletId, int $year, int $month, ?Carbon $today = null): array
    {
        $today ??= now();
        $start = Carbon::create($year, $month, 1)->startOfDay();
        $end = $start->copy()->endOfMonth();
        $clampToday = $today->copy();
        if ($clampToday->lt($start)) {
            $clampToday = $start->copy();
        }
        if ($clampToday->gt($end)) {
            $clampToday = $end->copy();
        }

        $daysInMonth = (int) $start->daysInMonth;
        $elapsed = max(1, (int) $clampToday->format('j'));

        $mtdRevenue = round(static::journalNet(static::REVENUE_CODES, $outletId, $start->format('Y-m-d'), $clampToday->format('Y-m-d'), 'credit'), 2);
        $salesDays = (int) Order::where('order_status', 'completed')
            ->whereDate('created_at', '>=', $start->format('Y-m-d'))
            ->whereDate('created_at', '<=', $clampToday->format('Y-m-d'))
            ->when($outletId, fn ($q) => $q->where('outlet_id', $outletId))
            ->distinct()->count(DB::raw('DATE(created_at)'));

        $todayRevenue = round(static::journalNet(static::REVENUE_CODES, $outletId, $clampToday->format('Y-m-d'), $clampToday->format('Y-m-d'), 'credit'), 2);
        $mtd = static::bepRange($outletId, $start->format('Y-m-d'), $end->format('Y-m-d'), $start->format('F Y'));
        $bep = $mtd['bep_rupiah'];

        $pace = $mtdRevenue / $elapsed;
        $projected = $pace * $daysInMonth;
        $remaining = $bep === null ? null : max(0, $bep - $mtdRevenue);
        $daysLeft = max(1, $daysInMonth - (int) $clampToday->format('j') + 1);
        $requiredPerDay = $remaining === null ? null : $remaining / $daysLeft;

        $eta = null;
        if ($bep !== null && $pace > 0 && $mtdRevenue < $bep) {
            $needDays = (int) ceil(($bep - $mtdRevenue) / $pace);
            $eta = $clampToday->copy()->addDays($needDays)->format('Y-m-d');
        } elseif ($bep !== null && $mtdRevenue >= $bep) {
            $eta = $clampToday->format('Y-m-d');
        }

        return [
            'outlet_id' => $outletId, 'year' => $year, 'month' => $month,
            'days_in_month' => $daysInMonth,
            'elapsed_days' => $elapsed,
            'sales_days' => $salesDays,
            'mtd_revenue' => $mtdRevenue,
            'today_revenue' => $todayRevenue,
            'bep' => $bep,
            'remaining' => $remaining === null ? null : round($remaining, 2),
            'pace_per_day' => round($pace, 2),
            'projected_eom' => round($projected, 2),
            'required_per_day' => $requiredPerDay === null ? null : round($requiredPerDay, 2),
            'eta_date' => $eta,
            'achieved' => $mtd['achieved'],
            'progress' => $mtd['progress'],
        ];
    }

    // ── Riwayat bulanan ──────────────────────────────────────────────

    public static function history(?int $outletId, int $months = 6): array
    {
        $rows = [];
        for ($i = $months - 1; $i >= 0; $i--) {
            $m = now()->subMonthsNoOverflow($i);
            $rows[] = static::bepRange(
                $outletId,
                $m->copy()->startOfMonth()->format('Y-m-d'),
                $m->copy()->endOfMonth()->format('Y-m-d'),
                $m->format('Y-m')
            );
        }

        return $rows;
    }

    // ── Profitabilitas menu ──────────────────────────────────────────

    public static function menuProfit(?int $outletId, string $start, string $end, int $limit = 200): array
    {
        $items = OrderItem::selectRaw('product_id, SUM(quantity) as qty, SUM(subtotal) as revenue, SUM(discount_amount) as discount, SUM(COALESCE(unit_cost,0) * quantity) as cogs, SUM(CASE WHEN unit_cost IS NULL THEN 1 ELSE 0 END) as no_cost_lines')
            ->whereHas('order', fn ($q) => $q
                ->where('order_status', 'completed')
                ->whereDate('created_at', '>=', $start)
                ->whereDate('created_at', '<=', $end)
                ->when($outletId, fn ($qq) => $qq->where('outlet_id', $outletId)))
            ->groupBy('product_id')
            ->orderByDesc('revenue')
            ->limit($limit)
            ->get();

        $products = Product::whereIn('id', $items->pluck('product_id')->all())
            ->with('category')->get()->keyBy('id');
        $withRecipe = \App\Models\RecipeHeader::whereIn('product_id', $items->pluck('product_id')->all())
            ->pluck('product_id')->flip();

        $rows = [];
        foreach ($items as $it) {
            $p = $products->get($it->product_id);
            $revenue = (float) $it->revenue;
            $cogs = (float) $it->cogs;
            $margin = $revenue - $cogs;
            $foodPct = $revenue > 0 ? $cogs / $revenue * 100 : 0;
            $flags = [];
            if ($margin < 0) {
                $flags[] = 'rugi';
            }
            if ($foodPct > 40) {
                $flags[] = 'food-cost-tinggi';
            }
            if (! isset($withRecipe[$it->product_id])) {
                $flags[] = 'tanpa-resep';
            }
            if ((int) $it->no_cost_lines > 0) {
                $flags[] = 'hpp-estimasi';
            }
            $recommendation = match (true) {
                $margin < 0 => 'Harga di bawah HPP — naikkan harga atau turunkan porsi/biaya.',
                $foodPct > 40 => 'Food cost > 40% — evaluasi harga jual atau komposisi resep.',
                ! isset($withRecipe[$it->product_id]) => 'Belum ada resep — buat BOM agar HPP terpantau.',
                default => 'Sehat — pertahankan.',
            };
            $rows[] = [
                'product_id' => $it->product_id,
                'name' => $p?->name ?? ('#' . $it->product_id),
                'category' => $p?->category?->name,
                'qty' => (float) $it->qty,
                'revenue' => round($revenue, 2),
                'discount' => round((float) $it->discount, 2),
                'cogs' => round($cogs, 2),
                'margin' => round($margin, 2),
                'food_cost_pct' => round($foodPct, 1),
                'estimated' => (int) $it->no_cost_lines > 0,
                'flags' => $flags,
                'recommendation' => $recommendation,
            ];
        }

        return $rows;
    }

    // ── Kesehatan keuangan ───────────────────────────────────────────

    public static function health(array $summary, array $bep, array $target): array
    {
        $net = (float) ($summary['net_profit'] ?? 0);
        $progress = (float) ($bep['progress'] ?? 0);
        $achieved = (bool) ($bep['achieved'] ?? false);

        $status = match (true) {
            $net > 0 => 'UNTUNG',
            $achieved => 'IMPAS',
            $progress >= 70 => 'MENUJU BEP',
            default => 'RUGI',
        };

        $alerts = [];
        if ($bep['bep_rupiah'] === null) {
            $alerts[] = ['level' => 'danger', 'message' => 'BEP tidak dapat dihitung — margin kontribusi nol/negatif dengan struktur biaya saat ini.'];
        } elseif ($progress < 50) {
            $alerts[] = ['level' => 'danger', 'message' => 'Penjualan masih jauh dari target BEP (' . $progress . '%).'];
        }
        $rev = max(1, (float) ($summary['revenue_journal'] ?? 0));
        if ((float) ($summary['opex_total'] ?? 0) / $rev > 0.3 && $rev > 0) {
            $alerts[] = ['level' => 'warning', 'message' => 'Beban operasional melebihi 30% pendapatan.'];
        }
        if ((float) ($summary['cogs'] ?? 0) / $rev > 0.4 && $rev > 0) {
            $alerts[] = ['level' => 'warning', 'message' => 'HPP melebihi 40% pendapatan — periksa harga bahan & porsi.'];
        }
        if (($target['projected_eom'] ?? 0) < ($target['bep'] ?? PHP_FLOAT_MAX) && ($target['bep'] ?? null) !== null) {
            $alerts[] = ['level' => 'warning', 'message' => 'Proyeksi akhir bulan di bawah BEP (Rp ' . number_format($target['projected_eom'] ?? 0, 0, ',', '.') . ' vs Rp ' . number_format($target['bep'] ?? 0, 0, ',', '.') . ').'];
        }
        if (($target['required_per_day'] ?? 0) > ($target['pace_per_day'] ?? 0) * 1.2 && ($target['remaining'] ?? 0) > 0) {
            $alerts[] = ['level' => 'warning', 'message' => 'Target harian sisa bulan naik di atas laju saat ini — kejar Rp ' . number_format($target['required_per_day'] ?? 0, 0, ',', '.') . '/hari.'];
        }
        $lowStock = (int) RawMaterial::when($target['outlet_id'] ?? null, fn ($q, $id) => $q->where('outlet_id', $id))
            ->whereColumn('current_stock', '<=', 'min_stock')->count();
        if ($lowStock > 0) {
            $alerts[] = ['level' => 'warning', 'message' => $lowStock . ' bahan baku mencapai/minimum stok — risiko kehabisan & pemborosan darurat.'];
        }

        return ['status' => $status, 'alerts' => $alerts];
    }
}
