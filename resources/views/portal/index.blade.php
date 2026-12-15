@extends('portal.layout')

@section('title', 'Dashboard')

@section('content')
<div class="max-w-3xl mx-auto px-4 py-8 sm:py-12">

    @if (session('success'))
        <div class="pf-alert pf-alert-success mb-6">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="pf-alert pf-alert-danger mb-6">{{ session('error') }}</div>
    @endif

    <div class="pf-card p-6 sm:p-8 mb-6">
        <span class="pf-eyebrow">Portal pelanggan</span>
        <h1 class="pf-title text-2xl sm:text-3xl mt-4">Selamat datang, {{ $customer->name }}</h1>
        <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-sm text-ink-400">
            <span>{{ $customer->email }}</span>
            @if ($customer->phone)<span>{{ $customer->phone }}</span>@endif
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-8">
        <div class="pf-card p-5">
            <p class="text-[11px] text-ink-400 uppercase tracking-[0.1em] font-bold mb-1.5">Total Pesanan</p>
            <p class="pf-title text-2xl">{{ $customer->orders_count }}</p>
        </div>
        <div class="pf-card p-5">
            <p class="text-[11px] text-ink-400 uppercase tracking-[0.1em] font-bold mb-1.5">Total Belanja</p>
            <p class="pf-title text-2xl">Rp {{ number_format($customer->orders_sum_total_amount ?? 0, 0, ',', '.') }}</p>
        </div>
        <div class="pf-card p-5">
            <p class="text-[11px] text-ink-400 uppercase tracking-[0.1em] font-bold mb-1.5">Poin Loyalitas</p>
            <p class="pf-title text-2xl text-brand-600">{{ number_format($customer->total_points, 0, ',', '.') }}</p>
        </div>
    </div>

    <div class="flex items-center justify-between mb-4">
        <h2 class="pf-title text-xl">Pesanan terbaru</h2>
    </div>

    @if ($recentOrders->isEmpty())
        <div class="pf-card p-10 text-center">
            <div class="inline-flex items-center justify-center w-14 h-14 bg-ink-50 rounded-[16px] mb-4 text-ink-300">
                <x-ti name="receipt" class="w-7 h-7" />
            </div>
            <p class="text-sm text-ink-400">Belum ada pesanan.</p>
        </div>
    @else
        <div class="space-y-3.5">
            @foreach ($recentOrders as $order)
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
    @endif

</div>
@endsection
