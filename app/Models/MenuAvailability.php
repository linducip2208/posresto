<?php

namespace App\Models;

use App\Traits\HasOutletScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MenuAvailability extends Model
{
    use HasOutletScope;

    /** Baris outlet_id NULL = berlaku semua outlet. */
    protected $outletNullable = true;

    protected $table = 'menu_availability';
    protected $fillable = ['product_id', 'outlet_id', 'day_of_week', 'start_time', 'end_time', 'available', 'sold_out'];

    protected function casts(): array
    {
        return ['available' => 'boolean', 'sold_out' => 'boolean'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * True bila menu sedang diblokir jadwal (habis / tidak tersedia).
     * Aturan: default tersedia; baris yang cocok dengan hari+jam ini
     * dengan available=false atau sold_out=true memblokir.
     */
    public static function blocksNow(int $productId, ?int $outletId): bool
    {
        $day = strtolower(now()->format('D'));
        $time = now()->format('H:i:s');

        return static::where('product_id', $productId)
            ->where(function ($q) use ($outletId) {
                $q->whereNull('outlet_id');
                if ($outletId) {
                    $q->orWhere('outlet_id', $outletId);
                }
            })
            ->where(function ($q) use ($day) {
                $q->whereNull('day_of_week')->orWhere('day_of_week', $day);
            })
            ->where(function ($q) use ($time) {
                $q->where(function ($qq) use ($time) {
                    $qq->whereNull('start_time')->orWhere('start_time', '<=', $time);
                })->where(function ($qq) use ($time) {
                    $qq->whereNull('end_time')->orWhere('end_time', '>=', $time);
                });
            })
            ->where(function ($q) {
                $q->where('available', false)->orWhere('sold_out', true);
            })
            ->exists();
    }
}
