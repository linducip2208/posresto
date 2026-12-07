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
    <div class="col-12">
        @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
        @if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
        @if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
    </div>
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
        <div class="card mb-3"><div class="card-body">
            <div class="row text-center">
                <div class="col-4"><div class="text-muted small">Bahan terkonsumsi (qty)</div><strong>{{ number_format($consumeQty,1) }}</strong></div>
                <div class="col-4"><div class="text-muted small">Biaya waste</div><strong>Rp {{ number_format($wasteCost,0,',','.') }}</strong></div>
                <div class="col-4"><div class="text-muted small">Order dibatalkan</div><strong>Rp {{ number_format($refunds,0,',','.') }}</strong></div>
            </div>
        </div></div>
        <div class="row g-app">
            <div class="col-md-4"><div class="card table-card"><div class="table-toolbar"><strong>Dapur/stasiun (mnt)</strong></div><div class="card-body p-0"><table class="table mb-0"><tbody>
                @forelse($kitchenPerf as $n => $v)<tr><td>{{ $n }}</td><td class="text-end">{{ $v['avg_minutes'] }} ({{ $v['count'] }})</td></tr>@empty<tr><td class="text-muted">—</td></tr>@endforelse
            </tbody></table></div></div></div>
            <div class="col-md-4"><div class="card h-100"><div class="card-body text-center">
                <div class="text-muted small">Turnover meja</div>
                <div><strong>{{ $turnover['sessions'] }}</strong> sesi &middot; <strong>{{ $turnover['guests'] }}</strong> tamu</div>
                <div class="small text-muted">Rata-rata {{ $turnover['avg_minutes'] }} mnt/sesi</div>
            </div></div></div>
            <div class="col-md-4"><div class="card h-100"><div class="card-body text-center">
                <div class="text-muted small">Food cost (estimasi)</div>
                <div>Teoritis <strong>Rp {{ number_format($foodCost['theoretical'],0,',','.') }}</strong></div>
                <div>Aktual <strong>Rp {{ number_format($foodCost['actual'],0,',','.') }}</strong> (selisih Rp {{ number_format($foodCost['variance'],0,',','.') }})</div>
            </div></div></div>
        </div>
        <div class="card table-card"><div class="table-toolbar"><strong>Menu terlaris per jam</strong> <span class="text-muted small">— jam berapa, menu apa paling laku</span></div><div class="card-body p-0"><table class="table mb-0"><thead><tr><th>Jam</th><th>Menu terlaris</th><th class="text-end">Qty</th></tr></thead><tbody>
        @forelse($topMenuPerHour as $h => $t)<tr><td>{{ $h }}</td><td class="fw-semibold">{{ $t['name'] }}</td><td class="text-end">{{ number_format($t['qty']) }}</td></tr>@empty<tr><td colspan="3" class="text-center text-muted">Tidak ada data.</td></tr>@endforelse
        </tbody></table></div></div>
        <div class="card table-card mt-3"><div class="table-toolbar"><strong>Paling cepat laris</strong> <span class="text-muted small">— qty per jam jualan</span></div><div class="card-body p-0"><table class="table mb-0"><thead><tr><th>Menu</th><th class="text-end">Qty</th><th class="text-end">Jam jualan</th><th class="text-end">Laju/jam</th></tr></thead><tbody>
        @forelse($fastest as $f)<tr><td class="fw-semibold">{{ $f['name'] }}</td><td class="text-end">{{ number_format($f['qty']) }}</td><td class="text-end">{{ $f['hours'] }}</td><td class="text-end"><span class="status-badge status-success">{{ $f['rate'] }}</span></td></tr>@empty<tr><td colspan="4" class="text-center text-muted">Tidak ada data.</td></tr>@endforelse
        </tbody></table></div></div>
        <div class="card table-card mt-3"><div class="table-toolbar"><strong>Peta panas jam × menu</strong> <span class="text-muted small">— 8 menu teratas</span></div><div class="card-body p-0"><div class="table-responsive"><table class="table table-sm mb-0"><thead><tr><th>Jam</th>@foreach($topNames as $nm)<th class="text-end">{{ \Illuminate\Support\Str::limit($nm, 12) }}</th>@endforeach</tr></thead><tbody>
        @forelse($menuHour as $h => $row)<tr><td class="fw-semibold">{{ $h }}</td>@foreach($topNames as $pid => $nm)@php $q = $row[$pid] ?? 0; $mx = max(1, max($row)); $a = $q > 0 ? 0.15 + 0.85 * ($q / $mx) : 0; @endphp<td class="text-end" @if($q > 0) style="background:rgba(37,99,235,{{ number_format($a, 2) }});color:#fff;font-weight:bold" @endif>{{ $q > 0 ? number_format($q) : '·' }}</td>@endforeach</tr>@empty<tr><td colspan="9" class="text-center text-muted">Tidak ada data.</td></tr>@endforelse
        </tbody></table></div></div></div>
    </div>
</div>

<div class="row g-app mt-3">
    <div class="col-xl-5">
        <div class="card"><div class="card-header"><h2 class="card-title h6 mb-0">Bagikan tip</h2></div>
        <div class="card-body"><form method="POST" action="/app/resto/tips/distribute">@csrf
            <input type="hidden" name="outlet_id" value="{{ $outletId }}">
            <div class="mb-2"><label class="form-label">Pelayan</label><select name="user_id" class="form-select" required><option value="">—</option>@foreach($waiters as $w)<option value="{{ $w->id }}">{{ $w->name }}</option>@endforeach</select></div>
            <div class="row g-2 mb-2">
                <div class="col-6"><label class="form-label">Nominal</label><input type="number" name="amount" min="1" step="500" class="form-control" required></div>
                <div class="col-6"><label class="form-label">Tanggal</label><input type="date" name="distribution_date" value="{{ $to }}" class="form-control"></div>
            </div>
            <button class="btn btn-primary w-100" type="submit">Catat pembagian</button>
        </form></div></div>
    </div>
    <div class="col-xl-7">
        <div class="card table-card"><div class="table-toolbar"><strong>Riwayat pembagian tip</strong></div>
        <div class="card-body p-0"><table class="table mb-0"><thead><tr><th>Tanggal</th><th>Pelayan</th><th class="text-end">Nominal</th></tr></thead><tbody>
        @forelse($tipRows as $t)<tr><td>{{ $t->distribution_date->format('d/m/y') }}</td><td>{{ $t->waiter?->name }}</td><td class="text-end">Rp {{ number_format($t->amount,0,',','.') }}</td></tr>@empty<tr><td colspan="3" class="text-center text-muted">Belum ada pembagian.</td></tr>@endforelse
        </tbody></table></div></div>
    </div>
</div>
@endsection
