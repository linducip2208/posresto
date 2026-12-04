@extends('app.layout')
@section('title','Laporan Resto')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
                <li class="breadcrumb-item active" aria-current="page">Laporan Resto</li>
            </ol>
        </nav>
        <h1 class="page-title">Laporan Resto</h1>
        <p class="page-subtitle">Penjualan per channel/jam/menu/pelayan + biaya bahan & waste. Data asli.</p>
    </div>
    <div class="page-actions">
        <form method="GET" action="/app/resto-reports" class="d-inline-flex gap-2">
            <input type="date" name="from" value="{{ $from }}" class="form-control">
            <input type="date" name="to" value="{{ $to }}" class="form-control">
            <button class="btn btn-primary" type="submit">Tampilkan</button>
        </form>
    </div>
</div>

<div class="row g-app mb-4">
    <div class="col-6 col-xl-2"><div class="card kpi-card grad-indigo"><div class="kpi-top"><div class="min-w-0"><div class="kpi-label">Net sales</div><div class="kpi-value">Rp {{ number_format($stats['net'],0,',','.') }}</div></div></div></div></div>
    <div class="col-6 col-xl-2"><div class="card kpi-card grad-cyan"><div class="kpi-top"><div class="min-w-0"><div class="kpi-label">Gross</div><div class="kpi-value">Rp {{ number_format($stats['gross'],0,',','.') }}</div></div></div></div></div>
    <div class="col-6 col-xl-2"><div class="card kpi-card grad-amber"><div class="kpi-top"><div class="min-w-0"><div class="kpi-label">Diskon</div><div class="kpi-value">Rp {{ number_format($stats['discount'],0,',','.') }}</div></div></div></div></div>
    <div class="col-6 col-xl-2"><div class="card kpi-card grad-rose"><div class="kpi-top"><div class="min-w-0"><div class="kpi-label">Service charge</div><div class="kpi-value">Rp {{ number_format($stats['service'],0,',','.') }}</div></div></div></div></div>
    <div class="col-6 col-xl-2"><div class="card kpi-card grad-indigo"><div class="kpi-top"><div class="min-w-0"><div class="kpi-label">Tip</div><div class="kpi-value">Rp {{ number_format($stats['tips'],0,',','.') }}</div></div></div></div></div>
    <div class="col-6 col-xl-2"><div class="card kpi-card grad-cyan"><div class="kpi-top"><div class="min-w-0"><div class="kpi-label">Waste</div><div class="kpi-value">Rp {{ number_format($wasteCost,0,',','.') }}</div></div></div></div></div>
</div>

<div class="row g-app">
    <div class="col-xl-4">
        <div class="card table-card mb-3"><div class="table-toolbar"><strong>Per channel</strong></div><div class="card-body p-0"><table class="table mb-0"><thead><tr><th>Channel</th><th class="text-end">Order</th><th class="text-end">Total</th></tr></thead><tbody>
        @forelse($byChannel as $ch => $v)<tr><td>{{ $ch ?: '—' }}</td><td class="text-end">{{ $v['count'] }}</td><td class="text-end">Rp {{ number_format($v['total'],0,',','.') }}</td></tr>@empty<tr><td colspan="3" class="text-center text-muted">Tidak ada data.</td></tr>@endforelse
        </tbody></table></div></div>
        <div class="card table-card mb-3"><div class="table-toolbar"><strong>Per jam</strong></div><div class="card-body p-0"><table class="table mb-0"><thead><tr><th>Jam</th><th class="text-end">Order</th><th class="text-end">Total</th></tr></thead><tbody>
        @forelse($byHour as $h => $v)<tr><td>{{ $h }}</td><td class="text-end">{{ $v['count'] }}</td><td class="text-end">Rp {{ number_format($v['total'],0,',','.') }}</td></tr>@empty<tr><td colspan="3" class="text-center text-muted">Tidak ada data.</td></tr>@endforelse
        </tbody></table></div></div>
        <div class="card table-card"><div class="table-toolbar"><strong>Per pelayan/kasir</strong></div><div class="card-body p-0"><table class="table mb-0"><thead><tr><th>Nama</th><th class="text-end">Order</th><th class="text-end">Total</th></tr></thead><tbody>
        @forelse($byWaiter as $n => $v)<tr><td>{{ $n }}</td><td class="text-end">{{ $v['count'] }}</td><td class="text-end">Rp {{ number_format($v['total'],0,',','.') }}</td></tr>@empty<tr><td colspan="3" class="text-center text-muted">Tidak ada data.</td></tr>@endforelse
        </tbody></table></div></div>
    </div>
    <div class="col-xl-8">
        <div class="card table-card mb-3"><div class="table-toolbar"><strong>Menu terlaris</strong></div><div class="card-body p-0"><table class="table mb-0"><thead><tr><th>Menu</th><th class="text-end">Qty</th><th class="text-end">Total</th></tr></thead><tbody>
        @forelse($byMenu as $m)<tr><td>{{ $m->product?->name ?? '—' }}</td><td class="text-end">{{ number_format($m->qty) }}</td><td class="text-end">Rp {{ number_format($m->total,0,',','.') }}</td></tr>@empty<tr><td colspan="3" class="text-center text-muted">Tidak ada data.</td></tr>@endforelse
        </tbody></table></div></div>
        <div class="card"><div class="card-body">
            <div class="row text-center">
                <div class="col-4"><div class="text-muted small">Bahan terkonsumsi (qty)</div><strong>{{ number_format($consumeQty,1) }}</strong></div>
                <div class="col-4"><div class="text-muted small">Biaya waste</div><strong>Rp {{ number_format($wasteCost,0,',','.') }}</strong></div>
                <div class="col-4"><div class="text-muted small">Order dibatalkan</div><strong>Rp {{ number_format($refunds,0,',','.') }}</strong></div>
            </div>
        </div></div>
    </div>
</div>
@endsection
