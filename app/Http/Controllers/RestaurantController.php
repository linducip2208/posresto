<?php

namespace App\Http\Controllers;

use App\Models\DiningTable;
use App\Models\KitchenTicket;
use App\Models\KitchenTicketItem;
use App\Models\MenuAvailability;
use App\Models\MenuCombo;
use App\Models\MenuItemModifierGroup;
use App\Models\ModifierGroup;
use App\Models\ModifierOption;
use App\Models\Product;
use App\Models\RecipeVersion;
use App\Models\Reservation;
use App\Models\TableSession;
use App\Models\WaitingList;
use App\Services\KitchenService;
use App\Services\RecipeService;
use App\Services\TableService;
use Illuminate\Http\Request;

/**
 * Aksi tulis resto /app/resto/* — semua outlet-checked, transaksional di service.
 */
class RestaurantController extends Controller
{
    // ── Meja ─────────────────────────────────────────────
    public function openSession(Request $request)
    {
        $data = $request->validate([
            'dining_table_id' => 'required|integer|exists:dining_tables,id',
            'guest_count' => 'nullable|integer|min:1|max:100',
            'customer_name' => 'nullable|string|max:100',
        ]);
        $table = DiningTable::findOrFail($data['dining_table_id']);
        $this->authorizeOutlet($table->outlet_id);

        // Perangkat waiter bersama: wajib PIN bila outlet mengaktifkannya.
        if (($request->input('via') === 'waiter') && static::waiterPinLocked($table->outlet_id) && ! static::waiterUnlocked($table->outlet_id)) {
            $pin = (string) $request->input('waiter_pin', '');
            $hash = (string) \App\Models\SystemSetting::getValue('waiter_pin_hash', '', $table->outlet_id);
            if (! $pin || ! \Illuminate\Support\Facades\Hash::check($pin, $hash)) {
                return back()->withErrors(['waiter_pin' => 'PIN waiter salah — sesi tidak dibuka.']);
            }
            static::waiterUnlock($table->outlet_id);
        }

        TableService::openSession($table, $data, (int) auth()->id());

        return back()->with('success', 'Sesi meja '.$table->name.' dibuka.');
    }

    public function closeSession(Request $request, int $id)
    {
        $session = \App\Models\TableSession::findOrFail($id);
        $this->authorizeOutlet($session->outlet_id);
        TableService::closeSession($session, (int) auth()->id());

        return back()->with('success', 'Sesi '.$session->session_number.' ditutup.');
    }

    public function transferSession(Request $request, int $id)
    {
        $data = $request->validate(['dining_table_id' => 'required|integer|exists:dining_tables,id']);
        $session = \App\Models\TableSession::findOrFail($id);
        $target = DiningTable::findOrFail($data['dining_table_id']);
        $this->authorizeOutlet($session->outlet_id);
        $this->authorizeOutlet($target->outlet_id);
        TableService::transferSession($session, $target, (int) auth()->id());

        return back()->with('success', 'Sesi dipindah ke '.$target->name.'.');
    }

    public function mergeSessions(Request $request, int $id)
    {
        $data = $request->validate(['source_session_id' => 'required|integer|exists:table_sessions,id']);
        $target = \App\Models\TableSession::findOrFail($id);
        $source = \App\Models\TableSession::findOrFail($data['source_session_id']);
        $this->authorizeOutlet($target->outlet_id);
        $this->authorizeOutlet($source->outlet_id);
        TableService::mergeSessions($target, $source, (int) auth()->id());

        return back()->with('success', 'Sesi '.$source->session_number.' digabung ke '.$target->session_number.'.');
    }

    // ── Dapur ────────────────────────────────────────────
    public function advanceTicket(Request $request, int $id)
    {
        $data = $request->validate(['to' => 'required|string|in:accepted,preparing,ready,served,cancelled']);
        $ticket = KitchenTicket::findOrFail($id);
        $this->authorizeOutlet($ticket->outlet_id);
        KitchenService::advanceTicket($ticket, $data['to'], (int) auth()->id());

        return back()->with('success', 'Tiket '.$ticket->ticket_number.' → '.$data['to'].'.');
    }

    /**
     * Ping ringan untuk KDS: hitungan tiket aktif/siap + id terbaru.
     * Dipoll tiap 15 detik oleh layar dapur; reload & bunyi hanya bila berubah.
     * Scope outlet ikut global scope model (user hanya lihat outletnya).
     */
    public function kitchenPing(Request $request)
    {
        $stationId = (int) $request->get('station_id', 0);
        $base = KitchenTicket::when($stationId > 0, fn ($q) => $q->where('kitchen_station_id', $stationId));

        return response()->json([
            'active' => (clone $base)->whereIn('status', ['new', 'accepted', 'preparing'])->count(),
            'ready' => (clone $base)->where('status', 'ready')->count(),
            'newest_id' => (clone $base)->max('id'),
        ]);
    }

