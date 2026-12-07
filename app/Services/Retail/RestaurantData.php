<?php

namespace App\Services\Retail;

use App\Models\DiningArea;
use App\Models\DiningTable;
use App\Models\FoodWastage;
use App\Models\IngredientBatch;
use App\Models\IngredientMovement;
use App\Models\KitchenStation;
use App\Models\KitchenTicket;
use App\Models\MenuAvailability;
use App\Models\MenuCombo;
use App\Models\ModifierGroup;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\RecipeHeader;
use App\Models\Reservation;
use App\Models\TableSession;
use App\Models\WaiterCall;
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
        $openCalls = static::applyOutlet(WaiterCall::with('table')->where('status', 'waiting')->latest()->take(50), $r)->get();

        return compact('areas', 'tables', 'openSessions', 'stats', 'openCalls');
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
        $printers = \App\Models\KitchenPrinterSetting::with('station')->latest()->take(50)->get();

        return compact('stations', 'tickets', 'stats', 'stationId', 'status', 'printers');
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
        $products = Product::where('active', true)->orderBy('name')->take(200)->get(['id', 'name', 'selling_price', 'is_sold_out']);
        $availability = MenuAvailability::with('product')->latest()->take(100)->get();
        $channelPrices = \App\Models\MenuChannelPrice::with('product')->latest()->take(100)->get();
        $channels = ['dine_in' => 'Dine-in', 'takeaway' => 'Takeaway', 'delivery' => 'Delivery', 'qr' => 'QR', 'online' => 'Online'];

        return compact('groups', 'combos', 'products', 'availability', 'channelPrices', 'channels');
    }

    public static function recipes(Request $r): array
    {
        $headers = RecipeHeader::with(['product', 'versions' => fn ($q) => $q->withCount('preparations')->latest()->take(3)])->latest()->take(100)->get();
        $draftVersions = \App\Models\RecipeVersion::with('header.product')->where('status', 'draft')->latest()->take(50)->get();
        $materials = \App\Models\RawMaterial::orderBy('name')->take(300)->get(['id', 'name', 'cost_per_unit']);
        $menus = Product::where('active', true)->where('is_menu_item', true)->orderBy('name')->take(300)->get(['id', 'name']);

        return compact('headers', 'draftVersions', 'materials', 'menus');
    }

    public static function waiterSession(Request $r, TableSession $session): array
    {
        $session->load(['table.area', 'orders.orderItems.modifiers', 'orders.payments']);
        $menu = Product::with(['modifierGroups.modifierGroup.options'])
            ->where('active', true)
            ->where('is_menu_item', true)
            ->where(function ($q) use ($session) {
                $q->whereNull('outlet_id')->orWhere('outlet_id', $session->outlet_id);
            })
            ->where('is_sold_out', false)
            ->orderBy('name')->take(300)->get();

        return compact('session', 'menu');
    }

    public static function restoReports(Request $r): array
    {
        $from = (string) ($r->get('from', today()->toDateString()));
        $to = (string) ($r->get('to', today()->toDateString()));

        // Batas 93 hari seperti laporan existing (anti OOM).
        try {
            if (\Carbon\Carbon::parse($from)->diffInDays(\Carbon\Carbon::parse($to)) > 93) {
                $from = $to;
            }
        } catch (\Throwable) {
            $from = $to = today()->toDateString();
        }

        $orders = static::applyOutlet(
            Order::with('user')->whereDate('created_at', '>=', $from)->whereDate('created_at', '<=', $to),
            $r
        )->get();

        $completed = $orders->where('order_status', 'completed');
        $gross = (float) $completed->sum('subtotal');
        $discount = (float) $completed->sum('discount_amount');
        $tax = (float) $completed->sum('tax_amount');
        $service = (float) $completed->sum('service_charge_amount');
        $tips = (float) $completed->sum('tip_amount');
        $net = (float) $completed->sum('total_amount');

        $byChannel = $completed->groupBy('order_channel')->map(fn ($g) => [
            'count' => $g->count(), 'total' => (float) $g->sum('total_amount'),
        ])->sortDesc();

        $byHour = $completed->groupBy(fn ($o) => $o->created_at->format('H:00'))->map(fn ($g) => [
            'count' => $g->count(), 'total' => (float) $g->sum('total_amount'),
        ])->sortKeys();

        $orderIds = $completed->pluck('id');
        $byMenu = \App\Models\OrderItem::whereIn('order_id', $orderIds)
            ->selectRaw('product_id, SUM(quantity) qty, SUM(subtotal) total')
            ->groupBy('product_id')->orderByDesc('qty')->take(10)->get()
            ->loadMissing('product');

        // Kecepatan laris per jam: matriks jam × menu + top menu tiap jam +
        // laju tercepat (qty ÷ jam berbeda saat menu itu terjual).
        $itemsByHour = \App\Models\OrderItem::whereIn('order_id', $orderIds)
            ->with('product')->get()
            ->groupBy(fn ($i) => $i->created_at->format('H:00'));
        $topMenuPerHour = $itemsByHour->map(function ($g) {
            $top = $g->groupBy('product_id')->map(fn ($gg) => (float) $gg->sum('quantity'))->sortDesc();
            $pid = $top->keys()->first();
            $prod = $g->firstWhere('product_id', $pid)?->product;
            return ['product_id' => $pid, 'name' => $prod?->name ?? ('#' . $pid), 'qty' => $top->first() ?? 0];
        })->sortKeys();
        $topProductIds = $byMenu->pluck('product_id')->take(8)->all();
        $menuHour = $itemsByHour->map(function ($g) use ($topProductIds) {
            $per = $g->whereIn('product_id', $topProductIds)->groupBy('product_id')
                ->map(fn ($gg) => (float) $gg->sum('quantity'));
            $row = [];
            foreach ($topProductIds as $pid) {
                $row[$pid] = $per->get($pid, 0);
            }

            return $row;
        })->sortKeys();
        $topNames = \App\Models\Product::whereIn('id', $topProductIds)->pluck('name', 'id')->toArray();
        // Laju tercepat dihitung di PHP (portabel sqlite/MySQL): qty ÷ jam
        // berbeda saat menu itu terjual.
        $fastest = \App\Models\OrderItem::whereIn('order_id', $orderIds)->with('product')->get()
            ->groupBy('product_id')->map(function ($g, $pid) {
                $hours = $g->map(fn ($i) => $i->created_at->format('Y-m-d H'))->unique()->count();
                $hours = max(1, $hours);
                $qty = (float) $g->sum('quantity');
                $prod = $g->first()?->product;

                return [
                    'product_id' => $pid,
                    'name' => $prod?->name ?? ('#' . $pid),
                    'qty' => $qty,
                    'hours' => $hours,
                    'rate' => round($qty / $hours, 1),
                ];
            })->sortByDesc('rate')->take(10)->values();

        $byWaiter = $completed->groupBy(fn ($o) => $o->user?->name ?? '—')->map(fn ($g) => [
            'count' => $g->count(), 'total' => (float) $g->sum('total_amount'),
        ])->sortDesc()->take(10);

        $consumeQty = (float) \App\Models\IngredientMovement::where('type', 'consume')
            ->whereBetween('created_at', [$from.' 00:00:00', $to.' 23:59:59'])->sum('quantity');
        $wasteCost = (float) \App\Models\FoodWastage::whereBetween('waste_date', [$from, $to])->sum('total_cost');
        $refunds = (float) $orders->where('order_status', 'cancelled')->sum('total_amount');
        $tipRows = static::applyOutlet(
            \App\Models\TipDistribution::with('waiter')->whereBetween('distribution_date', [$from, $to])->latest()->take(50),
            $r
        )->get();
        $waiters = \App\Models\User::where('active', true)->orderBy('name')->take(200)->get(['id', 'name']);
        $outletId = static::outletId($r) ?? (int) (auth()->user()?->getAccessibleOutletIds()[0] ?? 0);

        // Kinerja dapur: rata-rata menit new → ready per stasiun.
        $kitchenPerf = \App\Models\KitchenTicket::with('station')
            ->whereNotNull('ready_at')
            ->whereBetween('created_at', [$from.' 00:00:00', $to.' 23:59:59'])
            ->when($outletId > 0, fn ($q) => $q->where('outlet_id', $outletId))
            ->get()
            ->groupBy(fn ($t) => $t->station?->name ?? 'Tanpa stasiun')
            ->map(fn ($g) => [
                'count' => $g->count(),
                'avg_minutes' => round($g->avg(fn ($t) => $t->accepted_at ? $t->ready_at->diffInMinutes($t->accepted_at) : $t->ready_at->diffInMinutes($t->created_at)), 1),
            ])->sortByDesc('count')->take(10);

        // Turnover meja: durasi sesi closed + jumlah tamu.
        $sessions = static::applyOutlet(
            \App\Models\TableSession::where('status', 'closed')
                ->whereBetween('opened_at', [$from.' 00:00:00', $to.' 23:59:59']),
            $r
        )->get();
        $turnover = [
            'sessions' => $sessions->count(),
            'guests' => (int) $sessions->sum('guest_count'),
            'avg_minutes' => $sessions->count() ? round($sessions->avg(fn ($s) => $s->closed_at && $s->opened_at ? $s->closed_at->diffInMinutes($s->opened_at) : 0), 1) : 0,
        ];

        // Varian food cost: teoritis (resep aktif x qty terjual) vs aktual (ledger consume).
        $theoretical = 0.0;
        $soldItems = \App\Models\OrderItem::whereIn('order_id', $orderIds)->with('product.recipeHeaders.versions')->get();
        foreach ($soldItems as $si) {
            $hv = $si->product?->recipeHeaders->firstWhere('status', 'active')?->versions->where('status', 'active')->sortByDesc('version_number')->first()
                ?? $si->product?->recipeHeaders->first()?->versions->sortByDesc('version_number')->first();
            if ($hv) {
                $theoretical += (float) $hv->cost_per_serving * (float) $si->quantity;
            }
        }
        $actual = (float) \App\Models\IngredientMovement::with('rawMaterial')->where('type', 'consume')
            ->whereBetween('created_at', [$from.' 00:00:00', $to.' 23:59:59'])
            ->when($outletId > 0, fn ($q) => $q->where('outlet_id', $outletId))
            ->get()
            ->sum(fn ($m) => (float) $m->quantity * (float) ($m->rawMaterial?->cost_per_unit ?? 0));
        $foodCost = ['theoretical' => round($theoretical, 2), 'actual' => round($actual, 2), 'variance' => round($actual - $theoretical, 2)];

        $stats = compact('gross', 'discount', 'tax', 'service', 'tips', 'net');

        return compact('from', 'to', 'stats', 'byChannel', 'byHour', 'byMenu', 'byWaiter', 'consumeQty', 'wasteCost', 'refunds', 'tipRows', 'waiters', 'outletId', 'kitchenPerf', 'turnover', 'foodCost', 'topMenuPerHour', 'menuHour', 'topNames', 'fastest');
    }

    public static function ingredientBatches(Request $r): array
    {
        $batches = static::applyOutlet(
            IngredientBatch::with('rawMaterial')->orderBy('expiry_date')->latest('id'),
            $r
        )->take(150)->get();
        $materials = \App\Models\RawMaterial::with('unit')->orderBy('name')->take(300)->get();
        $outlets = \App\Models\Outlet::where('active', true)->orderBy('name')->take(100)->get(['id', 'name']);

        return compact('batches', 'materials', 'outlets');
    }

    public static function foodWastage(Request $r): array
    {
        $records = static::applyOutlet(
            FoodWastage::with('items')->latest()->take(100),
            $r
        )->get();
        $materials = \App\Models\RawMaterial::with('unit')->orderBy('name')->take(300)->get();

        return compact('records', 'materials');
    }

    public static function deliveries(Request $r): array
    {
        $status = (string) $r->get('status', 'active');
        $deliveries = static::applyOutlet(
            \App\Models\Delivery::with(['order', 'driver'])->latest()->take(150),
            $r
        )->get();
        if ($status === 'active') {
            $deliveries = $deliveries->whereNotIn('status', ['delivered', 'cancelled']);
        } elseif ($status !== 'all') {
            $deliveries = $deliveries->where('status', $status);
        }
        $drivers = \App\Models\User::where('active', true)->orderBy('name')->take(200)->get(['id', 'name']);
        $zones = static::applyOutlet(\App\Models\DeliveryZone::orderBy('sort_order')->latest()->take(50), $r)->get();
        $stats = [
            'pending' => \App\Models\Delivery::where('status', 'pending')->count(),
            'on_the_way' => \App\Models\Delivery::whereIn('status', ['packed', 'shipped'])->count(),
            'delivered' => \App\Models\Delivery::where('status', 'delivered')->count(),
        ];

        return compact('deliveries', 'drivers', 'zones', 'stats', 'status');
    }
}
