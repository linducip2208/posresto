<?php

namespace App\Services\Retail;

use App\Models\DiningArea;
use App\Models\DiningTable;
use App\Models\KitchenStation;
use App\Models\KitchenTicket;
use App\Models\MenuAvailability;
use App\Models\MenuCombo;
use App\Models\ModifierGroup;
use App\Models\Product;
use App\Models\RecipeHeader;
use App\Models\Reservation;
use App\Models\TableSession;
use App\Models\WaitingList;
use Illuminate\Http\Request;

/**
 * Data provider halaman resto /app/* — 100% data asli, outlet-scope otomatis.
 */
class RestaurantData
{
    protected static function outletId(Request $r): ?int
    {
        $id = (int) $r->get('outlet_id', 0);

        return $id > 0 ? $id : null;
    }

    protected static function applyOutlet($query, Request $r)
    {
        $outletId = static::outletId($r);
        if ($outletId) {
            $query->where('outlet_id', $outletId);
        }

        return $query;
    }

    public static function floorPlan(Request $r): array
    {
        $areas = static::applyOutlet(DiningArea::with(['tables' => fn ($q) => $q->orderBy('sort_order')])->orderBy('sort_order'), $r)->get();
        $openSessions = static::applyOutlet(TableSession::with(['table', 'orders'])->where('status', 'open')->latest(), $r)->take(100)->get();
        $tables = static::applyOutlet(DiningTable::query()->orderBy('sort_order'), $r)->get();

        $stats = [
            'total' => $tables->count(),
            'available' => $tables->where('status', 'available')->count(),
            'occupied' => $tables->where('status', 'occupied')->count(),
            'reserved' => $tables->where('status', 'reserved')->count(),
            'open_sessions' => $openSessions->count(),
        ];

        return compact('areas', 'tables', 'openSessions', 'stats');
    }

    public static function kitchenDisplay(Request $r): array
    {
        $stationId = (int) $r->get('station_id', 0);
        $status = (string) $r->get('status', 'active');

        $stations = KitchenStation::orderBy('sort_order')->get();

        $tickets = KitchenTicket::with(['items.orderItem', 'station', 'order.tableSession'])
            ->when($stationId > 0, fn ($q) => $q->where('kitchen_station_id', $stationId))
            ->when($status === 'active', fn ($q) => $q->whereIn('status', ['new', 'accepted', 'preparing']))
            ->when($status === 'ready', fn ($q) => $q->where('status', 'ready'))
            ->when($status === 'done', fn ($q) => $q->whereIn('status', ['served', 'cancelled']))
            ->latest()->take(100)->get();

        $stats = [
            'new' => KitchenTicket::whereIn('status', ['new', 'accepted'])->count(),
            'preparing' => KitchenTicket::where('status', 'preparing')->count(),
            'ready' => KitchenTicket::where('status', 'ready')->count(),
            'delayed' => KitchenTicket::where('is_delayed', true)->whereIn('status', ['new', 'accepted', 'preparing'])->count(),
        ];

        return compact('stations', 'tickets', 'stats', 'stationId', 'status');
    }

    public static function reservations(Request $r): array
    {
        $date = $r->get('date', today()->toDateString());
        $reservations = static::applyOutlet(
            Reservation::with(['table', 'guests'])->where('reservation_date', $date)->latest(),
            $r
        )->take(100)->get();
        $waiting = static::applyOutlet(WaitingList::whereIn('status', ['waiting', 'called'])->orderBy('queued_at'), $r)->take(100)->get();
        $tables = static::applyOutlet(DiningTable::where('active', true)->orderBy('sort_order'), $r)->get();

        return compact('reservations', 'waiting', 'tables', 'date');
    }

    public static function menuModifiers(Request $r): array
    {
        $groups = ModifierGroup::with('options')->orderBy('sort_order')->get();
        $combos = MenuCombo::with('items.product')->latest()->take(50)->get();
        $products = Product::where('active', true)->orderBy('name')->take(200)->get(['id', 'name', 'selling_price']);
        $availability = MenuAvailability::with('product')->latest()->take(100)->get();

        return compact('groups', 'combos', 'products', 'availability');
    }

    public static function recipes(Request $r): array
    {
        $headers = RecipeHeader::with(['product', 'versions' => fn ($q) => $q->latest()->take(3)])->latest()->take(100)->get();

        return compact('headers');
    }
}
