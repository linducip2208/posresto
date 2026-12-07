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
                \App\Services\JournalService::postPOReceived($po);
                static::receiveStock($po->fresh());
            }
        });
    }

    /**
     * Tambah stok produk per item PO saat diterima (idempoten via flag).
     * Tanpa ini jurnal persediaan naik tapi qty tidak pernah masuk.
     */
    protected static function receiveStock(PurchaseOrder $po): void
    {
        if ($po->stock_received_at !== null) {
            return;
        }

        \Illuminate\Support\Facades\DB::transaction(function () use ($po) {
            $locked = static::whereKey($po->id)->lockForUpdate()->firstOrFail();
            if ($locked->stock_received_at !== null) {
                return;
            }

            $locked->loadMissing('purchaseOrderItems');
            foreach ($locked->purchaseOrderItems as $item) {
                $product = \App\Models\Product::whereKey($item->product_id)->lockForUpdate()->first();
                if (! $product) {
                    continue;
                }
                $product->increment('current_stock', $item->quantity);
                \App\Models\StockMovement::create([
                    'product_id' => $item->product_id,
                    'product_variant_id' => $item->product_variant_id ?? null,
                    'outlet_id' => $locked->outlet_id,
                    'type' => 'in',
                    'quantity' => $item->quantity,
                    'reference_type' => 'purchase_order',
                    'reference_id' => $locked->id,
                    'notes' => 'Penerimaan PO #'.$locked->po_number,
                ]);
            }

            $locked->updateQuietly(['stock_received_at' => now()]);
        });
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
