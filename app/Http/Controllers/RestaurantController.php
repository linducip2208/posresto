<?php

namespace App\Http\Controllers;

use App\Models\DiningTable;
use App\Models\KitchenTicket;
use App\Models\KitchenTicketItem;
use App\Models\MenuCombo;
use App\Models\MenuItemModifierGroup;
use App\Models\ModifierGroup;
use App\Models\ModifierOption;
use App\Models\RecipeVersion;
use App\Models\Reservation;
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

    public function recallTicket(int $id)
    {
        $ticket = KitchenTicket::findOrFail($id);
        $this->authorizeOutlet($ticket->outlet_id);
        KitchenService::recallTicket($ticket, (int) auth()->id());

        return back()->with('success', 'Tiket '.$ticket->ticket_number.' di-recall.');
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
        $rsv->update(['status' => $data['status']]);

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

    public function attachModifier(Request $request)
    {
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
        MenuCombo::create(['outlet_id' => $outletId, 'name' => $data['name'], 'combo_price' => $data['combo_price'], 'active' => true]);

        return back()->with('success', 'Kombo dibuat. Tambahkan isi lewat API.');
    }

    // ── Waiter ───────────────────────────────────────────────
    public function waiterSession(int $id)
    {
        $session = \App\Models\TableSession::findOrFail($id);
        $this->authorizeOutlet($session->outlet_id);
        $data = \App\Services\Retail\RestaurantData::waiterSession(request(), $session);

        return view('app.pages.waiter-session', $data);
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
    public function storeBatch(Request $request)
    {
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

    // ── Resep ────────────────────────────────────────────
    public function recalcRecipe(int $id)    {
        $version = RecipeVersion::findOrFail($id);
        RecipeService::calculateVersionCost($version);

        return back()->with('success', 'Costing dihitung ulang: Rp '.number_format($version->fresh()->cost_per_serving, 0, ',', '.').'/porsi.');
    }
}
