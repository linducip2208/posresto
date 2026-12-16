<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\Concerns\ShopApi;
use App\Http\Controllers\Controller;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\PurchaseOrderMaterialItem;
use App\Models\Product;
use App\Models\RawMaterial;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseOrderController extends Controller
{
    use ShopApi;

    public function index(Request $request): JsonResponse
    {
        if ($deny = $this->denyGroup($request, 'pembelian')) {
            return $deny;
        }
        $request->validate([
            'search' => 'nullable|string|max:100',
            'status' => 'nullable|string|max:30',
            'supplier_id' => 'nullable|integer|exists:suppliers,id',
            'outlet_id' => 'nullable|integer|exists:outlets,id',
            'per_page' => 'nullable|integer|min:1',
        ]);

        $query = PurchaseOrder::with(['supplier', 'outlet', 'user'])
            ->whereIn('outlet_id', $this->outletIds($request))
            ->latest();

        if ($request->filled('outlet_id') && ! in_array((int) $request->outlet_id, $this->outletIds($request), true)) {
            return response()->json(['message' => 'Akses ditolak untuk outlet ini.'], 403);
        }

        if ($request->filled('search')) {
            $query->where('po_number', 'like', "%{$request->search}%");
        }
        foreach (['status', 'supplier_id', 'outlet_id'] as $f) {
            if ($request->filled($f)) {
                $query->where($f, $request->input($f));
            }
        }

        return $this->envelope($query->paginate($this->perPage($request)));
    }

    public function store(Request $request): JsonResponse
    {
        if ($deny = $this->denyGroup($request, 'pembelian', 'create')) {
            return $deny;
        }
        $data = $request->validate([
            'supplier_id' => 'required|integer|exists:suppliers,id',
            'outlet_id' => 'required|integer|exists:outlets,id',
            'notes' => 'nullable|string|max:1000',
            'items' => 'required|array|min:1|max:200',
            'items.*.type' => 'nullable|in:product,raw_material',
            'items.*.product_id' => 'nullable|integer|exists:products,id',
            'items.*.raw_material_id' => 'nullable|integer|exists:raw_materials,id',
            'items.*.quantity' => 'required|numeric|gt:0|max:1000000000',
            'items.*.unit_price' => 'required|numeric|min:0|max:1000000000',
            'items.*.batch_number' => 'nullable|string|max:50',
            'items.*.expiry_date' => 'nullable|date|after_or_equal:today',
        ]);

        if (! in_array((int) $data['outlet_id'], $this->outletIds($request), true)) {
            return response()->json(['message' => 'Anda tidak memiliki akses ke outlet ini.'], 403);
        }

        $lines = [];
        foreach ($data['items'] as $index => $line) {
            $type = $line['type'] ?? (! empty($line['raw_material_id']) ? 'raw_material' : 'product');
            $quantity = (float) $line['quantity'];
            if ($type === 'product') {
                if (empty($line['product_id'])) {
                    throw ValidationException::withMessages(["items.{$index}.product_id" => 'Pilih produk untuk baris ini.']);
                }
                if (floor($quantity) !== $quantity || $quantity < 1) {
                    throw ValidationException::withMessages(["items.{$index}.quantity" => 'Qty produk harus bilangan bulat minimal 1.']);
                }
                $product = Product::findOrFail($line['product_id']);
                if ($product->outlet_id && (int) $product->outlet_id !== (int) $data['outlet_id']) {
                    throw ValidationException::withMessages(["items.{$index}.product_id" => 'Produk tidak termasuk outlet PO.']);
                }
            } else {
                if (empty($line['raw_material_id'])) {
                    throw ValidationException::withMessages(["items.{$index}.raw_material_id" => 'Pilih bahan baku untuk baris ini.']);
                }
                $material = RawMaterial::withoutGlobalScopes()->findOrFail($line['raw_material_id']);
                if ((int) $material->outlet_id !== (int) $data['outlet_id']) {
                    throw ValidationException::withMessages(["items.{$index}.raw_material_id" => 'Bahan baku tidak termasuk outlet PO.']);
                }
            }
            $lines[] = array_merge($line, ['type' => $type, 'quantity' => $quantity]);
        }

        $po = DB::transaction(function () use ($data, $request, $lines) {
            $total = collect($lines)->sum(fn ($i) => (float) $i['quantity'] * (float) $i['unit_price']);
            $po = PurchaseOrder::create([
                'po_number' => PurchaseOrder::generateNumber(),
                'supplier_id' => $data['supplier_id'],
                'outlet_id' => $data['outlet_id'],
                'user_id' => $request->user()->id,
                'total_amount' => $total,
                'status' => 'draft',
                'notes' => $data['notes'] ?? null,
            ]);
            foreach ($lines as $i) {
                $subtotal = round((float) $i['quantity'] * (float) $i['unit_price'], 2);
                if ($i['type'] === 'raw_material') {
                    PurchaseOrderMaterialItem::create([
                        'purchase_order_id' => $po->id,
                        'raw_material_id' => $i['raw_material_id'],
                        'quantity' => $i['quantity'],
                        'unit_price' => $i['unit_price'],
                        'subtotal' => $subtotal,
                        'batch_number' => $i['batch_number'] ?? null,
                        'expiry_date' => $i['expiry_date'] ?? null,
                    ]);
                } else {
                    PurchaseOrderItem::create([
                        'purchase_order_id' => $po->id,
                        'product_id' => $i['product_id'],
                        'quantity' => (int) $i['quantity'],
                        'unit_price' => $i['unit_price'],
                        'subtotal' => $subtotal,
                    ]);
                }
            }

            return $po;
        });

        return response()->json(['data' => $po->load(['supplier', 'purchaseOrderItems.product', 'materialItems.rawMaterial'])], 201);
    }

    public function show(Request $request, PurchaseOrder $purchaseOrder): JsonResponse
    {
        if ($deny = $this->denyGroup($request, 'pembelian')) {
            return $deny;
        }
        if (! in_array((int) $purchaseOrder->outlet_id, $this->outletIds($request), true)) {
            return response()->json(['message' => 'Akses ditolak untuk outlet ini.'], 403);
        }

        return response()->json(['data' => $purchaseOrder->load(['supplier', 'outlet', 'user', 'purchaseOrderItems.product', 'materialItems.rawMaterial'])]);
    }

    /**
     * Terima PO — event model secara atomik memposting jurnal,
     * menambah stok produk, dan memasukkan bahan baku sebagai batch FIFO.
     */
    public function receive(Request $request, PurchaseOrder $purchaseOrder): JsonResponse
    {
        if ($deny = $this->denyGroup($request, 'pembelian', 'edit')) {
            return $deny;
        }
        if (! in_array((int) $purchaseOrder->outlet_id, $this->outletIds($request), true)) {
            return response()->json(['message' => 'Akses ditolak untuk outlet ini.'], 403);
        }
        if ($purchaseOrder->status === 'received') {
            return response()->json(['data' => $purchaseOrder, 'message' => 'PO sudah diterima sebelumnya.']);
        }
        if ($purchaseOrder->status !== 'ordered') {
            return response()->json(['message' => 'Hanya PO yang sudah dipesan (ordered) yang bisa diterima.'], 422);
        }

        try {
            DB::transaction(function () use ($purchaseOrder) {
                $locked = PurchaseOrder::withoutGlobalScopes()->whereKey($purchaseOrder->id)->lockForUpdate()->firstOrFail();
                if ($locked->status !== 'ordered') {
                    throw ValidationException::withMessages(['status' => 'Hanya PO yang sudah dipesan (ordered) yang bisa diterima.']);
                }
                $locked->update(['status' => 'received']);
            });
        } catch (ValidationException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'errors' => $e->errors(),
            ], 422);
        }

        return response()->json(['data' => $purchaseOrder->fresh()->load(['purchaseOrderItems.product', 'materialItems.rawMaterial'])]);
    }

    /** Kirim PO ke supplier: draft → ordered (paritas alur web). */
    public function order(Request $request, PurchaseOrder $purchaseOrder): JsonResponse
    {
        if ($deny = $this->denyGroup($request, 'pembelian', 'edit')) {
            return $deny;
        }
        if (! in_array((int) $purchaseOrder->outlet_id, $this->outletIds($request), true)) {
            return response()->json(['message' => 'Akses ditolak untuk outlet ini.'], 403);
        }
        if ($purchaseOrder->status === 'ordered') {
            return response()->json(['data' => $purchaseOrder, 'message' => 'PO sudah dipesan sebelumnya.']);
        }
        if ($purchaseOrder->status !== 'draft') {
            return response()->json(['message' => 'Hanya PO draft yang bisa dipesan.'], 422);
        }

        $purchaseOrder->update(['status' => 'ordered']);

        return response()->json(['data' => $purchaseOrder->fresh()], 200);
    }

    /** Batalkan PO: draft/ordered → cancelled (paritas alur web). */
    public function cancel(Request $request, PurchaseOrder $purchaseOrder): JsonResponse
    {
        if ($deny = $this->denyGroup($request, 'pembelian', 'edit')) {
            return $deny;
        }
        if (! in_array((int) $purchaseOrder->outlet_id, $this->outletIds($request), true)) {
            return response()->json(['message' => 'Akses ditolak untuk outlet ini.'], 403);
        }
        if ($purchaseOrder->status === 'cancelled') {
            return response()->json(['data' => $purchaseOrder, 'message' => 'PO sudah dibatalkan sebelumnya.']);
        }
        if (! in_array($purchaseOrder->status, ['draft', 'ordered'], true)) {
            return response()->json(['message' => 'PO yang sudah diterima tidak bisa dibatalkan.'], 422);
        }

        $purchaseOrder->update(['status' => 'cancelled']);

        return response()->json(['data' => $purchaseOrder->fresh()]);
    }
}
