@extends('portal.layout')

@section('title', 'Pesanan Saya')

@section('content')
<div class="max-w-3xl mx-auto px-4 py-8 sm:py-12">

    <a href="{{ route('portal.index') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-ink-400 hover:text-brand-600 mb-6 transition">
        <x-ti name="chevron-left" class="w-4 h-4" />
        Kembali ke Dashboard
    </a>

    @if (session('error'))
        <div class="pf-alert pf-alert-danger mb-6">{{ session('error') }}</div>
    @endif

    <div class="pf-card p-6 sm:p-7 mb-6">
        <h1 class="pf-title text-xl mb-4">Cari pesanan</h1>
        <form action="{{ route('portal.lookup') }}" method="POST" class="flex flex-col sm:flex-row gap-3">
            @csrf
            <input type="text" name="order_number" value="{{ request('order_number') }}" placeholder="Nomor pesanan (opsional)" class="pf-input flex-1">
            <button type="submit" class="pf-btn pf-btn-primary">Cari</button>
        </form>
    </div>

    @if ($orders->isEmpty())
        <div class="pf-card p-10 text-center">
            <div class="inline-flex items-center justify-center w-14 h-14 bg-ink-50 rounded-[16px] mb-4 text-ink-300">
                <x-ti name="receipt" class="w-7 h-7" />
            </div>
            <p class="text-sm text-ink-400">Tidak ada pesanan ditemukan.</p>
        </div>
    @else
        <div class="space-y-3.5">
            @foreach ($orders as $order)
                <a href="{{ route('portal.order', $order->id) }}" class="group block pf-card p-5 hover:border-brand-200 transition">
                    <div class="flex items-start justify-between gap-3 mb-3">
                        <div>
                            <p class="text-sm font-bold text-ink-900 font-mono">{{ $order->order_number }}</p>
                            <p class="text-xs text-ink-400 mt-1">{{ $order->created_at->format('d M Y, H:i') }}</p>
                        </div>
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
                    </div>
                    <div class="flex items-end justify-between gap-3">
                        <div>
                            <p class="text-xs text-ink-400">
                                {{ $order->orderItems->count() }} item
                                @if ($order->outlet) &middot; {{ $order->outlet->name }} @endif
                            </p>
                            <span class="mt-1.5 inline-flex pf-badge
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
                        <div class="text-right">
                            <p class="text-lg font-bold text-ink-900 tabular-nums">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</p>
                            <x-ti name="chevron-right" class="w-4 h-4 text-ink-300 group-hover:text-brand-600 ml-auto mt-0.5 transition" />
                        </div>
                    </div>
                </a>
            @endforeach
        </div>
        <p class="mt-6 text-center text-xs text-ink-400">Menampilkan maksimal 20 pesanan terbaru.</p>
    @endif

</div>
@endsection
