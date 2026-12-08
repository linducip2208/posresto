<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\Concerns\ShopApi;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    use ShopApi;

    private function period(Request $request): ?JsonResponse
    {
        $request->validate([
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'outlet_id' => 'nullable|integer|exists:outlets,id',
        ]);

        $start = $request->input('start_date', now()->subDays(30)->format('Y-m-d'));
        $end = $request->input('end_date', now()->format('Y-m-d'));

        if (\Carbon\Carbon::parse($start)->diffInDays(\Carbon\Carbon::parse($end)) > 93) {
            return response()->json(['message' => 'Rentang tanggal maksimal 93 hari.'], 422);
        }

        return null;
    }

    private function scopedOrders(Request $request, string $start, string $end)
    {
        $q = Order::where('order_status', 'completed')
            ->whereBetween('created_at', [$start, $end . ' 23:59:59'])
            ->whereIn('outlet_id', $this->outletIds($request));
        if ($request->filled('outlet_id')) {
            $oid = (int) $request->outlet_id;
            if (! in_array($oid, $this->outletIds($request), true)) {
                return null;
            }
            $q->where('outlet_id', $oid);
        }

        return $q;
    }

    public function sales(Request $request): JsonResponse
    {
        if ($deny = $this->denyGroup($request, 'laporan')) {
            return $deny;
        }
        if ($err = $this->period($request)) {
            return $err;
        }
        $start = $request->input('start_date', now()->subDays(30)->format('Y-m-d'));
        $end = $request->input('end_date', now()->format('Y-m-d'));
        $orders = $this->scopedOrders($request, $start, $end);
        if ($orders === null) {
            return response()->json(['message' => 'Akses ditolak untuk outlet ini.'], 403);
        }

        $revenue = (float) (clone $orders)->sum('total_amount');
        $count = (int) (clone $orders)->count();
        $top = DB::table('order_items')
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->join('products', 'order_items.product_id', '=', 'products.id')
            ->whereNull('order_items.deleted_at')
            ->where('orders.order_status', 'completed')
            ->whereBetween('orders.created_at', [$start, $end . ' 23:59:59'])
            ->whereIn('orders.outlet_id', $this->outletIds($request))
            ->selectRaw('products.name, SUM(order_items.quantity) as qty, SUM(order_items.subtotal) as revenue')
            ->groupBy('products.id', 'products.name')
            ->orderByDesc('qty')->limit(10)->get();

        return response()->json(['data' => [
            'start_date' => $start, 'end_date' => $end,
            'revenue' => $revenue, 'transactions' => $count,
            'average' => $count > 0 ? round($revenue / $count, 2) : 0,
            'top_products' => $top,
        ]]);
    }

    public function stock(Request $request): JsonResponse
    {
        if ($deny = $this->denyGroup($request, 'laporan')) {
            return $deny;
        }
        $ids = $this->outletIds($request);
        $hasStar = $request->user()->hasPermission('*');

        // Produk pusat (outlet_id null) milik semua outlet; produk outlet
        // hanya untuk outlet yang diizinkan. Bentuk respons tetap sama.
        $prodQ = fn ($q) => $hasStar ? $q : $q->where(fn ($w) => $w->whereNull('outlet_id')->orWhereIn('outlet_id', $ids));
        $value = (float) Product::where('active', true)->tap($prodQ)->sum(DB::raw('current_stock * cost_price'));
        $low = Product::where('active', true)->tap($prodQ)->whereColumn('current_stock', '<=', 'min_stock')->count();
        $out = Product::where('active', true)->tap($prodQ)->where('current_stock', '<=', 0)->count();

        return response()->json(['data' => [
            'inventory_value' => $value,
            'low_stock' => $low,
            'out_of_stock' => $out,
            'outlet_scope' => $ids,
        ]]);
    }

    public function finance(Request $request): JsonResponse
    {
        if ($deny = $this->denyGroup($request, 'laporan')) {
            return $deny;
        }
        if ($err = $this->period($request)) {
            return $err;
        }
        $start = $request->input('start_date', now()->subDays(30)->format('Y-m-d'));
        $end = $request->input('end_date', now()->format('Y-m-d'));
        $orders = $this->scopedOrders($request, $start, $end);
        if ($orders === null) {
            return response()->json(['message' => 'Akses ditolak untuk outlet ini.'], 403);
        }

        $income = (float) (clone $orders)->sum('total_amount');
        $expense = (float) \App\Models\Expense::whereBetween('expense_date', [$start, $end])
            ->whereIn('outlet_id', $this->outletIds($request))->sum('amount');

        return response()->json(['data' => [
            'start_date' => $start, 'end_date' => $end,
            'income' => $income, 'expense' => $expense,
            'net' => $income - $expense,
        ]]);
    }

    /**
     * Ringkasan pembelian (kontrak mobile): GET /api/v1/reports/purchases
     * Agregat purchase orders per status dalam rentang (maks 93 hari).
     */
    public function purchases(Request $request): JsonResponse
    {
        if ($deny = $this->denyGroup($request, 'laporan')) {
            return $deny;
        }
        if ($err = $this->period($request)) {
            return $err;
        }
        $start = $request->input('start_date', now()->subDays(30)->format('Y-m-d'));
        $end = $request->input('end_date', now()->format('Y-m-d'));

        $q = \App\Models\PurchaseOrder::with('supplier')
            ->whereBetween('created_at', [$start, $end . ' 23:59:59'])
            ->whereIn('outlet_id', $this->outletIds($request));
        if ($request->filled('outlet_id')) {
            $oid = (int) $request->outlet_id;
            if (! in_array($oid, $this->outletIds($request), true)) {
                return response()->json(['message' => 'Akses ditolak untuk outlet ini.'], 403);
            }
            $q->where('outlet_id', $oid);
        }

        $total = (float) (clone $q)->sum('total_amount');
        $count = (int) (clone $q)->count();
        $byStatus = (clone $q)
            ->selectRaw('status, COUNT(*) as count, COALESCE(SUM(total_amount), 0) as total')
            ->groupBy('status')->get();
        $topSuppliers = (clone $q)
            ->selectRaw('supplier_id, COUNT(*) as po_count, COALESCE(SUM(total_amount), 0) as total')
            ->groupBy('supplier_id')->orderByDesc('total')->limit(5)->get()
            ->map(function ($row) {
                $row->supplier_name = \App\Models\Supplier::whereKey($row->supplier_id)->value('name');

                return $row;
            });

        return response()->json(['data' => [
            'start_date' => $start, 'end_date' => $end,
            'total_amount' => $total, 'po_count' => $count,
            'by_status' => $byStatus, 'top_suppliers' => $topSuppliers,
        ]]);
    }

    /**
     * Financial Intelligence: ringkasan P&L + BEP + target harian +
     * simulasi + kesehatan untuk satu outlet & rentang (maks 93 hari).
     * Semua angka dari database transaksi; Flutter boleh cache per jam.
     */
    public function intelligence(Request $request): JsonResponse
    {
        if ($deny = $this->denyGroup($request, 'laporan')) {
            return $deny;
        }
        if ($err = $this->period($request)) {
            return $err;
        }
        $request->validate([
            'outlet_id' => 'nullable|integer|exists:outlets,id',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date',
        ]);
        $outletId = $request->filled('outlet_id') ? (int) $request->outlet_id : null;
        if ($outletId !== null && ! in_array($outletId, $this->outletIds($request), true)) {
            return response()->json(['message' => 'Akses ditolak untuk outlet ini.'], 403);
        }
        $preset = (string) $request->input('preset', 'custom');
        if (! $request->filled('start_date')) {
            $preset = in_array($preset, ['today', 'yesterday', 'week', 'month', 'last_month', 'year'], true) ? $preset : 'month';
        }
        [$start, $end] = \App\Services\FinancialIntelligenceService::resolveRange(
            $preset, $request->input('start_date'), $request->input('end_date')
        );
        $svc = \App\Services\FinancialIntelligenceService::class;
        $s = $start->format('Y-m-d');
        $e = $end->format('Y-m-d');
        $summary = $svc::summary($outletId, $s, $e);
        $bep = $svc::bepRange($outletId, $s, $e);
        $now = now();
        $target = $svc::dailyTarget($outletId, (int) $now->format('Y'), (int) $now->format('n'));

        return response()->json(['data' => [
            'start_date' => $s, 'end_date' => $e,
            'summary' => $summary,
            'bep' => $bep,
            'simulation' => $svc::simulate((float) $bep['fixed_total'], (float) $bep['cm_ratio'] / 100),
            'daily_target' => $target,
            'health' => $svc::health($summary, $bep, $target),
        ]]);
    }

    /**
     * Titik impas (BEP) per outlet per bulan: minimal harus terjual
     * berapa agar seluruh modal (sewa, gaji, listrik/air, bahan baku,
     * gas, dll.) tertutup.
     */
    public function breakEven(Request $request): JsonResponse
    {
        if ($deny = $this->denyGroup($request, 'laporan')) {
            return $deny;
        }
        $request->validate([
            'outlet_id' => 'nullable|integer|exists:outlets,id',
            'year' => 'nullable|integer|min:2020|max:2099',
            'month' => 'nullable|integer|min:1|max:12',
        ]);
        $outletId = $request->filled('outlet_id') ? (int) $request->outlet_id : null;
        if ($outletId !== null && ! in_array($outletId, $this->outletIds($request), true)) {
            return response()->json(['message' => 'Akses ditolak untuk outlet ini.'], 403);
        }

        return response()->json(['data' => \App\Services\BreakEvenService::compute(
            $outletId,
            (int) $request->input('year', now()->format('Y')),
            (int) $request->input('month', now()->format('n'))
        )]);
    }
}