    // ── Dapur: stasiun & printer ─────────────────────────────
    public function storeStation(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'code' => 'nullable|string|max:20',
        ]);
        $outletId = $this->defaultOutletId();
        $this->authorizeOutlet($outletId);
        \App\Models\KitchenStation::firstOrCreate(
            ['outlet_id' => $outletId, 'code' => strtoupper($data['code'] ?? substr(preg_replace('/[^A-Za-z]/', '', $data['name']), 0, 5))],
            ['name' => $data['name'], 'active' => true]
        );

        return back()->with('success', 'Stasiun dapur disimpan.');
    }

    public function storePrinter(Request $request)
    {
        $data = $request->validate([
            'printer_name' => 'required|string|max:100',
            'kitchen_station_id' => 'nullable|integer|exists:kitchen_stations,id',
            'copies' => 'nullable|integer|min:1|max:5',
        ]);
        $outletId = $this->defaultOutletId();
        $this->authorizeOutlet($outletId);
        if (! empty($data['kitchen_station_id'])) {
            $station = \App\Models\KitchenStation::findOrFail($data['kitchen_station_id']);
            $this->authorizeOutlet($station->outlet_id);
        }
        \App\Models\KitchenPrinterSetting::create([
            'outlet_id' => $outletId,
            'kitchen_station_id' => $data['kitchen_station_id'] ?? null,
            'printer_name' => $data['printer_name'],
            'auto_print' => true,
            'copies' => $data['copies'] ?? 1,
            'active' => true,
        ]);

        return back()->with('success', 'Printer dapur disimpan.');
    }

    public function recallTicket(int $id)
    {
        $ticket = KitchenTicket::findOrFail($id);
        $this->authorizeOutlet($ticket->outlet_id);
        KitchenService::recallTicket($ticket, (int) auth()->id());

        return back()->with('success', 'Tiket '.$ticket->ticket_number.' di-recall.');
    }

    // ── Batal item ─────────────────────────────────────────
    public function cancelOrderItem(Request $request, int $id)
    {
        $data = $request->validate(['reason' => 'nullable|string|max:255', 'approved_by' => 'nullable|integer']);
        $item = \App\Models\OrderItem::with('order')->findOrFail($id);
        $this->authorizeOutlet($item->order->outlet_id);
        app(\App\Services\CheckoutService::class)->cancelOrderItem($item, (int) auth()->id(), $data['reason'] ?? null, isset($data['approved_by']) ? (int) $data['approved_by'] : null);

        return back()->with('success', 'Item dibatalkan, stok dikembalikan.');
    }

    public function updateOrderItemQty(Request $request, int $id)
    {
        $data = $request->validate(['quantity' => 'required|integer|min:1|max:1000', 'reason' => 'nullable|string|max:255']);
        $item = \App\Models\OrderItem::with('order')->findOrFail($id);
        $this->authorizeOutlet($item->order->outlet_id);
        app(\App\Services\CheckoutService::class)->updateOrderItemQty($item, (int) $data['quantity'], (int) auth()->id(), $data['reason'] ?? null);

        return back()->with('success', 'Qty item diperbarui.');
    }

    public function updateTicketItem(Request $request, int $id)
    {
        $data = $request->validate([
            'completed_quantity' => 'nullable|numeric|min:0',
            'status' => 'nullable|string|in:new,preparing,ready,served,cancelled',
        ]);
        $item = KitchenTicketItem::with('ticket')->findOrFail($id);
        $this->authorizeOutlet($item->ticket->outlet_id);
        KitchenService::updateTicketItem($item, $data, (int) auth()->id());

        return back()->with('success', 'Item tiket diperbarui.');
    }

    // ── Reservasi & antrean ──────────────────────────────
    public function storeReservation(Request $request)
    {
        $data = $request->validate([
            'customer_name' => 'required|string|max:100',
            'customer_phone' => 'required|string|max:30',
            'reservation_date' => 'required|date',
            'time_slot' => 'required',
            'guest_count' => 'nullable|integer|min:1|max:200',
            'dining_table_id' => 'nullable|integer|exists:dining_tables,id',
            'notes' => 'nullable|string',
        ]);
        $outletId = $this->defaultOutletId();
        if (! empty($data['dining_table_id'])) {
            $table = DiningTable::findOrFail($data['dining_table_id']);
            $outletId = $table->outlet_id;
        }
        $this->authorizeOutlet($outletId);

        // Guard double-booking meja: meja yang sama di tanggal + slot yang
        // berdekatan (±2 jam) tidak boleh dibooking dua kali.
        if (! empty($data['dining_table_id'])) {
            $slot = substr((string) $data['time_slot'], 0, 5);
            $clash = Reservation::where('outlet_id', $outletId)
                ->where('dining_table_id', $data['dining_table_id'])
                ->whereDate('reservation_date', $data['reservation_date'])
                ->whereIn('status', ['booked', 'confirmed', 'seated'])
                ->get()
                ->first(fn ($r) => abs((int) str_replace(':', '', substr($r->time_slot, 0, 5)) - (int) str_replace(':', '', $slot)) <= 200);
            if ($clash) {
                return back()->withErrors(['dining_table_id' => 'Meja sudah dibooking ' . $clash->reservation_number . ' di jam tersebut.']);
            }
        }

        // Guard overbooking: tamu terbooking ±2 jam >= 2x kapasitas → tolak.
        $slot = substr((string) $data['time_slot'], 0, 5);
        $capacity = DiningTable::where('outlet_id', $outletId)->where('active', true)->sum('capacity');
        $booked = Reservation::where('outlet_id', $outletId)
            ->whereDate('reservation_date', $data['reservation_date'])
            ->whereIn('status', ['booked', 'confirmed'])
            ->get()
            ->filter(fn ($r) => abs((int) str_replace(':', '', substr($r->time_slot, 0, 5)) - (int) str_replace(':', '', $slot)) <= 200)
            ->sum('guest_count');
        if ($capacity > 0 && $booked + (int) ($data['guest_count'] ?? 1) > $capacity * 2) {
            return back()->withErrors(['guest_count' => 'Overbooking: kapasitas '.$capacity.' kursi, sudah terbooking '.$booked.' tamu di jam tersebut.']);
        }

        Reservation::create([
            'reservation_number' => 'RSV-'.$outletId.'-'.now()->format('Ymd').'-'.strtoupper(substr(uniqid(), -4)),
            'outlet_id' => $outletId,
            'dining_table_id' => $data['dining_table_id'] ?? null,
            'customer_name' => $data['customer_name'],
            'customer_phone' => $data['customer_phone'],
            'reservation_date' => $data['reservation_date'],
            'time_slot' => $data['time_slot'],
            'guest_count' => $data['guest_count'] ?? 1,
            'status' => 'booked',
            'notes' => $data['notes'] ?? null,
            'created_by' => auth()->id(),
        ]);

        return back()->with('success', 'Reservasi disimpan.');
    }

    public function updateReservationStatus(Request $request, int $id)
    {
        $data = $request->validate(['status' => 'required|string|in:booked,confirmed,seated,cancelled,no_show,completed']);
        $rsv = Reservation::findOrFail($id);
        $this->authorizeOutlet($rsv->outlet_id);

        // Mesin status: terminal (cancelled/no_show/completed) terkunci;
        // seated hanya dari booked/confirmed; completed/no_show hanya dari seated.
        $from = (string) $rsv->status;
        $to = (string) $data['status'];
        $terminal = ['cancelled', 'no_show', 'completed'];
        $allowed = [
            'booked' => ['confirmed', 'seated', 'cancelled'],
            'confirmed' => ['seated', 'cancelled'],
            'seated' => ['completed', 'no_show', 'cancelled'],
        ];
        if (in_array($from, $terminal, true) || ! in_array($to, $allowed[$from] ?? [$from], true)) {
            return back()->withErrors(['status' => "Transisi {$from} → {$to} tidak diizinkan."]);
        }
        // Seated di meja yang sama: tolak bila sudah ada sesi open lain.
        if ($to === 'seated' && $rsv->dining_table_id) {
            $clash = Reservation::where('outlet_id', $rsv->outlet_id)
                ->where('dining_table_id', $rsv->dining_table_id)
                ->whereDate('reservation_date', $rsv->reservation_date)
                ->where('id', '!=', $rsv->id)
                ->where('status', 'seated')
                ->exists();
            if ($clash) {
                return back()->withErrors(['dining_table_id' => 'Meja reservasi sedang dipakai reservasi lain.']);
            }
        }
        $rsv->update(['status' => $data['status']]);

        // Duduki → buka sesi meja otomatis agar alur reservasi → sesi → order tersambung.
        if ($data['status'] === 'seated' && $rsv->dining_table_id) {
            $table = DiningTable::find($rsv->dining_table_id);
            if ($table) {
                if (TableSession::where('dining_table_id', $table->id)->where('status', 'open')->exists()) {
                    return back()->withErrors(['dining_table_id' => 'Meja reservasi sedang dipakai sesi lain.']);
                }
                TableService::openSession($table, [
                    'guest_count' => $rsv->guest_count ?? 1,
                    'customer_name' => $rsv->customer_name,
                    'notes' => 'Dari reservasi '.$rsv->reservation_number,
                ], (int) auth()->id());
            }
        }

        return back()->with('success', 'Reservasi '.$rsv->reservation_number.' → '.$data['status'].'.');
    }

    public function storeWaiting(Request $request)
    {
        $data = $request->validate([
            'customer_name' => 'required|string|max:100',
            'customer_phone' => 'nullable|string|max:30',
            'guest_count' => 'nullable|integer|min:1|max:200',
        ]);
        $outletId = $this->defaultOutletId();
        $this->authorizeOutlet($outletId);

        WaitingList::create([
            'outlet_id' => $outletId,
            'customer_name' => $data['customer_name'],
            'customer_phone' => $data['customer_phone'] ?? null,
            'guest_count' => $data['guest_count'] ?? 1,
            'status' => 'waiting',
        ]);

        return back()->with('success', 'Tamu masuk antrean.');
    }

    public function callWaiting(int $id)
    {
        $w = WaitingList::findOrFail($id);
        $this->authorizeOutlet($w->outlet_id);
        $w->update(['status' => 'called', 'called_at' => now()]);

        return back()->with('success', $w->customer_name.' dipanggil.');
    }

    public function seatWaiting(Request $request, int $id)
    {
        $data = $request->validate(['dining_table_id' => 'required|integer|exists:dining_tables,id']);
        $w = WaitingList::findOrFail($id);
        $table = DiningTable::findOrFail($data['dining_table_id']);
        $this->authorizeOutlet($w->outlet_id);
        $this->authorizeOutlet($table->outlet_id);
        if ($w->outlet_id !== $table->outlet_id) {
            abort(422, 'Meja beda outlet.');
        }
        $session = TableService::openSession($table, ['guest_count' => $w->guest_count, 'customer_name' => $w->customer_name], (int) auth()->id());
        $w->update(['status' => 'seated', 'resolved_at' => now()]);

        return back()->with('success', $w->customer_name.' diduduki di '.$table->name.' ('.$session->session_number.').');
    }

    // ── Modifier & kombo ─────────────────────────────────
    public function storeModifierGroup(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'selection_type' => 'nullable|string|in:single,multiple',
            'max_select' => 'nullable|integer|min:1|max:50',
            'required' => 'nullable',
        ]);
        $outletId = $this->defaultOutletId();
        $this->authorizeOutlet($outletId);

        ModifierGroup::create([
            'outlet_id' => $outletId,
            'name' => $data['name'],
            'selection_type' => $data['selection_type'] ?? 'single',
            'min_select' => ! empty($data['required']) ? 1 : 0,
            'max_select' => $data['max_select'] ?? 1,
            'required' => ! empty($data['required']),
            'active' => true,
        ]);

        return back()->with('success', 'Grup modifier dibuat.');
    }

    public function storeModifierOption(Request $request)
    {
        $data = $request->validate([
            'modifier_group_id' => 'required|integer|exists:modifier_groups,id',
            'name' => 'required|string|max:100',
            'price_delta' => 'nullable|numeric|min:0|max:100000000',
        ]);
        $group = ModifierGroup::findOrFail($data['modifier_group_id']);
        $this->authorizeOutlet($group->outlet_id, false);

        ModifierOption::create([
            'modifier_group_id' => $group->id,
            'name' => $data['name'],
            'price_delta' => $data['price_delta'] ?? 0,
            'active' => true,
        ]);

        return back()->with('success', 'Opsi modifier ditambah.');
    }

    public function attachModifier(Request $request)    {
        $data = $request->validate([
            'modifier_group_id' => 'required|integer|exists:modifier_groups,id',
            'product_id' => 'required|integer|exists:products,id',
        ]);
        $group = ModifierGroup::findOrFail($data['modifier_group_id']);
        $this->authorizeOutlet($group->outlet_id, false);
        MenuItemModifierGroup::firstOrCreate([
            'product_id' => $data['product_id'],
            'modifier_group_id' => $group->id,
        ]);

        return back()->with('success', 'Modifier dipasang ke menu.');
    }

    public function storeCombo(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'combo_price' => 'required|numeric|min:0',
        ]);
        $outletId = $this->defaultOutletId();
        $this->authorizeOutlet($outletId);
        $combo = MenuCombo::create(['outlet_id' => $outletId, 'name' => $data['name'], 'combo_price' => $data['combo_price'], 'active' => true]);

        // Produk jual otomatis agar kombo bisa di-checkout normal
        // (harga, KDS, resep mengikuti produk ini).
        $product = Product::create([
            'name' => $data['name'],
            'slug' => 'kombo-'.strtolower(substr(md5($data['name'].microtime()), 0, 10)),
            'selling_price' => $data['combo_price'],
            'current_stock' => 999999,
            'active' => true,
            'outlet_id' => $outletId,
            'is_menu_item' => true,
            'menu_type' => 'combo',
            'is_combo' => true,
        ]);
        $combo->update(['product_id' => $product->id]);

        return back()->with('success', 'Kombo dibuat dan bisa langsung dijual.');
    }

    public function storeComboItem(Request $request)
    {
        $data = $request->validate([
            'menu_combo_id' => 'required|integer|exists:menu_combos,id',
            'product_id' => 'required|integer|exists:products,id',
            'quantity' => 'nullable|integer|min:1|max:100',
        ]);
        $combo = MenuCombo::findOrFail($data['menu_combo_id']);
        $this->authorizeOutlet($combo->outlet_id, false);
        \App\Models\MenuComboItem::firstOrCreate([
            'menu_combo_id' => $combo->id,
            'product_id' => $data['product_id'],
        ], ['quantity' => $data['quantity'] ?? 1]);

        return back()->with('success', 'Isi kombo ditambah.');
    }

    public function deleteComboItem(int $id)
    {
        $item = \App\Models\MenuComboItem::with('combo')->findOrFail($id);
        $this->authorizeOutlet($item->combo->outlet_id, false);
        $item->delete();

        return back()->with('success', 'Isi kombo dihapus.');
    }

    // ── Ketersediaan & harga channel ─────────────────────────
    public function toggleSoldOut(int $id)
    {
        $product = Product::findOrFail($id);
        $this->authorizeOutlet($product->outlet_id, false);
        $product->update(['is_sold_out' => ! $product->is_sold_out]);

        return back()->with('success', $product->name.($product->is_sold_out ? ' ditandai HABIS.' : ' tersedia kembali.'));
    }

    public function storeChannelPrice(Request $request)
    {
        $data = $request->validate([
            'product_id' => 'required|integer|exists:products,id',
            'channel' => 'required|string|in:dine_in,takeaway,pickup,delivery,qr,counter,waiter,online',
            'price' => 'required|numeric|min:0|max:1000000000',
        ]);
        $product = Product::findOrFail($data['product_id']);
        $this->authorizeOutlet($product->outlet_id, false);
        \App\Models\MenuChannelPrice::updateOrCreate(
            ['product_id' => $product->id, 'product_variant_id' => null, 'channel' => $data['channel']],
            ['price' => $data['price'], 'active' => true]
        );

        return back()->with('success', 'Harga channel disimpan.');
    }

    public function deleteChannelPrice(int $id)
    {
        $row = \App\Models\MenuChannelPrice::findOrFail($id);
        $this->authorizeOutlet($row->product->outlet_id ?? null, false);
        $row->delete();

        return back()->with('success', 'Harga channel dihapus.');
    }

    public function storeAvailability(Request $request)
    {
        $data = $request->validate([
            'product_id' => 'required|integer|exists:products,id',
            'day_of_week' => 'nullable|string|in:mon,tue,wed,thu,fri,sat,sun',
            'start_time' => 'nullable|date_format:H:i',
            'end_time' => 'nullable|date_format:H:i|after:start_time',
            'available' => 'nullable|boolean',
        ]);
        $product = Product::findOrFail($data['product_id']);
        $this->authorizeOutlet($product->outlet_id, false);
        MenuAvailability::create([
            'product_id' => $product->id,
            'day_of_week' => $data['day_of_week'] ?? null,
            'start_time' => $data['start_time'] ?? null,
            'end_time' => $data['end_time'] ?? null,
            'available' => (bool) ($data['available'] ?? true),
            'sold_out' => false,
        ]);

        return back()->with('success', 'Jadwal ketersediaan disimpan.');
    }

    public function deleteAvailability(int $id)
    {
        $row = MenuAvailability::findOrFail($id);
        $this->authorizeOutlet($row->product->outlet_id ?? null, false);
        $row->delete();

        return back()->with('success', 'Jadwal dihapus.');
    }

    // ── Waiter ───────────────────────────────────────────────
    protected static function waiterPinLocked(int $outletId): bool
    {
        return (bool) \App\Models\SystemSetting::getValue('waiter_pin_hash', null, $outletId);
    }

    protected static function waiterUnlocked(int $outletId): bool
    {
        return (bool) session()->get('waiter_unlocked_'.$outletId, false);
    }

    protected static function waiterUnlock(int $outletId): void
    {
        session()->put('waiter_unlocked_'.$outletId, true);
    }

    public function waiterFloor(Request $request)
    {
        $data = \App\Services\Retail\RestaurantData::floorPlan($request);
        $outlets = \App\Models\Outlet::whereIn('id', auth()->user()->getAccessibleOutletIds())->get(['id', 'name']);
        $locked = [];
        foreach ($outlets as $o) {
            $locked[$o->id] = static::waiterPinLocked($o->id) && ! static::waiterUnlocked($o->id);
        }
        $data['locked'] = $locked;
        $data['canManagePin'] = (bool) auth()->user()->hasPermission('view-sistem');
        $data['outlets'] = $outlets;

        return view('app.pages.waiter', $data);
    }

    public function waiterSession(int $id)
    {
        $session = \App\Models\TableSession::findOrFail($id);
        $this->authorizeOutlet($session->outlet_id);
        if (static::waiterPinLocked($session->outlet_id) && ! static::waiterUnlocked($session->outlet_id)) {
            return view('app.pages.waiter-pin', ['session' => $session]);
        }
        $data = \App\Services\Retail\RestaurantData::waiterSession(request(), $session);

        return view('app.pages.waiter-session', $data);
    }

    public function unlockWaiterPin(Request $request)
    {
        $data = $request->validate([
            'outlet_id' => 'nullable|integer|exists:outlets,id',
            'session_id' => 'nullable|integer|exists:table_sessions,id',
            'pin' => 'required|string|max:20',
        ]);
        // Anti brute-force PIN: max 5x/menit per outlet+IP.
        $outletKey = (string) ($data['outlet_id'] ?? $data['session_id'] ?? 'x');
        $throttleKey = 'waiter-pin:' . $outletKey . ':' . $request->ip();
        if (\Illuminate\Support\Facades\RateLimiter::tooManyAttempts($throttleKey, 5)) {
            return back()->withErrors(['pin' => 'Terlalu banyak percobaan. Coba lagi ' . \Illuminate\Support\Facades\RateLimiter::availableIn($throttleKey) . ' detik.']);
        }
        $outletId = $data['outlet_id'] ?? null;
        $session = null;
        if (! empty($data['session_id'])) {
            $session = \App\Models\TableSession::findOrFail($data['session_id']);
            $outletId = $session->outlet_id;
        }
        $this->authorizeOutlet($outletId);
        $hash = (string) \App\Models\SystemSetting::getValue('waiter_pin_hash', '', (int) $outletId);
        if (! $hash || ! \Illuminate\Support\Facades\Hash::check($data['pin'], $hash)) {
            \Illuminate\Support\Facades\RateLimiter::hit($throttleKey, 60);
            return back()->withErrors(['pin' => 'PIN salah.']);
        }
        \Illuminate\Support\Facades\RateLimiter::clear($throttleKey);
        static::waiterUnlock((int) $outletId);

        if ($session) {
            return redirect('/app/resto/waiter/sessions/'.$session->id)->with('success', 'Perangkat waiter dibuka.');
        }

        return back()->with('success', 'Perangkat waiter dibuka.');
    }

    public function storeWaiterPin(Request $request)
    {
        abort_unless(auth()->user()->hasPermission('view-sistem'), 403);
        $data = $request->validate([
            'outlet_id' => 'required|integer|exists:outlets,id',
            'pin' => 'nullable|string|min:4|max:8',
        ]);
        $this->authorizeOutlet($data['outlet_id']);
        if (empty($data['pin'])) {
            \App\Models\SystemSetting::where('key', 'waiter_pin_hash')->where('outlet_id', $data['outlet_id'])->delete();
            session()->forget('waiter_unlocked_'.$data['outlet_id']);

            return back()->with('success', 'PIN waiter dinonaktifkan.');
        }
        \App\Models\SystemSetting::setValue('waiter_pin_hash', \Illuminate\Support\Facades\Hash::make($data['pin']), (int) $data['outlet_id']);

        return back()->with('success', 'PIN waiter disimpan.');
    }

    public function waiterAddItem(Request $request, int $id)
    {
        $data = $request->validate([
            'product_id' => 'required|integer|exists:products,id',
            'quantity' => 'required|integer|min:1|max:100',
            'item_notes' => 'nullable|string|max:500',
            'modifiers' => 'nullable|array',
        ]);
        $session = \App\Models\TableSession::findOrFail($id);
        $this->authorizeOutlet($session->outlet_id);
        if (static::waiterPinLocked($session->outlet_id) && ! static::waiterUnlocked($session->outlet_id)) {
            return back()->withErrors(['pin' => 'Buka kunci PIN waiter dulu.']);
        }
        if ($session->status !== 'open') {
            return back()->withErrors(['session' => 'Sesi sudah ditutup.']);
        }

        $modifiers = [];
        foreach ((array) ($data['modifiers'] ?? []) as $optionId => $flag) {
            if ($flag) {
                $modifiers[] = ['modifier_option_id' => (int) $optionId, 'quantity' => 1];
            }
        }

        $order = app(\App\Services\CheckoutService::class)->checkout([
            'outlet_id' => $session->outlet_id,
            'order_channel' => 'waiter',
            'dining_table_id' => $session->dining_table_id,
            'table_session_id' => $session->id,
            'guest_count' => $session->guest_count,
            'items' => [[
                'product_id' => $data['product_id'],
                'quantity' => $data['quantity'],
                'item_notes' => $data['item_notes'] ?? null,
                'modifiers' => $modifiers,
            ]],
            'payments' => [],
        ], (int) auth()->id());

        return back()->with('success', 'Order #'.$order->order_number.' dikirim ke dapur.');
    }

    // ── Batch & waste ──────────────────────────────────────
    // ── Transfer bahan antar outlet ────────────────────────
    public function transferMaterial(Request $request)
    {
        $data = $request->validate([
            'raw_material_id' => 'required|integer|exists:raw_materials,id',
            'to_outlet_id' => 'required|integer|exists:outlets,id',
            'quantity' => 'required|numeric|min:0.01|max:1000000000',
        ]);
        $material = \App\Models\RawMaterial::findOrFail($data['raw_material_id']);
        $this->authorizeOutlet($material->outlet_id);
        $this->authorizeOutlet($data['to_outlet_id']);
        if ((int) $data['to_outlet_id'] === (int) $material->outlet_id) {
            return back()->withErrors(['to_outlet_id' => 'Outlet tujuan sama dengan asal.']);
        }

        \Illuminate\Support\Facades\DB::transaction(function () use ($material, $data) {
            $transferNo = 'TRM-' . now()->format('Ymd') . '-' . strtoupper(substr(uniqid(), -4));
            \App\Services\RecipeService::deductMaterial(
                $material->outlet_id, $material->id, (float) $data['quantity'],
                'transfer_out', null, 'Transfer ke outlet #' . $data['to_outlet_id'] . " [{$transferNo}]"
            );
            \App\Models\IngredientMovement::where('raw_material_id', $material->id)
                ->where('outlet_id', $material->outlet_id)
                ->where('reference_type', 'transfer_out')
                ->whereNull('reference_id')
                ->latest('id')->limit(1)
                ->update(['reference_number' => $transferNo]);
            $dest = \App\Models\RawMaterial::where('outlet_id', $data['to_outlet_id'])
                ->where('code', $material->code)->first();
            if (! $dest) {
                $dest = $material->replicate(['current_stock']);
                $dest->outlet_id = $data['to_outlet_id'];
                $dest->current_stock = 0;
                $dest->save();
            }
            $dest->increment('current_stock', (float) $data['quantity']);
            \App\Models\IngredientMovement::create([
                'raw_material_id' => $dest->id,
                'outlet_id' => $dest->outlet_id,
                'type' => 'transfer_in',
                'quantity' => (float) $data['quantity'],
                'balance_after' => (float) $dest->fresh()->current_stock,
                'reference_type' => 'transfer',
                'reference_number' => $transferNo,
                'notes' => 'Transfer dari outlet #'.$material->outlet_id.' ('.$material->code.')',
                'created_by' => auth()->id(),
            ]);
        });

        return back()->with('success', 'Transfer bahan dicatat.');
    }

    public function storeBatch(Request $request)    {
        $data = $request->validate([
            'raw_material_id' => 'required|integer|exists:raw_materials,id',
            'quantity' => 'required|numeric|min:0.01|max:1000000000',
            'unit_cost' => 'required|numeric|min:0|max:1000000000',
            'received_date' => 'nullable|date',
            'expiry_date' => 'nullable|date|after_or_equal:today',
            'batch_number' => 'nullable|string|max:50',
            'notes' => 'nullable|string|max:255',
        ]);
        $material = \App\Models\RawMaterial::findOrFail($data['raw_material_id']);
        $this->authorizeOutlet($material->outlet_id);

        $batch = \Illuminate\Support\Facades\DB::transaction(function () use ($material, $data) {
            $batch = \App\Models\IngredientBatch::create([
                'raw_material_id' => $material->id,
                'outlet_id' => $material->outlet_id,
                'batch_number' => $data['batch_number'] ?? ('B-'.now()->format('Ymd').'-'.strtoupper(substr(uniqid(), -4))),
                'quantity_received' => $data['quantity'],
                'quantity_remaining' => $data['quantity'],
                'unit_cost' => $data['unit_cost'],
                'received_date' => $data['received_date'] ?? today(),
                'expiry_date' => $data['expiry_date'] ?? null,
                'status' => 'available',
            ]);
            $material->increment('current_stock', $data['quantity']);
            // Harga beli terakhir menjadi acuan food cost berikutnya.
            $material->update(['cost_per_unit' => $data['unit_cost']]);
            \App\Models\IngredientMovement::create([
                'raw_material_id' => $material->id,
                'outlet_id' => $material->outlet_id,
                'ingredient_batch_id' => $batch->id,
                'type' => 'purchase',
                'quantity' => $data['quantity'],
                'balance_after' => (float) $material->fresh()->current_stock,
                'notes' => 'Penerimaan batch '.$batch->batch_number.(($data['notes'] ?? null) ? ' — '.$data['notes'] : ''),
                'created_by' => auth()->id(),
            ]);

            return $batch;
        });

        return back()->with('success', 'Batch '.$batch->batch_number.' disimpan.');
    }

    public function storeWastage(Request $request)
    {
        $data = $request->validate([
            'raw_material_id' => 'required|integer|exists:raw_materials,id',
            'quantity' => 'required|numeric|min:0.01|max:1000000000',
            'waste_date' => 'required|date',
            'reason' => 'required|string|in:spoiled,overcooked,expired,customer_return,prep_waste,other',
            'notes' => 'nullable|string|max:255',
        ]);
        $material = \App\Models\RawMaterial::findOrFail($data['raw_material_id']);
        $this->authorizeOutlet($material->outlet_id);

        \Illuminate\Support\Facades\DB::transaction(function () use ($material, $data) {
            $cost = round((float) $data['quantity'] * (float) $material->cost_per_unit, 2);
            $wastage = \App\Models\FoodWastage::create([
                'outlet_id' => $material->outlet_id,
                'recorded_by' => auth()->id(),
                'waste_date' => $data['waste_date'],
                'reason' => $data['reason'],
                'notes' => $data['notes'] ?? null,
                'total_cost' => $cost,
                'status' => 'recorded',
            ]);
            \App\Models\FoodWastageItem::create([
                'food_wastage_id' => $wastage->id,
                'raw_material_id' => $material->id,
                'quantity' => $data['quantity'],
                'unit_id' => $material->unit_id,
                'unit_cost' => $material->cost_per_unit,
                'total_cost' => $cost,
            ]);
            \App\Services\RecipeService::deductMaterial(
                $material->outlet_id, $material->id, (float) $data['quantity'],
                'waste', $wastage->id, 'Waste '.$data['reason'].' #'.$wastage->id
            );
        });

        return back()->with('success', 'Waste dicatat, stok berkurang.');
    }

    // ── Panggilan pelayan ──────────────────────────────────
    public function updateCall(Request $request, int $id)
    {
        $call = \App\Models\WaiterCall::findOrFail($id);
        $this->authorizeOutlet($call->outlet_id);
        $action = $request->input('action', 'ack');
        if ($action === 'done') {
            $call->update(['status' => 'done', 'handled_by' => $call->handled_by ?? auth()->id(), 'resolved_at' => now()]);
        } elseif ($action === 'cancel') {
            $call->update(['status' => 'cancelled', 'resolved_at' => now()]);
        } else {
            $call->update(['status' => 'acknowledged', 'handled_by' => auth()->id(), 'acknowledged_at' => now()]);
        }

        return back()->with('success', 'Panggilan diperbarui.');
    }

    public function updatePositions(Request $request)
    {
        $data = $request->validate([
            'tables' => 'required|array|min:1|max:200',
            'tables.*.id' => 'required|integer|exists:dining_tables,id',
            'tables.*.pos_x' => 'required|integer|min:0|max:2000',
            'tables.*.pos_y' => 'required|integer|min:0|max:2000',
        ]);
        $count = 0;
        foreach ($data['tables'] as $row) {
            $table = DiningTable::find($row['id']);
            if (! $table) {
                continue;
            }
            $this->authorizeOutlet($table->outlet_id);
            $table->update(['pos_x' => $row['pos_x'], 'pos_y' => $row['pos_y']]);
            $count++;
        }

        return back()->with('success', $count.' posisi meja disimpan.');
    }

    public function callQr(Request $request, string $outletCode)
    {
        $outlet = \App\Models\Outlet::where('code', $outletCode)->where('active', true)->firstOrFail();
        $data = $request->validate([
            'table_code' => 'nullable|string|max:20',
            'call_type' => 'required|string|in:waiter,bill',
            'customer_name' => 'nullable|string|max:100',
        ]);
        // Anti-spam: satu panggilan aktif per meja + tipe.
        $table = null;
        if (! empty($data['table_code'])) {
            $table = \App\Models\DiningTable::where('outlet_id', $outlet->id)->where('code', $data['table_code'])->first();
        }
        $exists = \App\Models\WaiterCall::where('outlet_id', $outlet->id)
            ->when($table, fn ($q) => $q->where('dining_table_id', $table->id))
            ->where('call_type', $data['call_type'])
            ->where('status', 'waiting')
            ->where('created_at', '>', now()->subMinutes(10))
            ->exists();
        if ($exists) {
            return response()->json(['message' => 'Panggilan sudah diteruskan, pelayan segera datang.'], 200);
        }
        $session = $table ? \App\Models\TableSession::where('dining_table_id', $table->id)->where('status', 'open')->latest()->first() : null;
        $call = \App\Models\WaiterCall::create([
            'outlet_id' => $outlet->id,
            'dining_table_id' => $table?->id,
            'table_session_id' => $session?->id,
            'call_type' => $data['call_type'],
            'customer_name' => $data['customer_name'] ?? null,
            'status' => 'waiting',
        ]);

        return response()->json(['message' => $data['call_type'] === 'bill' ? 'Minta struk diteruskan ke kasir.' : 'Pelayan segera datang.', 'id' => $call->id], 201);
    }

    // ── Impor menu CSV ─────────────────────────────────────
    public function menuTemplate()
    {
        $rows = [
            ['nama', 'kategori', 'harga_jual', 'harga_modal', 'stok', 'satuan', 'tipe_menu', 'waktu_masak_menit', 'habis'],
            ['Ayam Geprek', 'Makanan', '15000', '8000', '100', 'Porsi', 'food', '10', '0'],
            ['Es Teh', 'Minuman', '5000', '1500', '100', 'Gelas', 'beverage', '2', '0'],
        ];
        $out = fopen('php://temp', 'r+');
        foreach ($rows as $r) {
            fputcsv($out, $r);
        }
        rewind($out);
        $csv = stream_get_contents($out);
        fclose($out);

        return response($csv, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="template-menu.csv"',
        ]);
    }

    public function importMenu(Request $request)
    {
        $data = $request->validate([
            'file' => 'required|file|mimes:csv,txt|max:5120',
        ]);
        $outletId = $this->defaultOutletId();
        $this->authorizeOutlet($outletId);

        $import = \App\Models\Import::create([
            'file_name' => $request->file('file')->getClientOriginalName(),
            'file_path' => $request->file('file')->store('imports'),
            'importer' => 'menu',
            'total_rows' => 0,
            'processed_rows' => 0,
            'successful_rows' => 0,
            'user_id' => auth()->id(),
        ]);

        $handle = fopen($request->file('file')->getRealPath(), 'r');
        $first = true;
        $total = 0;
        $success = 0;
        while (($row = fgetcsv($handle)) !== false) {
            if ($first) {
                $first = false;
                $joined = strtolower(implode(' ', $row));
                if (str_contains($joined, 'nama') || str_contains($joined, 'name')) {
                    continue;
                }
            }
            $row = array_map('trim', $row);
            if (count(array_filter($row, fn ($v) => $v !== '')) === 0) {
                continue;
            }
            $total++;
            try {
                $name = (string) ($row[0] ?? '');
                $price = (float) str_replace([',', ' '], '', $row[2] ?? 0);
                if ($name === '' || $price <= 0) {
                    throw new \Exception('Nama dan harga_jual wajib diisi.');
                }
                $category = null;
                $catName = trim((string) ($row[1] ?? ''));
                if ($catName !== '') {
                    $category = \App\Models\Category::firstOrCreate(
                        ['outlet_id' => $outletId, 'name' => $catName],
                        ['slug' => \Illuminate\Support\Str::slug($catName).'-'.substr(uniqid(), -4), 'active' => true]
                    );
                }
                $unit = null;
                $unitName = trim((string) ($row[5] ?? ''));
                if ($unitName !== '') {
                    $unit = \App\Models\Unit::firstOrCreate(
                        ['code' => strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $unitName), 0, 10) ?: 'PCS')],
                        ['name' => $unitName]
                    );
                }
                $menuType = strtolower(trim((string) ($row[6] ?? 'food')));
                if (! in_array($menuType, ['food', 'beverage', 'dessert', 'snack', 'combo'], true)) {
                    $menuType = 'food';
                }
                \App\Models\Product::create([
                    'name' => $name,
                    'category_id' => $category?->id,
                    'unit_id' => $unit?->id,
                    'outlet_id' => $outletId,
                    'selling_price' => $price,
                    'cost_price' => (float) str_replace([',', ' '], '', $row[3] ?? 0),
                    'current_stock' => (int) ($row[4] ?? 0),
                    'menu_type' => $menuType,
                    'preparation_time' => max(0, (int) ($row[7] ?? 0)),
                    'is_sold_out' => ((string) ($row[8] ?? '0')) === '1',
                    'is_menu_item' => true,
                    'active' => true,
                ]);
                $success++;
            } catch (\Throwable $e) {
                \App\Models\FailedImportRow::create([
                    'import_id' => $import->id,
                    'data' => array_slice($row, 0, 9),
                    'validation_error' => $e->getMessage(),
                ]);
            }
        }
        fclose($handle);
        $import->update(['total_rows' => $total, 'processed_rows' => $total, 'successful_rows' => $success, 'completed_at' => now()]);

        return back()->with('success', "Impor selesai: {$success}/{$total} menu masuk.");
    }

    // ── Zona tarif ─────────────────────────────────────────
    public function storeZone(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'fee' => 'required|numeric|min:0|max:100000000',
            'min_order' => 'nullable|numeric|min:0|max:1000000000',
        ]);
        $outletId = $this->defaultOutletId();
        $this->authorizeOutlet($outletId);
        \App\Models\DeliveryZone::create([
            'outlet_id' => $outletId, 'name' => $data['name'],
            'fee' => $data['fee'], 'min_order' => $data['min_order'] ?? 0, 'active' => true,
        ]);

        return back()->with('success', 'Zona delivery disimpan.');
    }

    public function deleteZone(int $id)
    {
        $zone = \App\Models\DeliveryZone::findOrFail($id);
        $this->authorizeOutlet($zone->outlet_id);
        $zone->delete();

        return back()->with('success', 'Zona dihapus.');
    }

    // ── Antar (delivery) ───────────────────────────────────
    public function assignDriver(Request $request, int $id)
    {
        $data = $request->validate(['driver_id' => 'required|integer|exists:users,id']);
        $delivery = \App\Models\Delivery::findOrFail($id);
        $this->authorizeOutlet($delivery->outlet_id);
        $delivery->update(['driver_id' => $data['driver_id']]);
        $fulfillment = \App\Models\OrderFulfillment::where('order_id', $delivery->order_id)->where('fulfillment_type', 'delivery')->latest()->first();
        $fulfillment?->update(['driver_id' => $data['driver_id'], 'status' => 'assigned', 'assigned_at' => now()]);

        return back()->with('success', 'Kurir ditetapkan.');
    }

    public function advanceDelivery(int $id)
    {
        $delivery = \App\Models\Delivery::findOrFail($id);
        $this->authorizeOutlet($delivery->outlet_id);
        $next = match ($delivery->status) {
            'pending' => ['status' => 'packed', 'packed_at' => now(), 'fstatus' => 'preparing'],
            'packed' => ['status' => 'shipped', 'shipped_at' => now(), 'fstatus' => 'on_the_way'],
            'shipped' => ['status' => 'delivered', 'delivered_at' => now(), 'fstatus' => 'delivered'],
            default => null,
        };
        abort_if($next === null, 422, 'Pengiriman sudah final.');
        $delivery->update(['status' => $next['status'], 'packed_at' => $next['packed_at'] ?? $delivery->packed_at, 'shipped_at' => $next['shipped_at'] ?? $delivery->shipped_at, 'delivered_at' => $next['delivered_at'] ?? $delivery->delivered_at]);
        \App\Models\OrderFulfillment::where('order_id', $delivery->order_id)->where('fulfillment_type', 'delivery')
            ->update(['status' => $next['fstatus'], 'completed_at' => $next['fstatus'] === 'delivered' ? now() : null]);

        return back()->with('success', 'Pengiriman → '.$next['status'].'.');
    }

    // ── Resep ────────────────────────────────────────────
    public function distributeTip(Request $request)
    {
        $data = $request->validate([
            'outlet_id' => 'required|integer|exists:outlets,id',
            'user_id' => 'required|integer|exists:users,id',
            'amount' => 'required|numeric|min:1|max:1000000000',
            'distribution_date' => 'nullable|date',
            'notes' => 'nullable|string|max:255',
        ]);
        $this->authorizeOutlet($data['outlet_id']);
        \App\Models\TipDistribution::create([
            'outlet_id' => $data['outlet_id'],
            'user_id' => $data['user_id'],
            'amount' => $data['amount'],
            'distribution_date' => $data['distribution_date'] ?? today(),
            'distributed_by' => auth()->id(),
            'notes' => $data['notes'] ?? null,
        ]);

        return back()->with('success', 'Pembagian tip dicatat.');
    }

    public function storeRecipe(Request $request)
    {
        $data = $request->validate([
            'product_id' => 'required|integer|exists:products,id',
            'name' => 'required|string|max:150',
            'yield_quantity' => 'nullable|numeric|min:0.01|max:1000000',
        ]);
        $product = Product::findOrFail($data['product_id']);
        $this->authorizeOutlet($product->outlet_id, false);

        \Illuminate\Support\Facades\DB::transaction(function () use ($data, $product) {
            $header = \App\Models\RecipeHeader::create([
                'product_id' => $product->id,
                'name' => $data['name'],
                'yield_quantity' => $data['yield_quantity'] ?? 1,
                'status' => 'active',
            ]);
            $version = \App\Models\RecipeVersion::create([
                'recipe_header_id' => $header->id,
                'version_number' => 1,
                'yield_quantity' => $data['yield_quantity'] ?? 1,
                'status' => 'draft',
                'created_by' => auth()->id(),
            ]);
            foreach (\App\Models\RecipeItem::where('product_id', $product->id)->whereNull('recipe_version_id')->get() as $legacy) {
                $legacy->update(['recipe_version_id' => $version->id]);
            }
        });

        return back()->with('success', 'Resep dibuat (draft v1). Tambahkan bahan.');
    }

    public function storeRecipeItem(Request $request)
    {
        $data = $request->validate([
            'recipe_version_id' => 'required|integer|exists:recipe_versions,id',
            'raw_material_id' => 'required|integer|exists:raw_materials,id',
            'quantity' => 'required|numeric|min:0.0001|max:1000000000',
            'waste_percent' => 'nullable|numeric|min:0|max:100',
            'is_optional' => 'nullable|boolean',
        ]);
        $version = \App\Models\RecipeVersion::with('header')->findOrFail($data['recipe_version_id']);
        $material = \App\Models\RawMaterial::findOrFail($data['raw_material_id']);
        $this->authorizeOutlet($material->outlet_id, false);
        if ($version->status !== 'draft') {
            return back()->withErrors(['version' => 'Hanya versi draft yang bisa diubah.']);
        }

        \App\Models\RecipeItem::create([
            'product_id' => $version->header->product_id,
            'raw_material_id' => $material->id,
            'recipe_version_id' => $version->id,
            'unit_id' => $material->unit_id,
            'quantity' => $data['quantity'],
            'waste_percent' => $data['waste_percent'] ?? 0,
            'is_optional' => (bool) ($data['is_optional'] ?? false),
        ]);
        RecipeService::calculateVersionCost($version);

        return back()->with('success', 'Bahan ditambah, costing diperbarui.');
    }

    public function approveRecipe(int $id)
    {
        $version = \App\Models\RecipeVersion::with('header')->findOrFail($id);
        \Illuminate\Support\Facades\DB::transaction(function () use ($version) {
            \App\Models\RecipeVersion::where('recipe_header_id', $version->recipe_header_id)
                ->where('status', 'active')->update(['status' => 'archived']);
            $version->update(['status' => 'active', 'approved_by' => auth()->id(), 'approved_at' => now()]);
            RecipeService::calculateVersionCost($version->fresh());
        });

        return back()->with('success', 'Resep v'.$version->version_number.' diaktifkan.');
    }

    public function recalcRecipe(int $id)    {
        $version = RecipeVersion::findOrFail($id);
        RecipeService::calculateVersionCost($version);

        return back()->with('success', 'Costing dihitung ulang: Rp '.number_format($version->fresh()->cost_per_serving, 0, ',', '.').'/porsi.');
    }
}
