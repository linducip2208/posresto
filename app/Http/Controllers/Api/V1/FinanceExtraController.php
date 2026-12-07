<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\Concerns\ShopApi;
use App\Http\Controllers\Controller;
use App\Models\DiscountTemplate;
use App\Models\Installment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FinanceExtraController extends Controller
{
    use ShopApi;

    public function discounts(Request $request): JsonResponse
    {
        $request->validate(['per_page' => 'nullable|integer|min:1']);

        $query = DiscountTemplate::where('active', true)
            ->where(fn ($q) => $q->whereNull('outlet_id')->orWhereIn('outlet_id', $this->outletIds($request)))
            ->latest();

        return $this->envelope($query->paginate($this->perPage($request)));
    }

    public function installments(Request $request): JsonResponse
    {
        if ($deny = $this->denyGroup($request, 'transaksi')) {
            return $deny;
        }
        $request->validate([
            'status' => 'nullable|string|max:30',
            'outlet_id' => 'nullable|integer|exists:outlets,id',
            'per_page' => 'nullable|integer|min:1',
        ]);

        $query = Installment::with(['order.outlet', 'order.customer'])
            ->whereHas('order', fn ($q) => $q->whereIn('outlet_id', $this->outletIds($request)))
            ->latest();
        foreach (['status'] as $f) {
            if ($request->filled($f)) {
                $query->where($f, $request->input($f));
            }
        }
        if ($request->filled('outlet_id')) {
            $oid = (int) $request->outlet_id;
            if (! in_array($oid, $this->outletIds($request), true)) {
                return response()->json(['message' => 'Akses ditolak untuk outlet ini.'], 403);
            }
            $query->whereHas('order', fn ($q) => $q->where('outlet_id', $oid));
        }

        return $this->envelope($query->paginate($this->perPage($request)));
    }

    public function payInstallment(Request $request, Installment $installment): JsonResponse
    {
        if ($deny = $this->denyGroup($request, 'transaksi', 'create')) {
            return $deny;
        }
        $data = $request->validate([
            'amount' => 'required|numeric|min:1|max:1000000000',
            'payment_method_id' => 'required|integer|exists:payment_methods,id',
        ]);

        $order = $installment->order;
        if (! $order || ! in_array((int) $order->outlet_id, $this->outletIds($request), true)) {
            return response()->json(['message' => 'Akses ditolak untuk outlet ini.'], 403);
        }

        $method = \App\Models\PaymentMethod::whereKey((int) $data['payment_method_id'])->where('active', true)->first();
        if (! $method) {
            return response()->json(['message' => 'Metode pembayaran tidak valid atau nonaktif.'], 422);
        }

        $result = \Illuminate\Support\Facades\DB::transaction(function () use ($request, $installment, $order, $data, $method) {
            $locked = Installment::whereKey($installment->id)->lockForUpdate()->firstOrFail();
            if (in_array($locked->status, ['paid', 'cancelled'], true)) {
                throw \Illuminate\Validation\ValidationException::withMessages(['amount' => 'Cicilan sudah selesai/dibatalkan.']);
            }
            $paidSoFar = (float) \App\Models\Payment::where('order_id', $order->id)
                ->whereIn('status', ['success', 'confirmed', 'completed'])->sum('amount');
            $remaining = max(0, (float) $order->total_amount - $paidSoFar - (float) ($order->deposit_amount ?? 0));
            $amount = min((float) $data['amount'], $remaining);
            if ($amount <= 0) {
                throw \Illuminate\Validation\ValidationException::withMessages(['amount' => 'Order sudah lunas.']);
            }

            \App\Models\Payment::create([
                'order_id' => $order->id,
                'payment_method_id' => $method->id,
                'amount' => $amount,
                'status' => 'completed',
                'paid_at' => now(),
            ]);

            // Alokasikan ke jadwal tertua yang belum lunas.
            $left = $amount;
            $schedules = \App\Models\InstallmentSchedule::where('installment_id', $locked->id)
                ->whereIn('status', ['pending', 'overdue'])->orderBy('due_date')->lockForUpdate()->get();
            foreach ($schedules as $sch) {
                if ($left <= 0) {
                    break;
                }
                if ($left >= (float) $sch->amount) {
                    $left = round($left - (float) $sch->amount, 2);
                    $sch->update(['status' => 'paid', 'paid_at' => now()->format('Y-m-d'), 'paid_receipt_by' => $request->user()->id]);
                }
            }
            $openSchedules = \App\Models\InstallmentSchedule::where('installment_id', $locked->id)
                ->whereIn('status', ['pending', 'overdue'])->count();
            $locked->update(['status' => $openSchedules > 0 ? 'partial' : 'paid']);

            $order = \App\Services\CheckoutService::settleOrder($order->fresh());

            return [
                'installment_id' => $locked->id,
                'installment_status' => $locked->fresh()->status,
                'paid_total' => (float) $order->total_amount - (float) $order->remaining_amount,
                'remaining' => (float) $order->remaining_amount,
                'payment_status' => $order->payment_status,
            ];
        });

        return response()->json(['data' => $result]);
    }
}
