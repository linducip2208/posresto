<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\DiningArea;
use App\Models\DiningTable;
use App\Models\IngredientBatch;
use App\Models\IngredientMovement;
use App\Models\KitchenStation;
use App\Models\KitchenTicket;
use App\Models\ModifierGroup;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\RawMaterial;
use App\Models\RecipeHeader;
use App\Models\RecipeVersion;
use App\Models\Reservation;
use App\Models\TableSession;
use App\Services\CheckoutService;
use App\Services\InventoryBatchService;
use App\Services\KitchenService;
use App\Services\RecipeService;
use App\Services\TableService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Endpoint resto v1 (aditif, kompatibel mundur).
 * Semua endpoint di-scope outlet user; lintas outlet → 403.
 */
class RestaurantController extends Controller
{
    protected function outletOrFail(Request $request, ?int $outletId): int
    {
        $id = $outletId ?: (int) $request->get('outlet_id', 0);
        $ids = $request->user()->getAccessibleOutletIds();
        if ($id <= 0) {
            $id = (int) ($ids[0] ?? 0);
        }
        abort_if($id <= 0, 422, 'Outlet wajib dipilih.');
        if (! $request->user()->hasPermission('*') && ! in_array($id, $ids, true)) {
            abort(403, 'Anda tidak memiliki akses ke outlet ini.');
        }

        return $id;
    }

    // ── Menu ─────────────────────────────────────────────
    public function menu(Request $request): JsonResponse
    {
        $outletId = $this->outletOrFail($request, null);
        $channel = (string) $request->get('channel', 'dine_in');

        $items = Product::with(['modifierGroups.modifierGroup.options', 'stations.station', 'channelPrices', 'variants'])
            ->where('active', true)
            ->where('is_menu_item', true)
            ->where(function ($q) use ($outletId) {
                $q->whereNull('outlet_id')->orWhere('outlet_id', $outletId);
            })
            ->orderBy('name')->take(500)->get()
            ->map(function ($p) use ($channel) {
                // Resolusi harga SAMA dengan checkout: varian > produk, lalu
                // harga channel (bila channel bukan walk_in) menimpa keduanya.
                $priceFor = function ($base, int $variantId = 0) use ($p, $channel) {
                    $unit = (float) $base;
                    if ($channel !== 'walk_in') {
                        $cp = $p->channelPrices->first(
                            fn ($c) => $c->channel === $channel && (int) $c->product_variant_id === $variantId
                        )?->price;
                        if ($cp !== null && (float) $cp > 0) {
                            $unit = (float) $cp;
                        }
                    }

                    return $unit;
                };
                $channelPrice = $priceFor($p->selling_price);
                $modifiers = $p->modifierGroups->map(fn ($m) => [
                    'id' => $m->modifierGroup->id,
                    'name' => $m->modifierGroup->name,
                    'selection_type' => $m->modifierGroup->selection_type,
                    'required' => (bool) $m->modifierGroup->required,
                    'max_select' => (int) $m->modifierGroup->max_select,
                    'options' => $m->modifierGroup->options->map(fn ($o) => [
                        'id' => $o->id, 'name' => $o->name, 'price_delta' => (float) $o->price_delta,
                    ])->values(),
                ])->values();

                return [
                    'id' => $p->id, 'name' => $p->name,
                    'price' => $channelPrice,
                    'base_price' => (float) $p->selling_price,
                    'stock' => (int) $p->current_stock,
                    'variants' => $p->variants->where('active', true)->map(fn ($v) => [
                        'id' => $v->id, 'name' => $v->name,
                        'price' => $priceFor((float) $v->selling_price > 0 ? $v->selling_price : $p->selling_price, (int) $v->id),
                        'stock' => (int) $v->current_stock,
                    ])->values(),
                    'category_id' => $p->category_id, 'image_url' => $p->image_url,
                    'is_sold_out' => (bool) $p->is_sold_out,
                    'preparation_time' => (int) $p->preparation_time,
                    'stations' => $p->stations->map(fn ($s) => ['id' => $s->kitchen_station_id, 'name' => $s->station?->name])->values(),
                    'modifiers' => $modifiers,
                ];
            });

        return response()->json(['data' => $items, 'meta' => ['channel' => $channel, 'count' => $items->count()]]);
    }

