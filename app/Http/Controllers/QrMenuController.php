<?php

namespace App\Http\Controllers;

use App\Models\DiningTable;
use App\Models\MenuItemModifierGroup;
use App\Models\Outlet;
use App\Models\Product;
use App\Models\TableSession;
use App\Services\CheckoutService;
use Illuminate\Http\Request;

/**
 * QR menu publik untuk tamu (tanpa login).
 * Throttle ketat + semua harga/validasi di server.
 */
class QrMenuController extends Controller
{
    protected function resolveOutlet(string $code): Outlet
    {
        $outlet = Outlet::where('code', $code)->where('active', true)->first();
        abort_if(! $outlet, 404, 'Outlet tidak ditemukan.');

        return $outlet;
    }

    public function menu(string $outletCode, ?string $tableCode = null)
    {
        $outlet = $this->resolveOutlet($outletCode);
        $table = null;
        if ($tableCode) {
            $table = DiningTable::where('outlet_id', $outlet->id)->where('code', $tableCode)->where('active', true)->first();
            abort_if(! $table, 404, 'Meja tidak ditemukan.');
        }

        $items = Product::with(['modifierGroups.modifierGroup.options', 'channelPrices'])
            ->where('active', true)
            ->where('is_menu_item', true)
            ->where('is_sold_out', false)
            ->where(function ($q) use ($outlet) {
                $q->whereNull('outlet_id')->orWhere('outlet_id', $outlet->id);
            })
            ->orderBy('name')->take(300)->get()
            ->each(function ($p) {
                // Harga tampil = harga yang akan ditagih (channel qr > harga dasar).
                $p->display_price = $p->channelPrices->firstWhere('channel', 'qr')?->price
                    ?? $p->selling_price;
            });

        return view('qr.menu', compact('outlet', 'table', 'items'));
    }

    public function order(Request $request, string $outletCode, CheckoutService $checkout)
    {
        $outlet = $this->resolveOutlet($outletCode);
        $data = $request->validate([
            'customer_name' => 'nullable|string|max:100',
            'table_code' => 'nullable|string|max:20',
            'items' => 'required|array|min:1|max:20',
            'items.*.product_id' => 'required|integer|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1|max:20',
            'items.*.item_notes' => 'nullable|string|max:200',
            'items.*.modifiers' => 'nullable|array|max:10',
            'items.*.modifiers.*.modifier_option_id' => 'required|integer|exists:modifier_options,id',
            'items.*.modifiers.*.quantity' => 'nullable|numeric|min:1|max:10',
        ]);

        $session = null;
        $tableId = null;
        if (! empty($data['table_code'])) {
            $table = DiningTable::where('outlet_id', $outlet->id)->where('code', $data['table_code'])->first();
            if ($table) {
                $tableId = $table->id;
                $session = TableSession::where('dining_table_id', $table->id)->where('status', 'open')->latest()->first();
            }
        }

        $items = [];
        $rejected = [];
        $productMap = \App\Models\Product::whereIn('id', collect($data['items'])->map(fn ($r) => (int) $r['product_id'])->unique()->values()->all())
            ->where('active', true)
            ->where(function ($q) use ($outlet) {
                $q->whereNull('outlet_id')->orWhere('outlet_id', $outlet->id);
            })->get()->keyBy('id');
        foreach ($data['items'] as $idx => $raw) {
            $product = $productMap->get((int) $raw['product_id']);
            $reason = null;
            if (! $product) {
                $reason = 'Menu tidak tersedia di outlet ini.';
            } elseif (! $product->is_menu_item) {
                $reason = 'Bukan menu resto.';
            } elseif ($product->is_sold_out) {
                $reason = 'Menu sedang habis.';
            } elseif (\App\Models\MenuAvailability::blocksNow($product->id, $outlet->id)) {
                $reason = 'Menu tidak tersedia saat ini.';
            }
            if ($reason) {
                $rejected[] = ['index' => $idx, 'product_id' => (int) $raw['product_id'], 'reason' => $reason];
                continue;
            }
            $items[] = [
                'product_id' => $product->id,
                'quantity' => $raw['quantity'],
                'item_notes' => $raw['item_notes'] ?? null,
                'modifiers' => $raw['modifiers'] ?? [],
            ];
        }
        if (! empty($rejected)) {
            return response()->json([
                'message' => 'Beberapa menu tidak dapat dipesan.',
                'rejected' => $rejected,
            ], 422);
        }

        $staff = $outlet->users()->where('users.active', true)->first() ?? \App\Models\User::where('active', true)->first();
        abort_if(! $staff, 503, 'Belum ada staff aktif untuk outlet ini.');

        $order = $checkout->checkout([
            'outlet_id' => $outlet->id,
            'order_channel' => 'qr',
            'dining_table_id' => $tableId,
            'table_session_id' => $session?->id,
            'items' => $items,
            'payments' => [],
            'notes' => 'QR self-order'.(isset($data['customer_name']) ? ' — '.$data['customer_name'] : ''),
        ], $staff->id);

        return response()->json([
            'redirect' => \Illuminate\Support\Facades\URL::temporarySignedRoute(
                'qr.success',
                now()->addHours(6),
                ['outlet' => $outlet->code, 'order' => $order->id]
            ),
            'order_number' => $order->order_number,
            'total' => (float) $order->total_amount,
        ], 201);
    }

    public function success(\Illuminate\Http\Request $request, string $outletCode, int $orderId)
    {
        abort_unless($request->hasValidSignature(), 403, 'Tautan tidak valid atau kedaluwarsa.');
        $outlet = $this->resolveOutlet($outletCode);
        $order = \App\Models\Order::where('id', $orderId)->where('outlet_id', $outlet->id)->first();
        abort_if(! $order, 404);

        $statusUrl = \Illuminate\Support\Facades\URL::temporarySignedRoute(
            'qr.status',
            now()->addHours(6),
            ['outlet' => $outlet->code, 'order' => $order->id]
        );

        return view('qr.success', compact('outlet', 'order', 'statusUrl'));
    }

    public function status(\Illuminate\Http\Request $request, string $outletCode, int $orderId)
    {
        abort_unless($request->hasValidSignature(), 403, 'Tautan tidak valid atau kedaluwarsa.');
        $outlet = $this->resolveOutlet($outletCode);
        $order = \App\Models\Order::with('kitchenTickets')->where('id', $orderId)->where('outlet_id', $outlet->id)->first();
        abort_if(! $order, 404);

        $tickets = $order->kitchenTickets->map(fn ($t) => ['ticket' => $t->ticket_number, 'station' => $t->station?->name, 'status' => $t->status]);
        $allServed = $order->kitchenTickets->isNotEmpty() && $order->kitchenTickets->every(fn ($t) => in_array($t->status, ['served', 'cancelled'], true));

        return response()->json([
            'order_number' => $order->order_number,
            'order_status' => $order->order_status,
            'payment_status' => $order->payment_status,
            'total' => (float) $order->total_amount,
            'kitchen_ready' => $allServed,
            'tickets' => $tickets,
        ]);
    }
}
