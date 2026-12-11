<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\CustomerDeposit;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Retur;
use App\Models\ReturnItem;
use App\Models\Shift;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Fitur POS P2: refund parsial, shift open/close, deposit.
 */
class PosExtraController extends Controller
{
    /** Refund parsial per item → Retur + restore stok via Retur::applyReturn. */
    public function refund(Request $request, Order $order): JsonResponse
    {
        $request->validate([
            'items' => 'required|array|min:1|max:200',
            'items.*.order_item_id' => 'required|exists:order_items,id',
            'items.*.quantity' => 'required|integer|min:1',
            'reason' => 'nullable|string|max:1000',
        ]);

        $user = $request->user();
        if (! $user->hasPermission('*') && ! in_array((int) $order->outlet_id, $user->getAccessibleOutletIds(), true)) {
            return response()->json(['message' => 'Tidak ada akses.'], 403);
        }
        if (! $user->can('delete', $order)) {
            return response()->json(['message' => 'Butuh izin hapus-transaksi untuk refund.'], 403);
        }

        $retur = DB::transaction(function () use ($request, $order, $user) {
            // Kunci item order agar dua refund bersamaan tidak over-refund.
            $order->loadMissing(['orderItems' => fn ($q) => $q->lockForUpdate()]);
            $map = $order->orderItems->keyBy('id');

            // Validasi kumulatif di dalam transaksi terkunci.
            Retur::assertCumulativeQty($order, collect($request->items)->map(function ($row) use ($map) {
                $item = $map->get($row['order_item_id']);

                return [
                    'product_id' => $item ? (int) $item->product_id : 0,
                    'quantity' => (int) $row['quantity'],
                ];
            })->toArray());

            $r = Retur::create([
                'order_id' => $order->id,
                'outlet_id' => $order->outlet_id,
                'user_id' => $user->id,
                'type' => 'customer_return',
                'total_amount' => 0,
                'reason' => $request->reason ?? 'Refund parsial POS',
                'status' => 'pending',
            ]);

            $refundTotal = 0.0;
            foreach ($request->items as $row) {
                $item = $map->get($row['order_item_id']);
                $qty = (int) $row['quantity'];
                if (! $item || $qty < 1 || $qty > $item->quantity) {
                    throw ValidationException::withMessages(['items' => 'Qty refund tidak valid.']);
                }
                $amount = Retur::refundableAmount($order, $item, $qty);
                $refundTotal += $amount;
                ReturnItem::create([
                    'return_id' => $r->id,
                    'product_id' => $item->product_id,
                    'product_variant_id' => $item->product_variant_id,
                    'order_item_id' => $item->id,
                    'quantity' => $qty,
                    'unit_price' => round($amount / max(1, $qty), 2),
                ]);
            }

            // Total eksak (anti drift pembulatan), lalu applyReturn menangani
            // stok, jurnal, dan cash-out tunai sekali.
            $r->update(['total_amount' => round($refundTotal, 2)]);
            $r->update(['status' => 'completed']);
            $r->refresh();

            return $r;
        });

        return response()->json(['data' => $retur->load('returnItems')], 201);
    }

    /** Buka shift kasir. */
    public function openShift(Request $request): JsonResponse
    {
        $request->validate([
            'outlet_id' => 'required|exists:outlets,id',
            'starting_cash' => 'required|numeric|min:0|max:1000000000',
            'notes' => 'nullable|string|max:1000',
        ]);

        $user = $request->user();
        if (! $user->hasPermission('*') && ! in_array((int) $request->outlet_id, $user->getAccessibleOutletIds(), true)) {
            return response()->json(['message' => 'Anda tidak memiliki akses ke outlet ini.'], 403);
        }

        $shift = \Illuminate\Support\Facades\DB::transaction(function () use ($request) {
            $exists = Shift::where('outlet_id', $request->outlet_id)->where('status', 'open')->lockForUpdate()->exists();
            if ($exists) {
                throw \Illuminate\Validation\ValidationException::withMessages(['outlet_id' => 'Masih ada shift terbuka di outlet ini.']);
            }

            return Shift::create([
                'outlet_id' => $request->outlet_id,
                'user_id' => $request->user()->id,
                'started_at' => now(),
                'starting_cash' => $request->starting_cash,
                'status' => 'open',
                'notes' => $request->notes,
            ]);
        });

        return response()->json(['data' => $shift], 201);
    }