    public function modifiers(Request $request): JsonResponse
    {
        $outletId = $this->outletOrFail($request, null);
        $groups = ModifierGroup::with('options')->where('active', true)
            ->where(function ($q) use ($outletId) {
                $q->whereNull('outlet_id')->orWhere('outlet_id', $outletId);
            })->orderBy('sort_order')->get();

        return response()->json(['data' => $groups]);
    }

    // ── Meja ─────────────────────────────────────────────
    public function tables(Request $request): JsonResponse
    {
        $outletId = $this->outletOrFail($request, null);
        $areas = DiningArea::with(['tables' => fn ($q) => $q->orderBy('sort_order')])
            ->where('outlet_id', $outletId)->orderBy('sort_order')->get();

        return response()->json(['data' => $areas]);
    }

    /**
     * Daftar meja datar untuk aplikasi kasir (kontrak mobile):
     * GET /api/v1/tables?outlet_id= → [{id, number, name, capacity,
     * status, current_order_id}].
     */
    public function tablesFlat(Request $request): JsonResponse
    {
        $outletId = $this->outletOrFail($request, null);
        $tables = DiningTable::with(['sessions' => fn ($q) => $q->where('status', 'open')->latest()->take(1)])
            ->where('outlet_id', $outletId)
            ->where('active', true)
            ->orderBy('sort_order')->orderBy('name')->get();

        $data = $tables->map(function (DiningTable $t) {
            $session = $t->sessions->first();
            $currentOrderId = null;
            if ($session) {
                $currentOrderId = \App\Models\Order::where('table_session_id', $session->id)
                    ->whereNotIn('order_status', ['completed', 'cancelled'])
                    ->latest()->value('id');
            }

            return [
                'id' => $t->id,
                'number' => $t->code ?: $t->name,
                'name' => $t->name,
                'capacity' => (int) $t->capacity,
                // Kontrak mobile memakai 'dirty'; backend menyimpan 'cleaning'.
                'status' => $t->status === 'cleaning' ? 'dirty' : $t->status,
                'current_order_id' => $currentOrderId ? (int) $currentOrderId : null,
                'session_id' => $session ? (int) $session->id : null,
            ];
        });

        return response()->json(['data' => $data->values()]);
    }

