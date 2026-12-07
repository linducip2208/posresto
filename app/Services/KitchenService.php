<?php

namespace App\Services;

use App\Models\KitchenStation;
use App\Models\KitchenTicket;
use App\Models\KitchenTicketEvent;
use App\Models\KitchenTicketItem;
use App\Models\MenuItemStation;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Kitchen Display System: routing per stasiun, status parsial, recall.
 * Status tiket independen dari status bayar (aturan KDS).
 */
class KitchenService
{
    public const FLOW = ['new', 'accepted', 'preparing', 'ready', 'served'];

    /** Transisi yang diizinkan (tiket tidak boleh mundur/lompat). */
    public const TRANSITIONS = [
        'new' => ['accepted', 'preparing', 'ready', 'cancelled'],
        'accepted' => ['preparing', 'ready', 'cancelled'],
        'preparing' => ['ready', 'cancelled'],
        'ready' => ['served', 'cancelled'],
        'served' => [],
        'cancelled' => [],
    ];

    public const ITEM_TRANSITIONS = [
        'new' => ['preparing', 'ready', 'served', 'cancelled'],
        'preparing' => ['ready', 'served', 'cancelled'],
        'ready' => ['served', 'cancelled'],
        'served' => [],
        'cancelled' => [],
    ];

    /** Buat tiket dapur per stasiun dari sebuah order. Idempotent per order. */
    public static function routeOrder(Order $order): array
    {
        return DB::transaction(function () use ($order) {
            $order->loadMissing('orderItems.product');

            $existing = KitchenTicket::where('order_id', $order->id)->whereNotIn('status', ['cancelled'])->exists();
            if ($existing) {
                return KitchenTicket::where('order_id', $order->id)->get()->all();
            }

            $byStation = [];
            $unstationed = [];
            foreach ($order->orderItems as $item) {
                $stationIds = MenuItemStation::where('product_id', $item->product_id)->pluck('kitchen_station_id')->all();
                if (empty($stationIds)) {
                    $unstationed[] = $item;
                } else {
                    foreach ($stationIds as $sid) {
                        $byStation[$sid][] = $item;
                    }
                }
            }

            $tickets = [];
            foreach ($byStation as $stationId => $items) {
                $tickets[] = static::createTicket($order, (int) $stationId, $items);
            }

            if (! empty($unstationed)) {
                $default = KitchenStation::where('outlet_id', $order->outlet_id)->where('active', true)->orderBy('sort_order')->first();
                $tickets[] = static::createTicket($order, $default?->id, $unstationed);
            }

            return $tickets;
        });
    }

    protected static function createTicket(Order $order, ?int $stationId, array $items): KitchenTicket
    {
        $ticket = KitchenTicket::create([
            'ticket_number' => static::nextTicketNumber($order->outlet_id),
            'order_id' => $order->id,
            'outlet_id' => $order->outlet_id,
            'kitchen_station_id' => $stationId,
            'table_session_id' => $order->table_session_id,
            'status' => 'new',
            'priority' => 'normal',
            'notes' => $order->order_notes,
        ]);

        foreach ($items as $item) {
            /** @var OrderItem $item */
            KitchenTicketItem::create([
                'kitchen_ticket_id' => $ticket->id,
                'order_item_id' => $item->id,
                'product_id' => $item->product_id,
                'product_name_snapshot' => $item->product_name_snapshot ?? $item->product?->name ?? 'Item',
                'quantity' => $item->quantity,
                'status' => 'new',
                'notes' => $item->item_notes,
            ]);
        }

        KitchenTicketEvent::create(['kitchen_ticket_id' => $ticket->id, 'to_status' => 'new', 'notes' => 'Tiket dibuat otomatis dari order #'.$order->order_number]);

        return $ticket;
    }

    /** Transisi status tiket mengikuti matriks (dilarang lompat/mundur). */
    public static function advanceTicket(KitchenTicket $ticket, string $to, ?int $userId, ?string $notes = null): KitchenTicket
    {
        $allowed = array_merge(self::FLOW, ['cancelled']);

        if (! in_array($to, $allowed, true)) {
            throw ValidationException::withMessages(['status' => 'Status tidak dikenal.']);
        }

        return DB::transaction(function () use ($ticket, $to, $userId, $notes) {
            $ticket = KitchenTicket::whereKey($ticket->id)->lockForUpdate()->firstOrFail();
            $from = $ticket->status;
            if (! in_array($to, self::TRANSITIONS[$from] ?? [], true)) {
                throw ValidationException::withMessages(['status' => "Transisi {$from} → {$to} tidak diizinkan."]);
            }
            $ticket->update(array_filter([
                'status' => $to,
                'accepted_at' => $to === 'accepted' ? now() : $ticket->accepted_at,
                'ready_at' => $to === 'ready' ? now() : $ticket->ready_at,
                'served_at' => $to === 'served' ? now() : $ticket->served_at,
                'completed_at' => in_array($to, ['served', 'cancelled'], true) ? now() : $ticket->completed_at,
                'is_delayed' => $to === 'cancelled' ? $ticket->is_delayed : $ticket->is_delayed,
            ], fn ($v) => $v !== null) + ['status' => $to]);

            KitchenTicketEvent::create([
                'kitchen_ticket_id' => $ticket->id,
                'user_id' => $userId,
                'from_status' => $from,
                'to_status' => $to,
                'notes' => $notes,
            ]);

            if (in_array($to, ['ready', 'served'], true)) {
                static::syncOrderItemProduction($ticket);
            }

            if ($to === 'cancelled') {
                $ticket->items()->update(['status' => 'cancelled']);
            }

            return $ticket->fresh();
        });
    }

