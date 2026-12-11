<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\SystemSetting;
use App\Scopes\OutletScope;
use App\Services\CheckoutService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    /**
     * Token harus punya ability 'pos-access' atau role lama.
     * Return response 403 atau null jika lolos. Kompatibel token lama [role].
     */
    protected function ensurePosAbility(Request $request): ?JsonResponse
    {
        $user = $request->user();
        $token = $user->currentAccessToken();
        if (! $token) {
            return null; // sesi web / guard lain
        }
        if ($token->can('pos-access') || ($user->role && $token->can($user->role))) {
            return null;
        }

        return response()->json(['message' => 'Token tidak memiliki akses POS. Login ulang di aplikasi kasir.'], 403);
    }

    public function store(Request $request, CheckoutService $checkout): JsonResponse
    {
        if ($denied = $this->ensurePosAbility($request)) {
            return $denied;
        }
        // Normalisasi alias kontrak mobile (Flutter) SEBELUM validasi:
        // - table_id -> dining_table_id, table_number -> dining_table_id (lookup)
        // - modifiers.*.modifier_id -> modifiers.*.modifier_option_id
        // - items.*.note / kitchen_note -> items.*.item_notes
        $this->normalizeRestoAliases($request);
        $request->validate([
            'items' => 'required|array|min:1|max:200',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.product_variant_id' => 'nullable|exists:product_variants,id',
            'items.*.quantity' => 'required|integer|min:1|max:1000',
            'items.*.discount_percent' => 'nullable|numeric|min:0|max:100',
            // unit_price tetap diterima untuk kompatibilitas Flutter lama, tapi DIABAIKAN —
            // harga selalu diambil dari server (anti price-tampering).
            'items.*.unit_price' => 'nullable|numeric|min:0',
            'items.*.item_notes' => 'nullable|string|max:500',
            'items.*.modifiers' => 'nullable|array|max:20',
            'items.*.modifiers.*.modifier_option_id' => 'required|integer|exists:modifier_options,id',
            'items.*.modifiers.*.quantity' => 'nullable|numeric|min:1|max:100',
            'items.*.serial_numbers' => 'nullable|array|max:1000',
            'items.*.serial_numbers.*' => 'nullable|string|max:100',
            'customer_id' => 'nullable|exists:customers,id',
            'outlet_id' => 'required|exists:outlets,id',
            'order_type' => 'nullable|in:' . SystemSetting::getValidOrderTypeValues(),
            'order_channel' => 'nullable|in:walk_in,dine_in,takeaway,pickup,delivery,qr,counter,waiter,online',
            'delivery_address' => 'nullable|string|max:500',
            'delivery_zone_id' => 'nullable|integer|exists:delivery_zones,id',
            'recipient_name' => 'nullable|string|max:100',
            'recipient_phone' => 'nullable|string|max:30',
            'dining_table_id' => 'nullable|integer|exists:dining_tables,id',
            'table_session_id' => 'nullable|integer|exists:table_sessions,id',
            'guest_count' => 'nullable|integer|min:1|max:200',
            'service_charge_percent' => 'nullable|numeric|min:0|max:100',
            'tip_amount' => 'nullable|numeric|min:0|max:1000000000',
            'employee_id' => 'nullable|exists:users,id',
            'waiter_name' => 'nullable|string|max:100',
            'deposit_amount' => 'nullable|numeric|min:0|max:1000000000',
            'voucher_code' => 'nullable|string|max:100',
            'is_installment' => 'nullable|boolean',
            'installment_period' => 'nullable|in:weekly,biweekly,monthly',
            'installment_count' => 'nullable|integer|min:1|max:60',
            'order_notes' => 'nullable|string|max:2000',
            // payments boleh kosong → order pending/open-bill (kirim ke dapur
            // tanpa bayar). CheckoutService sudah mendukung order pending.
            'payments' => 'nullable|array|max:10',
            'payments.*.payment_method_id' => 'required|exists:payment_methods,id',
            'payments.*.amount' => 'required|numeric|min:0|max:1000000000',
            'notes' => 'nullable|string|max:2000',
            'client_uuid' => 'nullable|string|max:100',
            // Flag informasional mobile (open-bill); kitchen di-route otomatis.
            'kitchen_fire' => 'nullable|boolean',
        ]);

        $outletIds = $request->user()->getAccessibleOutletIds();
        if (! $request->user()->hasPermission('*') && ! in_array((int) $request->outlet_id, $outletIds, true)) {
            return response()->json(['message' => 'Anda tidak memiliki akses ke outlet ini.'], 403);
        }

        // Idempotency: client_uuid sama = order pernah dibuat (retry setelah
        // timeout / sync offline). Kembalikan order existing, jangan 422 duplikat
        // dan jangan potong stok dua kali.
        $clientUuid = $request->input('client_uuid');
        if ($clientUuid) {
            // withoutGlobalScope: lookup harus lintas outlet supaya uuid asing
            // terdeteksi sebagai duplikat (bukan dicoba-insert lalu 500).
            $existing = Order::withoutGlobalScope(OutletScope::class)
                ->with(['orderItems.product', 'payments.paymentMethod'])
                ->where('client_uuid', $clientUuid)
                ->first();
            if ($existing) {
                if (! $request->user()->hasPermission('*') && ! in_array((int) $existing->outlet_id, $outletIds, true)) {
                    return response()->json(['message' => 'client_uuid sudah dipakai order lain.'], 422);
                }

                return response()->json(['data' => $this->formatOrder($existing), 'duplicate' => true], 200);
            }
        }

        $items = collect($request->items)->map(fn ($i) => [
            'product_id' => (int) $i['product_id'],
            'product_variant_id' => $i['product_variant_id'] ?? null,
            'quantity' => (int) $i['quantity'],
            'discount_percent' => (float) ($i['discount_percent'] ?? 0),
            'serial_numbers' => $i['serial_numbers'] ?? [],
            'item_notes' => $i['item_notes'] ?? null,
            'modifiers' => $i['modifiers'] ?? [],
        ])->toArray();

        try {
            $order = $checkout->checkout([
                'client_uuid' => $clientUuid,
                'outlet_id' => (int) $request->outlet_id,
                'items' => $items,
                'payments' => $request->payments ?? [],
                'customer_id' => $request->customer_id,
                'employee_id' => $request->employee_id,
                'order_type' => $request->order_type,
                'order_channel' => $request->order_channel ?? 'walk_in',
                'delivery_address' => $request->delivery_address,
                'delivery_zone_id' => $request->delivery_zone_id,
                'recipient_name' => $request->recipient_name,
                'recipient_phone' => $request->recipient_phone,
                'dining_table_id' => $request->dining_table_id,
                'table_session_id' => $request->table_session_id,
                'guest_count' => $request->guest_count ?? 1,
                'service_charge_percent' => $request->service_charge_percent,
                'tip_amount' => (float) ($request->tip_amount ?? 0),
                'order_notes' => $this->composeOrderNotes($request),
                'notes' => $request->notes,
                'voucher_code' => $request->voucher_code ?? null,
                // Pajak selalu mengikuti setting outlet di server (bukan payload).
                'deposit_amount' => (float) ($request->deposit_amount ?? 0),
                'is_installment' => (bool) ($request->is_installment ?? false),
                'installment_period' => $request->installment_period,
                'installment_count' => (int) ($request->installment_count ?? 1),
            ], (int) $request->user()->id);
        } catch (\Illuminate\Database\QueryException $e) {
            // Race: request paralel dengan uuid sama — kembalikan yang sudah terbuat.
            if ($clientUuid && str_contains($e->getMessage(), 'client_uuid')) {
                $dup = Order::withoutGlobalScope(OutletScope::class)
                    ->with(['orderItems.product', 'payments.paymentMethod'])
                    ->where('client_uuid', $clientUuid)
                    ->first();
                if ($dup) {
                    return response()->json(['data' => $this->formatOrder($dup), 'duplicate' => true], 200);
                }
            }
            throw $e;
        }

        $order->load(['orderItems.product', 'payments.paymentMethod']);

        return response()->json(['data' => $this->formatOrder($order)], 201);
    }

    /**
     * Normalisasi alias kontrak mobile (Flutter) ke kontrak backend.
     * Aditif: tidak mengubah field yang sudah sesuai kontrak.
     * - table_id -> dining_table_id; table_number -> dining_table_id (lookup outlet)
     * - modifiers.*.modifier_id -> modifiers.*.modifier_option_id
     * - items.*.note / kitchen_note -> items.*.item_notes
     * - note -> order_notes (fallback bila order_notes/notes kosong)
     */
    protected function normalizeRestoAliases(Request $request): void
    {
        $input = $request->all();

        if (empty($input['dining_table_id']) && ! empty($input['table_id'])) {
            $input['dining_table_id'] = $input['table_id'];
        }
        if (empty($input['dining_table_id']) && ! empty($input['table_number']) && ! empty($input['outlet_id'])) {
            $tableId = \App\Models\DiningTable::where('outlet_id', (int) $input['outlet_id'])
                ->where(function ($q) use ($input) {
                    $q->where('name', (string) $input['table_number'])
                        ->orWhere('code', (string) $input['table_number']);
                })
                ->value('id');
            if ($tableId) {
                $input['dining_table_id'] = $tableId;
            }
        }

        if (! empty($input['items']) && is_array($input['items'])) {
            foreach ($input['items'] as $idx => $item) {
                if (! is_array($item)) {
                    continue;
                }
                if (empty($item['item_notes'])) {
                    $item['item_notes'] = $item['kitchen_note'] ?? $item['note'] ?? null;
                }
                if (! empty($item['modifiers']) && is_array($item['modifiers'])) {
                    foreach ($item['modifiers'] as $mIdx => $mod) {
                        if (is_array($mod) && empty($mod['modifier_option_id']) && ! empty($mod['modifier_id'])) {
                            $item['modifiers'][$mIdx]['modifier_option_id'] = $mod['modifier_id'];
                        }
                    }
                }
                $input['items'][$idx] = $item;
            }
        }

        $request->replace($input);
    }

    /**
     * Normalisasi alias resto untuk tiap entry sync-batch (delegasi ke
     * normalizeRestoAliases per entry).
     */
    protected function normalizeBatchAliases(Request $request): void
    {
        $all = $request->all();
        if (empty($all['orders']) || ! is_array($all['orders'])) {
            return;
        }
        foreach ($all['orders'] as $idx => $entry) {
            if (! is_array($entry)) {
                continue;
            }
            $sub = new Request($entry);
            $this->normalizeRestoAliases($sub);
            $all['orders'][$idx] = $sub->all();
        }
        $request->replace($all);
    }

    /**
     * Susun order_notes dari field resto: order_notes > notes/note,
     * plus nama pelayan bila dikirim (waiter_name tidak punya kolom sendiri).
     */
    protected function composeOrderNotes(Request $request): ?string
    {
        $base = $request->input('order_notes') ?? $request->input('notes') ?? $request->input('note');
        $base = is_string($base) ? trim($base) : null;
        $waiter = is_string($request->input('waiter_name')) ? trim((string) $request->input('waiter_name')) : '';
        if ($waiter !== '') {
            $tag = 'Pelayan: ' . $waiter;
            $base = $base ? $base . ' | ' . $tag : $tag;
        }

        return $base ?: null;
    }

    public function today(Request $request): JsonResponse
    {
        $request->validate(['outlet_id' => 'nullable|integer|exists:outlets,id']);

        $outletIds = $request->user()->getAccessibleOutletIds();
        $query = Order::with(['orderItems.product', 'payments', 'user', 'customer', 'outlet'])
            ->excludeCancelled()
            ->whereDate('created_at', today())
            ->latest();

        if ($request->filled('outlet_id')) {
            if (! $request->user()->hasPermission('*') && ! in_array((int) $request->outlet_id, $outletIds, true)) {
                return response()->json(['message' => 'Akses ditolak untuk outlet ini.'], 403);
            }
            $query->where('outlet_id', $request->outlet_id);
        } elseif (! $request->user()->hasPermission('*')) {
            $query->whereIn('outlet_id', $outletIds);
        }

        return response()->json(['data' => $query->get()->map(fn ($o) => $this->formatOrder($o))]);
    }

    /**
     * Riwayat order per periode untuk layar Laporan Flutter.
     * GET /api/v1/orders/history?start_date=Y-m-d&end_date=Y-m-d&outlet_id=
     */
    public function history(Request $request): JsonResponse
    {
        $request->validate([
            'start_date' => 'nullable|date_format:Y-m-d',
            'end_date' => 'nullable|date_format:Y-m-d|after_or_equal:start_date',
            'outlet_id' => 'nullable|exists:outlets,id',
        ]);

        $start = $request->start_date ?? now()->subDays(6)->format('Y-m-d');
        $end = $request->end_date ?? now()->format('Y-m-d');

        if (now()->parse($start)->diffInDays(now()->parse($end)) > 93) {
            return response()->json(['message' => 'Rentang tanggal maksimal 93 hari.'], 422);
        }

        $outletIds = $request->user()->getAccessibleOutletIds();
        $query = Order::with(['orderItems.product', 'payments', 'user', 'customer', 'outlet'])
            ->excludeCancelled()
            ->whereBetween('created_at', [$start, $end.' 23:59:59'])
            ->latest()
            ->limit(500);

        if ($request->filled('outlet_id')) {
            if (! $request->user()->hasPermission('*') && ! in_array((int) $request->outlet_id, $outletIds, true)) {
                return response()->json(['message' => 'Akses ditolak untuk outlet ini.'], 403);
            }
            $query->where('outlet_id', $request->outlet_id);
        } elseif (! $request->user()->hasPermission('*')) {
            $query->whereIn('outlet_id', $outletIds);
        }

        return response()->json(['data' => $query->get()->map(fn ($o) => $this->formatOrder($o))]);
    }

    public function show(Order $order): JsonResponse
    {
        $user = request()->user();
        $accessibleOutletIds = $user->getAccessibleOutletIds();

        if (! $user->hasPermission('*') && ! in_array((int) $order->outlet_id, $accessibleOutletIds, true)) {
            return response()->json(['message' => 'Anda tidak memiliki akses ke order ini.'], 403);
        }

        $order->load(['orderItems.product', 'orderItems.productVariant', 'payments.paymentMethod', 'user', 'customer', 'outlet']);

        return response()->json(['data' => $this->formatOrder($order)]);
    }

    /** Offline queue: Flutter kirim batch order saat kembali online (idempotent via client_uuid). */
    public function syncBatch(Request $request, CheckoutService $checkout): JsonResponse
    {
        if ($denied = $this->ensurePosAbility($request)) {
            return $denied;
        }
        // Normalisasi alias resto per entry SEBELUM validasi (sama dengan store).
        $this->normalizeBatchAliases($request);
        $request->validate([
            'orders' => 'required|array|min:1|max:50',
            'orders.*.client_uuid' => 'required|string|max:100',
            'orders.*.outlet_id' => 'required|exists:outlets,id',
            'orders.*.items' => 'required|array|min:1|max:200',
            'orders.*.items.*.product_id' => 'required|exists:products,id',
            'orders.*.items.*.product_variant_id' => 'nullable|exists:product_variants,id',
            'orders.*.items.*.quantity' => 'required|integer|min:1|max:1000',
            'orders.*.items.*.discount_percent' => 'nullable|numeric|min:0|max:100',
            'orders.*.items.*.item_notes' => 'nullable|string|max:500',
            'orders.*.items.*.modifiers' => 'nullable|array|max:20',
            'orders.*.items.*.modifiers.*.modifier_option_id' => 'required|integer|exists:modifier_options,id',
            'orders.*.items.*.modifiers.*.quantity' => 'nullable|numeric|min:1|max:100',
            'orders.*.order_channel' => 'nullable|in:walk_in,dine_in,takeaway,pickup,delivery,qr,counter,waiter,online',
            'orders.*.delivery_address' => 'nullable|string|max:500',
            'orders.*.delivery_zone_id' => 'nullable|integer|exists:delivery_zones,id',
            'orders.*.table_session_id' => 'nullable|integer|exists:table_sessions,id',
            'orders.*.dining_table_id' => 'nullable|integer|exists:dining_tables,id',
            'orders.*.service_charge_percent' => 'nullable|numeric|min:0|max:100',
            'orders.*.tip_amount' => 'nullable|numeric|min:0|max:1000000000',
            // payments boleh kosong → order pending/open-bill (sinkron dengan store).
            'orders.*.payments' => 'nullable|array|max:10',
            'orders.*.payments.*.payment_method_id' => 'required|exists:payment_methods,id',
            'orders.*.payments.*.amount' => 'required|numeric|min:0|max:1000000000',
            'orders.*.customer_id' => 'nullable|exists:customers,id',
            'orders.*.order_notes' => 'nullable|string|max:2000',
            'orders.*.waiter_name' => 'nullable|string|max:100',
        ]);

        $user = $request->user();
        $outletIds = $user->getAccessibleOutletIds();
        $results = [];
        foreach ($request->orders as $entry) {
            $uuid = (string) $entry['client_uuid'];
            // Idempotency: lookup persis via kolom unique (bukan LIKE ke notes).
            // Global scope dilepas: uuid asing harus terdeteksi sebagai duplikat
            // lintas outlet (bukan dicoba-insert lalu 500).
            $existing = Order::withoutGlobalScope(OutletScope::class)
                ->where('client_uuid', $uuid)
                ->first();
            if ($existing) {
                if (! $user->hasPermission('*') && ! in_array((int) $existing->outlet_id, $outletIds, true)) {
                    $results[] = ['client_uuid' => $uuid, 'status' => 'failed', 'message' => 'client_uuid sudah dipakai order lain.'];
                    continue;
                }
                $results[] = ['client_uuid' => $uuid, 'status' => 'duplicate', 'order_number' => $existing->order_number, 'id' => $existing->id];
                continue;
            }
            // Outlet check per order (batch tetap jalan untuk order lain).
            if (! $user->hasPermission('*') && ! in_array((int) $entry['outlet_id'], $outletIds, true)) {
                $results[] = ['client_uuid' => $uuid, 'status' => 'failed', 'message' => 'Tidak ada akses ke outlet ini.'];
                continue;
            }
            try {
                $items = collect($entry['items'])->map(fn ($i) => [
                    'product_id' => (int) $i['product_id'],
                    'product_variant_id' => $i['product_variant_id'] ?? null,
                    'quantity' => (int) $i['quantity'],
                    'discount_percent' => (float) ($i['discount_percent'] ?? 0),
                    'item_notes' => $i['item_notes'] ?? $i['kitchen_note'] ?? $i['note'] ?? null,
                    'modifiers' => $i['modifiers'] ?? [],
                ])->toArray();
                $entryReq = new Request($entry);
                $order = $checkout->checkout([
                    'client_uuid' => $uuid,
                    'outlet_id' => (int) $entry['outlet_id'],
                    'items' => $items,
                    'payments' => $entry['payments'] ?? [],
                    'customer_id' => $entry['customer_id'] ?? null,
                    'order_type' => $entry['order_type'] ?? SystemSetting::getDefaultOrderType(),
                    'order_channel' => $entry['order_channel'] ?? 'walk_in',
                    'delivery_address' => $entry['delivery_address'] ?? null,
                    'delivery_zone_id' => $entry['delivery_zone_id'] ?? null,
                    'dining_table_id' => $entry['dining_table_id'] ?? null,
                    'table_session_id' => $entry['table_session_id'] ?? null,
                    'service_charge_percent' => $entry['service_charge_percent'] ?? null,
                    'tip_amount' => (float) ($entry['tip_amount'] ?? 0),
                    'order_notes' => $this->composeOrderNotes($entryReq),
                    'notes' => $entry['notes'] ?? null,
                ], (int) $user->id);
                $results[] = ['client_uuid' => $uuid, 'status' => 'created', 'order_number' => $order->order_number, 'id' => $order->id];
            } catch (ValidationException $e) {
                // Race: order dengan uuid sama terbuat bersamaan → kembalikan yang existing.
                $dup = Order::where('client_uuid', $uuid)->first();
                if ($dup) {
                    $results[] = ['client_uuid' => $uuid, 'status' => 'duplicate', 'order_number' => $dup->order_number, 'id' => $dup->id];
                } else {
                    $results[] = ['client_uuid' => $uuid, 'status' => 'failed', 'message' => $e->getMessage()];
                }
            } catch (\Throwable $e) {
                $dup = $e instanceof \Illuminate\Database\QueryException && str_contains($e->getMessage(), 'client_uuid')
                    ? Order::where('client_uuid', $uuid)->first()
                    : null;
                if ($dup) {
                    $results[] = ['client_uuid' => $uuid, 'status' => 'duplicate', 'order_number' => $dup->order_number, 'id' => $dup->id];
                } else {
                    $results[] = ['client_uuid' => $uuid, 'status' => 'failed', 'message' => $e->getMessage()];
                }
            }
        }

        return response()->json(['data' => $results]);
    }

    /**
     * Status dapur per order (kontrak mobile): new|cooking|ready|served.
     * Diterjemahkan ke alur tiket backend (new>accepted>preparing>ready>served)
     * dengan melangkahkan tiap tiket terbuka setahap demi setahap.
     * POST /api/v1/orders/{order}/kitchen-status
     */
    public function kitchenStatus(Request $request, Order $order): JsonResponse
    {
        if ($denied = $this->ensurePosAbility($request)) {
            return $denied;
        }
        $data = $request->validate([
            'kitchen_status' => 'required|string|in:new,cooking,ready,served',
        ]);

        $user = $request->user();
        if (! $user->hasPermission('*') && ! in_array((int) $order->outlet_id, $user->getAccessibleOutletIds(), true)) {
            return response()->json(['message' => 'Tidak ada akses.'], 403);
        }

        $map = ['new' => 'new', 'cooking' => 'preparing', 'ready' => 'ready', 'served' => 'served'];
        $target = $map[$data['kitchen_status']];
        $flow = \App\Services\KitchenService::FLOW; // new,accepted,preparing,ready,served

        $order->loadMissing(['kitchenTickets.items', 'orderItems']);
        foreach ($order->kitchenTickets as $ticket) {
            if (in_array($ticket->status, ['served', 'cancelled'], true)) {
                continue;
            }
            $rank = fn (string $s) => array_search($s, $flow, true);
            $cur = $rank($ticket->status);
            $dst = $rank($target);
            if ($cur === false || $dst === false || $dst <= $cur) {
                continue;
            }
            for ($i = $cur + 1; $i <= $dst; $i++) {
                $ticket = \App\Services\KitchenService::advanceTicket($ticket->fresh(), $flow[$i], (int) $user->id, ' via API kasir');
            }
        }
        // Sinkron status produksi per item untuk tahap preparing (service
        // hanya menyinkronkan pada ready/served).
        if (in_array($target, ['preparing', 'ready'], true)) {
            $order->orderItems()
                ->where('production_status', 'new')
                ->update(['production_status' => $target]);
        }

        $order->load(['kitchenTickets', 'orderItems.product']);

        return response()->json(['data' => [
            'order_id' => $order->id,
            'order_number' => $order->order_number,
            'kitchen_status' => $data['kitchen_status'],
            'tickets' => $order->kitchenTickets->map(fn ($t) => ['id' => $t->id, 'status' => $t->status])->values(),
        ]]);
    }

    /** Split bill: pecah sebagian item ke order baru. */
    public function split(Request $request, Order $order, CheckoutService $checkout): JsonResponse
    {
        if ($denied = $this->ensurePosAbility($request)) {
            return $denied;
        }
        $request->validate([
            'moves' => 'required|array|min:1',
            'moves.*.order_item_id' => 'required|exists:order_items,id',
            'moves.*.quantity' => 'required|integer|min:1',
            'payments' => 'nullable|array|max:10',
            'payments.*.payment_method_id' => 'required|exists:payment_methods,id',
            'payments.*.amount' => 'required|numeric|min:0',
        ]);

        $user = $request->user();
        if (! $user->hasPermission('*') && ! in_array((int) $order->outlet_id, $user->getAccessibleOutletIds(), true)) {
            return response()->json(['message' => 'Tidak ada akses.'], 403);
        }

        $child = $checkout->splitBill($order, $request->moves, (int) $user->id, $request->payments ?? []);
        $child->load(['orderItems.product', 'payments']);

        return response()->json(['data' => $this->formatOrder($child)], 201);
    }

    /**
     * Tambah pembayaran ke order aktif/pending (mis. QR self-order bayar
     * belakangan, pelunasan parsial). Lunas otomatis → completed.
     */
    public function pay(Request $request, Order $order): JsonResponse
    {
        if ($denied = $this->ensurePosAbility($request)) {
            return $denied;
        }
        $data = $request->validate([
            'amount' => 'required|numeric|min:1|max:1000000000',
            'payment_method_id' => 'required|integer|exists:payment_methods,id',
            'change_amount' => 'nullable|numeric|min:0|lte:amount',
        ]);

        $user = $request->user();
        if (! $user->hasPermission('*') && ! in_array((int) $order->outlet_id, $user->getAccessibleOutletIds(), true)) {
            return response()->json(['message' => 'Tidak ada akses.'], 403);
        }
        if (in_array($order->order_status, ['cancelled', 'refunded', 'void'], true)) {
            return response()->json(['message' => 'Order sudah tidak aktif.'], 422);
        }
        $method = \App\Models\PaymentMethod::whereKey((int) $data['payment_method_id'])->where('active', true)->first();
        if (! $method) {
            return response()->json(['message' => 'Metode pembayaran tidak valid atau nonaktif.'], 422);
        }

        $order = \Illuminate\Support\Facades\DB::transaction(function () use ($request, $order, $data, $user, $method) {
            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            $paidSoFar = (float) \App\Models\Payment::where('order_id', $locked->id)
                ->whereIn('status', ['success', 'confirmed', 'completed'])->sum('amount');
            $remaining = max(0, (float) $locked->total_amount - $paidSoFar - (float) ($locked->deposit_amount ?? 0));
            $amount = min((float) $data['amount'], $remaining);
            if ($amount <= 0) {
                throw \Illuminate\Validation\ValidationException::withMessages(['amount' => 'Order sudah lunas.']);
            }
            \App\Models\Payment::create([
                'order_id' => $locked->id,
                'payment_method_id' => $method->id,
                'amount' => $amount,
                'change_amount' => (float) ($data['change_amount'] ?? 0),
                'status' => 'completed',
                'paid_at' => now(),
            ]);

            return CheckoutService::settleOrder($locked->fresh());
        });

        return response()->json(['data' => $this->formatOrder($order->load(['orderItems.product', 'payments']))]);
    }

    /**
     * Void / batalkan seluruh order. Stok, tiket dapur, pembayaran, deposit,
     * dan jurnal dibalik oleh Order::reverseOrderCancel (hook updated).
     */
    public function void(Request $request, Order $order): JsonResponse
    {
        if ($denied = $this->ensurePosAbility($request)) {
            return $denied;
        }

        $user = $request->user();
        if (! $user->hasPermission('*') && ! in_array((int) $order->outlet_id, $user->getAccessibleOutletIds(), true)) {
            return response()->json(['message' => 'Tidak ada akses.'], 403);
        }
        if (! $user->hasPermission('*') && ! $user->hasPermission('delete-transaksi')) {
            return response()->json(['message' => 'Butuh izin hapus-transaksi untuk void order.'], 403);
        }
        if (in_array($order->order_status, ['cancelled', 'refunded', 'void'], true)) {
            return response()->json(['message' => 'Order sudah dibatalkan.'], 422);
        }

        $reason = trim((string) $request->input('reason', ''));
        $order = \Illuminate\Support\Facades\DB::transaction(function () use ($order, $reason) {
            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            $locked->update([
                'order_status' => 'cancelled',
                'notes' => trim(((string) $locked->notes).' [VOID]'.($reason !== '' ? ' '.$reason : '')),
            ]);

            return $locked->fresh();
        });

        return response()->json([
            'message' => 'Order dibatalkan.',
            'data' => $this->formatOrder($order->load(['orderItems.product', 'payments'])),
        ]);
    }

    private function formatOrder(Order $order): array
    {
        $data = $order->toArray();
        // Jangan bocorkan data internal ke kasir/Flutter
        unset($data['commission_amount']);
        if ($order->relationLoaded('orderItems')) {
            $data['items'] = $order->orderItems->toArray();
            unset($data['order_items']);
        }
        if ($order->relationLoaded('customer') && $order->customer) {
            $data['customer_name'] = $order->customer->name;
        }
        if ($order->relationLoaded('outlet') && $order->outlet) {
            $data['outlet_name'] = $order->outlet->name;
        }
        if ($order->relationLoaded('user') && $order->user) {
            $data['cashier_name'] = $order->user->name;
        }
        return $data;
    }
}