    /**
     * Ubah status meja manual (kontrak mobile):
     * POST /api/v1/tables/{id}/status {status: available|occupied|reserved|dirty}
     */
    public function setTableStatus(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'status' => 'required|string|in:available,occupied,reserved,dirty,cleaning',
        ]);
        $table = DiningTable::findOrFail($id);
        $this->outletOrFail($request, $table->outlet_id);

        $to = $data['status'] === 'dirty' ? 'cleaning' : $data['status'];
        TableService::setTableStatus($table->fresh(), $to, (int) $request->user()->id, null, ' via API kasir');

        return response()->json(['data' => [
            'id' => $table->id,
            'status' => $data['status'],
        ]]);
    }

    public function openSession(Request $request): JsonResponse
    {
        $data = $request->validate([
            'outlet_id' => 'nullable|integer|exists:outlets,id',
            'dining_table_id' => 'required|integer|exists:dining_tables,id',
            'guest_count' => 'nullable|integer|min:1|max:200',
            'customer_name' => 'nullable|string|max:100',
        ]);
        $table = DiningTable::findOrFail($data['dining_table_id']);
        $this->outletOrFail($request, $table->outlet_id);
        $session = TableService::openSession($table, $data, (int) $request->user()->id);

        return response()->json(['data' => $session->fresh()], 201);
    }

    public function closeSession(Request $request, int $id): JsonResponse
    {
        $session = TableSession::findOrFail($id);
        $this->outletOrFail($request, $session->outlet_id);
        TableService::closeSession($session, (int) $request->user()->id);

        return response()->json(['data' => $session->fresh()]);
    }

    public function transferSession(Request $request, int $id): JsonResponse
    {
        $data = $request->validate(['dining_table_id' => 'required|integer|exists:dining_tables,id']);
        $session = TableSession::findOrFail($id);
        $target = DiningTable::findOrFail($data['dining_table_id']);
        $this->outletOrFail($request, $session->outlet_id);
        $this->outletOrFail($request, $target->outlet_id);
        TableService::transferSession($session, $target, (int) $request->user()->id);

        return response()->json(['data' => $session->fresh()]);
    }

    // ── Reservasi ────────────────────────────────────────
    public function reservations(Request $request): JsonResponse
    {
        $outletId = $this->outletOrFail($request, null);
        $date = $request->get('date', today()->toDateString());
        $rows = Reservation::with('table')->where('outlet_id', $outletId)
            ->where('reservation_date', $date)->latest()->take(200)->get();

        return response()->json(['data' => $rows]);
    }

    // ── Dapur ────────────────────────────────────────────
    public function stations(Request $request): JsonResponse
    {
        $outletId = $this->outletOrFail($request, null);

        return response()->json(['data' => KitchenStation::where('outlet_id', $outletId)->orderBy('sort_order')->get()]);
    }

    public function tickets(Request $request): JsonResponse
    {
        $outletId = $this->outletOrFail($request, null);
        $tickets = KitchenTicket::with(['items', 'station', 'order'])
            ->where('outlet_id', $outletId)
            ->when($request->filled('station_id'), fn ($q) => $q->where('kitchen_station_id', (int) $request->station_id))
            ->when($request->filled('status'), fn ($q) => $q->where('status', (string) $request->status))
            ->latest()->take(100)->get();

        return response()->json(['data' => $tickets]);
    }

    public function advanceTicket(Request $request, int $id): JsonResponse
    {
        $data = $request->validate(['to' => 'required|string|in:accepted,preparing,ready,served,cancelled']);
        $ticket = KitchenTicket::findOrFail($id);
        $this->outletOrFail($request, $ticket->outlet_id);
        KitchenService::advanceTicket($ticket, $data['to'], (int) $request->user()->id);

        return response()->json(['data' => $ticket->fresh('items')]);
    }

    public function recallTicket(Request $request, int $id): JsonResponse
    {
        $ticket = KitchenTicket::findOrFail($id);
        $this->outletOrFail($request, $ticket->outlet_id);
        KitchenService::recallTicket($ticket, (int) $request->user()->id);

        return response()->json(['data' => $ticket->fresh()]);
    }

    public function cancelOrderItem(Request $request, int $id, CheckoutService $checkout): JsonResponse
    {
        $data = $request->validate(['reason' => 'nullable|string|max:255', 'approved_by' => 'nullable|integer']);
        $item = OrderItem::with('order')->findOrFail($id);
        $this->outletOrFail($request, $item->order->outlet_id);
        $order = $checkout->cancelOrderItem($item, (int) $request->user()->id, $data['reason'] ?? null, isset($data['approved_by']) ? (int) $data['approved_by'] : null);

        return response()->json(['data' => $order->fresh('orderItems')]);
    }

    public function updateOrderItemQty(Request $request, int $id, CheckoutService $checkout): JsonResponse
    {
        $data = $request->validate(['quantity' => 'required|integer|min:1|max:1000', 'reason' => 'nullable|string|max:255']);
        $item = OrderItem::with('order')->findOrFail($id);
        $this->outletOrFail($request, $item->order->outlet_id);
        $order = $checkout->updateOrderItemQty($item, (int) $data['quantity'], (int) $request->user()->id, $data['reason'] ?? null);

        return response()->json(['data' => $order->fresh('orderItems')]);
    }

    // ── Resep & bahan ────────────────────────────────────
    public function recipes(Request $request): JsonResponse
    {
        $rows = RecipeHeader::with(['product', 'versions' => fn ($q) => $q->latest()->take(3)])
            ->latest()->take(200)->get();

        return response()->json(['data' => $rows]);
    }

    public function storeRecipe(Request $request): JsonResponse
    {
        $data = $request->validate([
            'outlet_id' => 'nullable|integer|exists:outlets,id',
            'product_id' => 'required|integer|exists:products,id',
            'name' => 'required|string|max:150',
            'yield_quantity' => 'nullable|numeric|min:0.01|max:1000000',
        ]);
        $product = Product::findOrFail($data['product_id']);
        $this->outletOrFail($request, $product->outlet_id);

        $header = null;
        \Illuminate\Support\Facades\DB::transaction(function () use ($data, $product, &$header) {
            $header = RecipeHeader::create([
                'product_id' => $product->id,
                'name' => $data['name'],
                'yield_quantity' => $data['yield_quantity'] ?? 1,
                'status' => 'active',
            ]);
            \App\Models\RecipeVersion::create([
                'recipe_header_id' => $header->id,
                'version_number' => 1,
                'yield_quantity' => $data['yield_quantity'] ?? 1,
                'status' => 'draft',
                'created_by' => request()->user()->id,
            ]);
        });

        return response()->json(['data' => $header->fresh('versions')], 201);
    }

    public function storeRecipeItem(Request $request): JsonResponse
    {
        $data = $request->validate([
            'recipe_version_id' => 'required|integer|exists:recipe_versions,id',
            'raw_material_id' => 'required|integer|exists:raw_materials,id',
            'quantity' => 'required|numeric|min:0.0001|max:1000000000',
            'waste_percent' => 'nullable|numeric|min:0|max:100',
        ]);
        $version = RecipeVersion::with('header')->findOrFail($data['recipe_version_id']);
        $material = RawMaterial::findOrFail($data['raw_material_id']);
        $this->outletOrFail($request, $material->outlet_id);
        abort_if($version->status !== 'draft', 422, 'Hanya versi draft yang bisa diubah.');

        $item = \App\Models\RecipeItem::create([
            'product_id' => $version->header->product_id,
            'raw_material_id' => $material->id,
            'recipe_version_id' => $version->id,
            'unit_id' => $material->unit_id,
            'quantity' => $data['quantity'],
            'waste_percent' => $data['waste_percent'] ?? 0,
        ]);
        RecipeService::calculateVersionCost($version->fresh());

        return response()->json(['data' => $item], 201);
    }

    /**
     * Alias ringan kontrak mobile (Flutter):
     * GET /api/v1/recipes?product_id= → {product_id, product_name, items[]}
     * 404 bila belum ada resep (aplikasi menampilkan resep kosong).
     */
    public function recipeLookup(Request $request): JsonResponse
    {
        $data = $request->validate([
            'product_id' => 'required|integer|exists:products,id',
        ]);
        $product = Product::findOrFail($data['product_id']);
        $this->outletOrFail($request, $product->outlet_id);

        $header = RecipeHeader::where('product_id', $product->id)->latest()->first();
        if (! $header) {
            return response()->json(['message' => 'Resep belum ada untuk produk ini.'], 404);
        }
        $version = \App\Models\RecipeVersion::where('recipe_header_id', $header->id)
            ->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
            ->latest()->first();
        if (! $version) {
            return response()->json(['message' => 'Resep belum ada untuk produk ini.'], 404);
        }
        $items = \App\Models\RecipeItem::with('rawMaterial')
            ->where('recipe_version_id', $version->id)->get()
            ->map(fn ($ri) => [
                'raw_material_id' => $ri->raw_material_id,
                'raw_material_name' => $ri->rawMaterial?->name,
                'quantity' => (float) $ri->quantity,
            ])->values();

        return response()->json(['data' => [
            'product_id' => $product->id,
            'product_name' => $product->name,
            'items' => $items,
        ]]);
    }

    /**
     * Alias ringan kontrak mobile: buat/ganti resep sekaligus.
     * POST /api/v1/recipes {product_id, items: [{raw_material_id, quantity}]}
     */
    public function recipeSave(Request $request): JsonResponse
    {
        $data = $request->validate([
            'product_id' => 'required|integer|exists:products,id',
            'items' => 'required|array|min:1|max:200',
            'items.*.raw_material_id' => 'required|integer|exists:raw_materials,id',
            'items.*.quantity' => 'required|numeric|min:0.0001|max:1000000000',
            'items.*.waste_percent' => 'nullable|numeric|min:0|max:100',
        ]);
        $product = Product::findOrFail($data['product_id']);
        $this->outletOrFail($request, $product->outlet_id);

        $header = null;
        $version = null;
        \Illuminate\Support\Facades\DB::transaction(function () use ($data, $product, $request, &$header, &$version) {
            $header = RecipeHeader::create([
                'product_id' => $product->id,
                'name' => 'Resep ' . $product->name,
                'yield_quantity' => 1,
                'status' => 'active',
            ]);
            $version = \App\Models\RecipeVersion::create([
                'recipe_header_id' => $header->id,
                'version_number' => 1,
                'yield_quantity' => 1,
                'status' => 'active',
                'created_by' => $request->user()->id,
            ]);
            foreach ($data['items'] as $row) {
                $material = RawMaterial::findOrFail($row['raw_material_id']);
                if (! is_null($product->outlet_id) && (int) $material->outlet_id !== (int) $product->outlet_id) {
                    abort(422, 'Bahan "' . $material->name . '" beda outlet.');
                }
                \App\Models\RecipeItem::create([
                    'product_id' => $product->id,
                    'raw_material_id' => $material->id,
                    'recipe_version_id' => $version->id,
                    'unit_id' => $material->unit_id,
                    'quantity' => $row['quantity'],
                    'waste_percent' => $row['waste_percent'] ?? 0,
                ]);
            }
        });
        RecipeService::calculateVersionCost($version->fresh());

        return response()->json(['data' => [
            'product_id' => $product->id,
            'product_name' => $product->name,
            'items' => \App\Models\RecipeItem::with('rawMaterial')
                ->where('recipe_version_id', $version->id)->get()
                ->map(fn ($ri) => [
                    'raw_material_id' => $ri->raw_material_id,
                    'raw_material_name' => $ri->rawMaterial?->name,
                    'quantity' => (float) $ri->quantity,
                ])->values(),
        ]], 201);
    }

    public function calculateRecipe(Request $request, int $id): JsonResponse
    {
        $version = RecipeVersion::findOrFail($id);
        RecipeService::calculateVersionCost($version);

        return response()->json(['data' => $version->fresh()]);
    }

    protected function guardInventory(Request $request, string $action = 'view'): void
    {
        abort_unless($request->user()->canAccess('inventori', $action), 403, 'Akses ditolak untuk modul ini.');
    }

    public function ingredients(Request $request): JsonResponse
    {
        $this->guardInventory($request, 'view');
        $outletId = $this->outletOrFail($request, null);
        $rows = RawMaterial::with('unit')->where('outlet_id', $outletId)->orderBy('name')->take(500)->get();

        return response()->json(['data' => $rows]);
    }

    public function ingredientBatches(Request $request): JsonResponse
    {
        $this->guardInventory($request, 'view');
        $outletId = $this->outletOrFail($request, null);
        $query = IngredientBatch::with('rawMaterial')->where('outlet_id', $outletId);
        if ($request->filled('raw_material_id')) {
            $query->where('raw_material_id', (int) $request->input('raw_material_id'));
        }
        if ($request->filled('status')) {
            $query->where('status', (string) $request->input('status'));
        }
        $rows = $query->orderBy('expiry_date')->orderByDesc('id')->take(200)->get();

        return response()->json(['data' => $rows]);
    }

    /**
     * POST /resto/ingredients/batches ? terima batch bahan (auto FIFO/FEFO).
     */
    public function receiveIngredientBatch(Request $request): JsonResponse
    {
        $this->guardInventory($request, 'create');
        $data = $request->validate([
            'outlet_id' => 'nullable|integer|exists:outlets,id',
            'raw_material_id' => 'required|integer|exists:raw_materials,id',
            'quantity' => 'required|numeric|min:0.01|max:1000000000',
            'unit_cost' => 'required|numeric|min:0|max:1000000000',
            'received_date' => 'nullable|date',
            'expiry_date' => 'nullable|date|after_or_equal:today',
            'batch_number' => 'nullable|string|max:50',
            'notes' => 'nullable|string|max:255',
        ]);
        $material = RawMaterial::withoutGlobalScopes()->findOrFail($data['raw_material_id']);
        $this->outletOrFail($request, (int) $material->outlet_id);

        $batch = InventoryBatchService::receive($material, (float) $data['quantity'], (float) $data['unit_cost'], [
            'type' => 'purchase',
            'reference_type' => 'purchase',
            'notes' => 'Penerimaan batch'.(! empty($data['notes']) ? ' - '.$data['notes'] : ''),
            'received_date' => $data['received_date'] ?? today(),
            'expiry_date' => $data['expiry_date'] ?? null,
            'batch_number' => $data['batch_number'] ?? null,
            'created_by' => $request->user()->id,
            'force_track' => true,
            'sync_cost' => true,
        ]);

        return response()->json([
            'data' => $batch->load('rawMaterial'),
            'meta' => [
                'current_stock' => (float) $material->fresh()->current_stock,
                'cost_per_unit' => (float) $material->fresh()->cost_per_unit,
            ],
        ], 201);
    }

    /**
     * POST /resto/ingredients/transfer ? pindahkan bahan antar outlet
     * dengan batch, expiry, dan biaya layer FIFO/FEFO ikut berpindah.
     */
    public function transferIngredient(Request $request): JsonResponse
    {
        $this->guardInventory($request, 'edit');
        $data = $request->validate([
            'outlet_id' => 'nullable|integer|exists:outlets,id',
            'raw_material_id' => 'required|integer|exists:raw_materials,id',
            'to_outlet_id' => 'required|integer|exists:outlets,id',
            'quantity' => 'required|numeric|min:0.01|max:1000000000',
            'notes' => 'nullable|string|max:255',
        ]);
        $material = RawMaterial::withoutGlobalScopes()->findOrFail($data['raw_material_id']);
        $this->outletOrFail($request, (int) $material->outlet_id);
        $this->outletOrFail($request, (int) $data['to_outlet_id']);
        abort_if((int) $data['to_outlet_id'] === (int) $material->outlet_id, 422, 'Outlet tujuan sama dengan asal.');

        $result = InventoryBatchService::transferBetweenOutlets(
            $material,
            (int) $data['to_outlet_id'],
            (float) $data['quantity'],
            (int) $request->user()->id,
            $data['notes'] ?? null
        );

        return response()->json(['data' => [
            'transfer_number' => $result['transfer_number'],
            'source' => $result['source'],
            'destination' => $result['destination'],
            'layers' => $result['deducted']['layers'],
            'total_cost' => $result['deducted']['total_cost'],
        ]]);
    }

    /**
     * POST /resto/ingredients/waste ? catat waste + potong batch FIFO/FEFO.
     */
    public function wasteIngredient(Request $request): JsonResponse
    {
        $this->guardInventory($request, 'create');
        $data = $request->validate([
            'outlet_id' => 'nullable|integer|exists:outlets,id',
            'raw_material_id' => 'required|integer|exists:raw_materials,id',
            'quantity' => 'required|numeric|min:0.01|max:1000000000',
            'waste_date' => 'required|date',
            'reason' => 'required|string|in:spoiled,overcooked,expired,customer_return,prep_waste,other',
            'notes' => 'nullable|string|max:255',
        ]);
        $material = RawMaterial::withoutGlobalScopes()->findOrFail($data['raw_material_id']);
        $this->outletOrFail($request, (int) $material->outlet_id);

        $wastage = InventoryBatchService::recordWaste(
            $material,
            (float) $data['quantity'],
            $data['waste_date'],
            $data['reason'],
            $data['notes'] ?? null,
            (int) $request->user()->id
        );

        return response()->json(['data' => $wastage], 201);
    }

    /**
     * GET /resto/ingredients/movements ? riwayat mutasi bahan per batch
     * (termasuk unit_cost & total_cost aktual FIFO/FEFO).
     */
    public function ingredientMovements(Request $request): JsonResponse
    {
        $this->guardInventory($request, 'view');
        $outletId = $this->outletOrFail($request, $request->filled('outlet_id') ? (int) $request->input('outlet_id') : null);
        $request->validate([
            'raw_material_id' => 'nullable|integer|exists:raw_materials,id',
            'type' => 'nullable|string|max:50',
            'limit' => 'nullable|integer|min:1|max:500',
        ]);

        $query = IngredientMovement::with(['rawMaterial', 'batch'])
            ->where('outlet_id', $outletId)
            ->when($request->filled('raw_material_id'), fn ($q) => $q->where('raw_material_id', (int) $request->input('raw_material_id')))
            ->when($request->filled('type'), fn ($q) => $q->where('type', (string) $request->input('type')))
            ->latest('id');
        $limit = min(500, max(1, (int) ($request->input('limit') ?? 100)));

        return response()->json(['data' => $query->take($limit)->get()]);
    }
}