    /** Update parsial per item tiket (partial completion). */
    public static function updateTicketItem(KitchenTicketItem $item, array $data, ?int $userId): KitchenTicketItem
    {
        return DB::transaction(function () use ($item, $data, $userId) {
            $item = KitchenTicketItem::whereKey($item->id)->lockForUpdate()->firstOrFail();
            $newStatus = $data['status'] ?? $item->status;
            if ($newStatus !== $item->status && ! in_array($newStatus, self::ITEM_TRANSITIONS[$item->status] ?? [], true)) {
                throw ValidationException::withMessages(['status' => "Transisi item {$item->status} → {$newStatus} tidak diizinkan."]);
            }
            if (isset($data['completed_quantity']) && (float) $data['completed_quantity'] > (float) $item->quantity) {
                throw ValidationException::withMessages(['completed_quantity' => 'Selesai tidak boleh melebihi qty tiket.']);
            }
            $item->update([
                'completed_quantity' => $data['completed_quantity'] ?? $item->completed_quantity,
                'status' => $newStatus,
                'notes' => $data['notes'] ?? $item->notes,
            ]);

            KitchenTicketEvent::create([
                'kitchen_ticket_id' => $item->kitchen_ticket_id,
                'user_id' => $userId,
                'from_status' => $item->ticket->status,
                'to_status' => $item->ticket->status,
                'notes' => 'Item '.$item->product_name_snapshot.' → '.$item->status.' ('.$item->completed_quantity.'/'.$item->quantity.')',
            ]);

            static::syncOrderItemProduction($item->ticket);

            return $item->fresh();
        });
    }

    /** Recall tiket served kembali ke preparing (misal komplain). */
    public static function recallTicket(KitchenTicket $ticket, ?int $userId, ?string $notes = null): KitchenTicket
    {
        return DB::transaction(function () use ($ticket, $userId, $notes) {
            $ticket = KitchenTicket::whereKey($ticket->id)->lockForUpdate()->firstOrFail();
            if ($ticket->status !== 'served') {
                throw ValidationException::withMessages(['status' => 'Hanya tiket served yang bisa di-recall.']);
            }
            $ticket->update(['status' => 'preparing', 'served_at' => null, 'completed_at' => null]);
            KitchenTicketEvent::create([
                'kitchen_ticket_id' => $ticket->id,
                'user_id' => $userId,
                'from_status' => 'served',
                'to_status' => 'preparing',
                'notes' => $notes ?? 'Recall tiket',
            ]);

            return $ticket->fresh();
        });
    }

    /** Sinkron status produksi order_items dari tiket. Order dianggap served hanya jika SEMUA tiket served. */
    protected static function syncOrderItemProduction(KitchenTicket $ticket): void
    {
        $ticket->loadMissing('items.orderItem');
        foreach ($ticket->items as $ti) {
            $orderItem = $ti->orderItem;
            if (! $orderItem) {
                continue;
            }
            $map = ['new' => 'new', 'preparing' => 'preparing', 'ready' => 'ready', 'served' => 'served', 'cancelled' => 'cancelled'];
            if (isset($map[$ti->status]) && $orderItem->production_status !== $map[$ti->status]) {
                $orderItem->update(['production_status' => $map[$ti->status]]);
            }
        }
    }

    /** Tandai tiket terlambat melebihi SLA menit. */
    public static function flagDelayed(int $outletId, int $slaMinutes = 15): int
    {
        return KitchenTicket::where('outlet_id', $outletId)
            ->whereIn('status', ['new', 'accepted', 'preparing'])
            ->where('created_at', '<', now()->subMinutes($slaMinutes))
            ->where('is_delayed', false)
            ->update(['is_delayed' => true]);
    }

    protected static function nextTicketNumber(int $outletId): string
    {
        $date = now()->format('Ymd');
        $base = KitchenTicket::where('outlet_id', $outletId)->whereDate('created_at', today())->count();

        for ($i = 1; $i <= 5; $i++) {
            $candidate = sprintf('KDS-%d-%s-%04d', $outletId, $date, $base + $i);
            if (! KitchenTicket::where('ticket_number', $candidate)->exists()) {
                return $candidate;
            }
        }

        return sprintf('KDS-%d-%s-%04d-%s', $outletId, $date, $base + 1, strtoupper(substr(uniqid(), -4)));
    }
}
