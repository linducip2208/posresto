<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\Concerns\ShopApi;
use App\Http\Controllers\Controller;
use App\Models\Retur;
use App\Models\ReturnItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReturController extends Controller
{
    use ShopApi;

    public function index(Request $request): JsonResponse
    {
        if ($deny = $this->denyGroup($request, 'transaksi')) {
            return $deny;
        }
        $request->validate([
            'status' => 'nullable|string|max:30',
            'outlet_id' => 'nullable|integer|exists:outlets,id',
            'per_page' => 'nullable|integer|min:1',
        ]);

        $query = Retur::with(['order', 'outlet', 'user', 'returnItems.product'])
            ->whereIn('outlet_id', $this->outletIds($request))
            ->latest();
        foreach (['status', 'outlet_id'] as $f) {
            if ($request->filled($f)) {
                $query->where($f, $request->input($f));
            }
        }

        return $this->envelope($query->paginate($this->perPage($request)));
    }

    public function show(Request $request, Retur $retur): JsonResponse
    {
        if ($deny = $this->denyGroup($request, 'transaksi')) {
            return $deny;
        }
        if (! in_array((int) $retur->outlet_id, $this->outletIds($request), true)) {
            return response()->json(['message' => 'Akses ditolak untuk outlet ini.'], 403);
        }

        return response()->json(['data' => $retur->load(['order', 'outlet', 'user', 'returnItems.product'])]);
    }

    public function store(Request $request): JsonResponse
    {
        if ($deny = $this->denyGroup($request, 'transaksi', 'create')) {
            return $deny;
        }
        $data = $request->validate([
            'order_id' => 'required|integer|exists:orders,id',
            'reason' => 'required|string|max:1000',
            'notes' => 'nullable|string|max:1000',
            'items' => 'required|array|min:1|max:200',
            'items.*.product_id' => 'required|integer|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1|max:100000',
            'items.*.unit_price' => 'nullable|numeric|min:0',
        ]);

        $order = \App\Models\Order::findOrFail($data['order_id']);
        if (! in_array((int) $order->outlet_id, $this->outletIds($request), true)) {
            return response()->json(['message' => 'Akses ditolak untuk outlet ini.'], 403);
        }

        $retur = DB::transaction(function () use ($data, $order, $request) {
            $lockedOrder = \App\Models\Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            \App\Models\OrderItem::where('order_id', $lockedOrder->id)->lockForUpdate()->get();

            Retur::assertCumulativeQty($lockedOrder, collect($data['items'])->map(fn ($i) => [
                'product_id' => (int) $i['product_id'],
                'quantity' => (int) $i['quantity'],
            ])->all());

            // Harga SELALU dari baris order server (abaikan unit_price client).
            $total = 0;
            $priced = [];
            foreach ($data['items'] as $i) {
                $line = \App\Models\OrderItem::where('order_id', $lockedOrder->id)
                    ->where('product_id', $i['product_id'])->orderBy('id')->first();
                if (! $line) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'items' => 'Produk #'.$i['product_id'].' tidak ada di order ini.',
                    ]);
                }
                $price = (float) $line->unit_price;
                $priced[] = ['product_id' => $i['product_id'], 'quantity' => $i['quantity'], 'price' => $price];
                $total += $price * $i['quantity'];
            }
            $retur = Retur::create([
                'order_id' => $lockedOrder->id,
                'outlet_id' => $lockedOrder->outlet_id,
                'user_id' => $request->user()->id,
                'type' => 'customer_return',
                'total_amount' => $total,
                'reason' => $data['reason'],
                'status' => 'pending',
                'notes' => $data['notes'] ?? null,
            ]);
            foreach ($priced as $i) {
                ReturnItem::create([
                    'return_id' => $retur->id,
                    'product_id' => $i['product_id'],
                    'quantity' => $i['quantity'],
                    'unit_price' => $i['price'],
                    'subtotal' => $i['price'] * $i['quantity'],
                ]);
            }

            return $retur;
        });

        return response()->json(['data' => $retur->load('returnItems')], 201);
    }

    /**
     * Setujui retur — set status completed; event model otomatis
     * mengembalikan stok + movement + refund pembayaran (idempoten).
     */
    public function approve(Request $request, Retur $retur): JsonResponse
    {
        if ($deny = $this->denyGroup($request, 'transaksi', 'edit')) {
            return $deny;
        }
        if (! in_array((int) $retur->outlet_id, $this->outletIds($request), true)) {
            return response()->json(['message' => 'Akses ditolak untuk outlet ini.'], 403);
        }

        $result = DB::transaction(function () use ($retur) {
            $locked = Retur::whereKey($retur->id)->lockForUpdate()->firstOrFail();
            if ($locked->status === 'completed') {
                return ['data' => $locked, 'duplicate' => true];
            }
            if ($locked->status !== 'pending') {
                throw ValidationException::withMessages(['status' => 'Hanya retur pending yang bisa disetujui.']);
            }
            $locked->update(['status' => 'completed']);

            return ['data' => $locked->fresh()->load('returnItems')];
        });

        if (! empty($result['duplicate'])) {
            return response()->json(['data' => $result['data'], 'message' => 'Retur sudah selesai sebelumnya.']);
        }

        return response()->json(['data' => $result['data']]);
    }

    /** Tolak retur: pending → rejected (terminal, tanpa efek stok/jurnal). */
    public function reject(Request $request, Retur $retur): JsonResponse
    {
        if ($deny = $this->denyGroup($request, 'transaksi', 'edit')) {
            return $deny;
        }
        if (! in_array((int) $retur->outlet_id, $this->outletIds($request), true)) {
            return response()->json(['message' => 'Akses ditolak untuk outlet ini.'], 403);
        }
        if ($retur->status === 'rejected') {
            return response()->json(['data' => $retur, 'message' => 'Retur sudah ditolak sebelumnya.']);
        }
        if ($retur->status !== 'pending') {
            return response()->json(['message' => 'Hanya retur pending yang bisa ditolak.'], 422);
        }

        $retur->update(['status' => 'rejected']);

        return response()->json(['data' => $retur->fresh()->load('returnItems')]);
    }
}