    /** Tutup shift: hitung kas harapan vs aktual. */
    public function closeShift(Request $request, Shift $shift): JsonResponse
    {
        $request->validate(['ending_cash' => 'required|numeric|min:0|max:1000000000']);

        $user = $request->user();
        if (! $user->hasPermission('*') && ! in_array((int) $shift->outlet_id, $user->getAccessibleOutletIds(), true)) {
            return response()->json(['message' => 'Anda tidak memiliki akses ke outlet ini.'], 403);
        }

        if ($shift->status !== 'open') {
            return response()->json(['message' => 'Shift sudah ditutup.'], 422);
        }

        $shift = \Illuminate\Support\Facades\DB::transaction(function () use ($request, $shift) {
            $locked = Shift::whereKey($shift->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'open') {
                throw \Illuminate\Validation\ValidationException::withMessages(['shift' => 'Shift sudah ditutup.']);
            }
            $cashIn = (float) $locked->cashDrawerTransactions()->where('type', 'cash_in')->sum('amount');
            $cashOut = (float) $locked->cashDrawerTransactions()->where('type', 'cash_out')->sum('amount');
            // Kas fisik laci = pembayaran via metode offline/tunai saja.
            // QRIS/transfer (online) tidak masuk laci sehingga dikecualikan.
            // Kembalian tunai sudah keluar laci lagi → kurangi.
            $orderCash = (float) Payment::whereHas('order', fn ($q) => $q->where('outlet_id', $locked->outlet_id)
                ->whereBetween('created_at', [$locked->started_at, now()]))
                // Hanya tunai yang masuk laci. Debit/kartu bertipe 'offline'
                // tidak boleh ikut; mapping akun Kas (1-1000) jadi acuan utama.
                ->whereHas('paymentMethod', function ($q) {
                    $q->where(function ($w) {
                        $w->whereHas('account', fn ($a) => $a->where('code', '1-1000'))
                            ->orWhere(function ($x) {
                                $x->whereNull('account_id')
                                    ->where(function ($y) {
                                        $y->where('code', 'like', '%CASH%')
                                            ->orWhere('code', 'like', '%TUNAI%')
                                            ->orWhere('name', 'like', '%tunai%')
                                            ->orWhere('name', 'like', '%cash%');
                                    });
                            });
                    });
                })
                ->selectRaw('COALESCE(SUM(amount),0) - COALESCE(SUM(change_amount),0) as net')->value('net');
            $expected = (float) $locked->starting_cash + $cashIn + $orderCash - $cashOut;

            $locked->update([
                'ended_at' => now(),
                'ending_cash' => $request->ending_cash,
                'expected_cash' => $expected,
                'difference' => (float) $request->ending_cash - $expected,
                'status' => 'closed',
            ]);

            return $locked->fresh();
        });

        return response()->json(['data' => $shift]);
    }

    /** Topup / pakai deposit pelanggan (hutang-piutang sederhana). */
    public function deposit(Request $request, Customer $customer): JsonResponse
    {
        $request->validate([
            'outlet_id' => 'required|exists:outlets,id',
            'type' => 'required|in:topup,deduct,refund,use',
            'amount' => 'required|numeric|min:1|max:1000000000',
            'notes' => 'nullable|string|max:1000',
        ]);
        // Alias lama 'use' dipetakan ke 'deduct' (enum DB hanya topup|deduct|refund).
        $type = $request->input('type') === 'use' ? 'deduct' : $request->input('type');

        $user = $request->user();
        if (! $user->hasPermission('*') && ! in_array((int) $request->outlet_id, $user->getAccessibleOutletIds(), true)) {
            return response()->json(['message' => 'Anda tidak memiliki akses ke outlet ini.'], 403);
        }

        $amount = (float) $request->amount;
        $type = $request->input('type') === 'use' ? 'deduct' : $request->input('type');

        $log = \Illuminate\Support\Facades\DB::transaction(function () use ($request, $customer, $amount, $user, $type) {
            $locked = Customer::whereKey($customer->id)->lockForUpdate()->firstOrFail();
            if ($type === 'topup') {
                $locked->increment('deposit_balance', $amount);
            } elseif ($type === 'deduct') {
                if ((float) $locked->deposit_balance < $amount) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['amount' => 'Saldo deposit kurang.']);
                }
                $locked->decrement('deposit_balance', $amount);
            } else {
                $locked->increment('deposit_balance', $amount);
            }

            $log = CustomerDeposit::create([
                'customer_id' => $locked->id,
                'outlet_id' => $request->outlet_id,
                'user_id' => $user->id,
                'type' => $type,
                'amount' => $amount,
                'balance_after' => $locked->fresh()->deposit_balance,
                'reference' => 'pos_manual',
                'notes' => $request->notes,
            ]);

            // Jurnal menyusul record agar idempoten per record.
            if ($type === 'topup') {
                \App\Services\JournalService::postDepositTopup($log->fresh());
            } elseif ($type === 'deduct') {
                \App\Services\JournalService::postDepositUse($log->fresh(), null);
            } else {
                \App\Services\JournalService::postDepositRefund($log->fresh());
            }

            return $log;
        });

        return response()->json(['data' => $log], 201);
    }
}
