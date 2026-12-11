<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Payment extends Model
{
    use Auditable, HasFactory, SoftDeletes;

    protected static function booted(): void
    {
        static::created(function (Payment $payment) {
            if (in_array($payment->status, ['success', 'confirmed', 'completed'], true)) {
                \App\Services\JournalService::postPaymentReceived($payment->fresh() ?? $payment);
            }
        });

        // Pembayaran yang belakangan lunas (pending → success): jurnal susulan.
        // Idempoten via cek jurnal existing di dalam createJournal.
        static::updated(function (Payment $payment) {
            if ($payment->wasChanged('status')
                && in_array($payment->status, ['success', 'confirmed', 'completed'], true)) {
                \App\Services\JournalService::postPaymentReceived($payment->fresh() ?? $payment);
            }
        });
    }

    protected $fillable = [
        'order_id', 'payment_method_id', 'amount', 'change_amount',
        'split_index', 'reference_number', 'status', 'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'order_id' => 'integer',
            'payment_method_id' => 'integer',
            'split_index' => 'integer',
            'amount' => 'decimal:2',
            'change_amount' => 'decimal:2',
            'paid_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function paymentMethod(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class);
    }

    /** True bila pembayaran ini benar-benar uang tunai (masuk/keluar laci). */
    public function isCash(): bool
    {
        $method = $this->paymentMethod;
        if (! $method) {
            return false;
        }

        if ($method->account_id) {
            return $method->account?->code === '1-1000';
        }

        $code = strtolower((string) $method->code);
        $name = strtolower((string) $method->name);

        return str_contains($code, 'cash') || str_contains($code, 'tunai')
            || str_contains($name, 'cash') || str_contains($name, 'tunai');
    }
}
