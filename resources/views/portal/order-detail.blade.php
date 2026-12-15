@extends('portal.layout')

@section('title', $order->order_number)

@push('styles')
<style>
    @media print {
        body { background: white; }
        .no-print { display: none !important; }
        header { border-bottom: 1px solid #e5e7eb !important; background: white !important; }
        main { max-width: 100% !important; padding: 0 !important; }
        footer { display: none !important; }
        .card { box-shadow: none !important; border: 1px solid #e5e7eb !important; }
    }
</style>
@endpush

@section('content')
<div class="max-w-3xl mx-auto px-4 py-8 sm:py-12">

    <div class="flex items-center justify-between gap-3 mb-6 no-print">
        <a href="{{ route('portal.index') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-ink-400 hover:text-brand-600 transition">
            <x-ti name="chevron-left" class="w-4 h-4" />
            Kembali ke Dashboard
        </a>
        <button onclick="window.print()" class="pf-btn pf-btn-secondary pf-btn-sm">
            <x-ti name="printer" class="w-4 h-4" />
            Cetak
        </button>
    </div>

    <div class="pf-card p-6 sm:p-8 mb-6 card">
        <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3 mb-6">
            <div>
                <span class="pf-eyebrow">Detail pesanan</span>
                <h1 class="pf-title text-2xl mt-3 font-mono">{{ $order->order_number }}</h1>
                <p class="text-sm text-ink-400 mt-1">{{ $order->created_at->format('d M Y, H:i') }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <span class="pf-badge
                    @switch($order->order_status)
                        @case('pending') pf-badge-warning @break
                        @case('processed') pf-badge-info @break
                        @case('completed') pf-badge-success @break
                        @case('cancelled') pf-badge-danger @break
                        @default pf-badge-neutral
                    @endswitch">
                    @switch($order->order_status)
                        @case('pending') Pending @break
                        @case('processed') Diproses @break
                        @case('completed') Selesai @break
                        @case('cancelled') Dibatalkan @break
                        @default {{ $order->order_status }}
                    @endswitch
                </span>
                <span class="pf-badge
                    @switch($order->payment_status)
                        @case('paid') pf-badge-success @break
                        @case('partial') pf-badge-warning @break
                        @case('unpaid') pf-badge-danger @break
                        @default pf-badge-neutral
                    @endswitch">
                    @switch($order->payment_status)
                        @case('paid') Lunas @break
                        @case('partial') DP @break
                        @case('unpaid') Belum Bayar @break
                        @default {{ $order->payment_status }}
                    @endswitch
                </span>
            </div>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-sm pt-5 border-t border-ink-100">
            @if ($order->outlet)
                <div>
                    <p class="text-ink-400 text-xs mb-1">Outlet</p>
                    <p class="font-semibold text-ink-800">{{ $order->outlet->name }}</p>
                </div>
            @endif
            <div>
                <p class="text-ink-400 text-xs mb-1">Tipe</p>
                <p class="font-semibold text-ink-800">{{ $order->order_type ?? '-' }}</p>
            </div>
            @if ($order->queue_number)
                <div>
                    <p class="text-ink-400 text-xs mb-1">No. Antrian</p>
                    <p class="font-semibold text-ink-800">{{ $order->queue_number }}</p>
                </div>
            @endif
            @if ($order->order_notes)
                <div class="col-span-2 sm:col-span-4">
                    <p class="text-ink-400 text-xs mb-1">Catatan</p>
                    <p class="font-semibold text-ink-800">{{ $order->order_notes }}</p>
                </div>
            @endif
        </div>
    </div>

    <div class="pf-card overflow-hidden mb-6 card">
        <div class="px-6 py-4 border-b border-ink-100">
            <h2 class="text-sm font-bold text-ink-900">Item pesanan</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="pf-table">
                <thead>
                    <tr>
                        <th>Produk</th>
                        <th class="text-center">Qty</th>
                        <th class="text-right">Harga</th>
                        <th class="text-right">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($order->orderItems as $item)
                        <tr>
                            <td>
                                <p class="font-semibold text-ink-900">{{ $item->product?->name ?? 'Produk #'.$item->product_id }}</p>
                                @if ($item->productVariant)
                                    <p class="text-xs text-ink-400 mt-0.5">{{ $item->productVariant->name }}</p>
                                @endif
                                @if ($item->discount_percent > 0 || $item->discount_amount > 0)
                                    <p class="text-xs text-red-600 mt-0.5">
                                        @if ($item->discount_percent > 0) Diskon {{ number_format($item->discount_percent, 1) }}% @endif
                                        @if ($item->discount_amount > 0) -Rp {{ number_format($item->discount_amount, 0, ',', '.') }} @endif
                                    </p>
                                @endif
                            </td>
                            <td class="text-center">{{ $item->quantity }}</td>
                            <td class="text-right tabular-nums">Rp {{ number_format($item->unit_price, 0, ',', '.') }}</td>
                            <td class="text-right font-semibold text-ink-900 tabular-nums">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 mb-6">
        <div class="pf-card p-6 card">
            <h2 class="text-sm font-bold text-ink-900 mb-4">Ringkasan</h2>
            <div class="space-y-2.5 text-sm">
                <div class="flex justify-between">
                    <span class="text-ink-400">Subtotal</span>
                    <span class="font-semibold text-ink-800 tabular-nums">Rp {{ number_format($order->subtotal, 0, ',', '.') }}</span>
                </div>
                @if ($order->discount_amount > 0)
                    <div class="flex justify-between">
                        <span class="text-ink-400">Diskon</span>
                        <span class="font-semibold text-red-600 tabular-nums">-Rp {{ number_format($order->discount_amount, 0, ',', '.') }}</span>
                    </div>
                @endif
                @if ($order->tax_amount > 0)
                    <div class="flex justify-between">
                        <span class="text-ink-400">Pajak</span>
                        <span class="font-semibold text-ink-800 tabular-nums">Rp {{ number_format($order->tax_amount, 0, ',', '.') }}</span>
                    </div>
                @endif
                <div class="flex justify-between border-t border-ink-100 pt-3 mt-3">
                    <span class="font-bold text-ink-900">Total</span>
                    <span class="font-bold text-ink-900 text-base tabular-nums">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</span>
                </div>
                @if ($order->deposit_amount > 0)
                    <div class="flex justify-between">
                        <span class="text-ink-400">Uang Muka</span>
                        <span class="font-semibold text-ink-800 tabular-nums">Rp {{ number_format($order->deposit_amount, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-ink-400">Sisa</span>
                        <span class="font-semibold text-amber-600 tabular-nums">Rp {{ number_format($order->remaining_amount, 0, ',', '.') }}</span>
                    </div>
                @endif
            </div>
        </div>

        <div class="pf-card p-6 card">
            <h2 class="text-sm font-bold text-ink-900 mb-4">Pembayaran</h2>
            @if ($order->payments->isNotEmpty())
                <div class="space-y-3">
                    @foreach ($order->payments as $payment)
                        <div class="flex items-center justify-between text-sm">
                            <div>
                                <p class="font-semibold text-ink-800">{{ $payment->paymentMethod?->name ?? 'Pembayaran #'.$payment->id }}</p>
                                @if ($payment->reference_number)
                                    <p class="text-xs text-ink-400">{{ $payment->reference_number }}</p>
                                @endif
                                @if ($payment->paid_at)
                                    <p class="text-xs text-ink-400">{{ $payment->paid_at->format('d M Y, H:i') }}</p>
                                @endif
                            </div>
                            <span class="font-bold text-ink-900 tabular-nums">Rp {{ number_format($payment->amount, 0, ',', '.') }}</span>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="text-sm text-ink-400">Belum ada pembayaran.</p>
            @endif
        </div>
    </div>

    @if ($order->is_installment)
        <div class="pf-card p-6 mb-6 card">
            <h2 class="text-sm font-bold text-ink-900 mb-3">Cicilan</h2>
            <p class="text-sm text-ink-500">Periode: {{ $order->installment_period }} &middot; {{ $order->installment_count }}x cicilan</p>
        </div>
    @endif

</div>
@endsection
