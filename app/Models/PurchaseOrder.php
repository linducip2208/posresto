<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Traits\HasOutletScope;

class PurchaseOrder extends Model
{
    use HasFactory, HasOutletScope;

    protected static function booted(): void
    {
        static::updated(function (PurchaseOrder $po) {
            if ($po->wasChanged('status') && $po->status === 'received') {
                \Illuminate\Support\Facades\DB::transaction(function () use ($po) {
                    $locked = static::withoutGlobalScopes()->whereKey($po->id)->lockForUpdate()->firstOrFail();
                    static::receiveStock($locked);
                    \App\Services\JournalService::postPOReceived($locked->fresh());
                });
            }
        });
    }

    /**
     * Terima produk dan bahan baku per item PO (idempoten via flag).
     * Bahan baku masuk melalui engine batch FIFO/FEFO.
     */
    protected static function receiveStock(PurchaseOrder $po): void
    {
        if ($po->stock_received_at !== null) {
            return;
        }

        $po->loadMissing(['purchaseOrderItems', 'materialItems']);
        foreach ($po->purchaseOrderItems as $item) {
            $product = \App\Models\Product::withoutGlobalScopes()->whereKey($item->product_id)->lockForUpdate()->first();
            if (! $product) {
                continue;
            }
            if ($product->outlet_id && (int) $product->outlet_id !== (int) $po->outlet_id) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'items' => 'Produk PO '.$po->po_number.' tidak cocok dengan outlet PO.',
                ]);
            }
            $product->increment('current_stock', $item->quantity);
            \App\Models\StockMovement::create([
                'product_id' => $item->product_id,
                'product_variant_id' => $item->product_variant_id ?? null,
                'outlet_id' => $po->outlet_id,
                'type' => 'in',
                'quantity' => $item->quantity,
                'reference_type' => 'purchase_order',
                'reference_id' => $po->id,
                'notes' => 'Penerimaan PO #'.$po->po_number,
            ]);
        }

        foreach ($po->materialItems as $item) {
            $material = \App\Models\RawMaterial::withoutGlobalScopes()
                ->whereKey($item->raw_material_id)
                ->where('outlet_id', $po->outlet_id)
                ->lockForUpdate()
                ->first();
            if (! $material) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'items' => 'Bahan baku PO '.$po->po_number.' tidak cocok dengan outlet PO.',
                ]);
            }

            \App\Services\InventoryBatchService::receive(
                $material,
                (float) $item->quantity,
                (float) $item->unit_price,
                [
                    'type' => 'purchase',
                    'reference_type' => 'purchase_order',
                    'reference_id' => $po->id,
                    'reference_number' => $po->po_number,
                    'purchase_order_id' => $po->id,
                    'supplier_id' => $po->supplier_id,
                    'batch_number' => $item->batch_number ?: null,
                    'expiry_date' => $item->expiry_date?->toDateString(),
                    'received_date' => today(),
                    'notes' => 'Penerimaan bahan baku dari PO #'.$po->po_number,
                    'created_by' => $po->user_id,
                    'force_track' => true,
                    'sync_cost' => true,
                ]
            );
        }

        // This is an internal idempotency marker, intentionally not mass assignable.
        $po->forceFill(['stock_received_at' => now()])->saveQuietly();
    }

    protected $fillable = [
        'po_number', 'supplier_id', 'outlet_id', 'user_id',
        'total_amount', 'status', 'notes',
    ];

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function purchaseOrderItems(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class);
    }

    public function materialItems(): HasMany
    {
        return $this->hasMany(PurchaseOrderMaterialItem::class);
    }

    public static function generateNumber(): string
    {
        $prefix = 'PO-' . now()->format('Ymd') . '-';
        $last = static::where('po_number', 'like', $prefix . '%')
            ->orderBy('po_number', 'desc')
            ->first();
        $next = $last ? (int) substr($last->po_number, -4) + 1 : 1;
        return $prefix . str_pad($next, 4, '0', STR_PAD_LEFT);
    }
}
