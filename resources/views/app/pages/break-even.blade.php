@extends('app.layout')
@section('title','Titik Impas (BEP)')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item"><a href="/app/expenses">Expenses</a></li>
            <li class="breadcrumb-item active" aria-current="page">BEP</li>
        </ol></nav>
        <h1 class="page-title">Titik Impas Bulanan</h1>
        <p class="page-subtitle">Minimal harus terjual berapa agar sewa, gaji, listrik/air, bahan baku &amp; gas tertutup.</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-light" href="/app/recurring-expenses"><i class="bi bi-arrow-repeat"></i> Biaya rutin</a>
    </div>
</div>

<div class="card mb-4"><div class="card-body">
    <form method="GET" action="/app/break-even" class="row g-2 align-items-end">
        <div class="col-md-5">
            <label class="form-label">Outlet</label>
            <select name="outlet_id" class="form-select" onchange="this.form.submit()">
                @foreach($outlets as $o)
                <option value="{{ $o->id }}" {{ (int) $outletId === (int) $o->id ? 'selected' : '' }}>{{ $o->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label">Bulan</label>
            <select name="month" class="form-select" onchange="this.form.submit()">
                @for($m = 1; $m <= 12; $m++)
                <option value="{{ $m }}" {{ (int) $month === $m ? 'selected' : '' }}>{{ \Carbon\Carbon::create(null, $m, 1)->translatedFormat('F') }}</option>
                @endfor
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label">Tahun</label>
            <select name="year" class="form-select" onchange="this.form.submit()">
                @for($y = now()->format('Y') - 1; $y <= now()->format('Y') + 1; $y++)
                <option value="{{ $y }}" {{ (int) $year === (int) $y ? 'selected' : '' }}>{{ $y }}</option>
                @endfor
            </select>
        </div>
    </form>
</div></div>

@if($data['achieved'])
<div class="alert-strip is-success mb-4"><i class="bi bi-check-circle"></i><div><strong>Sudah impas!</strong> Omzet {{ $data['period'] }} Rp {{ number_format($data['revenue'],0,',','.') }} sudah menutup seluruh modal Rp {{ number_format($data['fixed_total'] + $data['variable_total'],0,',','.') }}.</div></div>
@elseif($data['bep_rupiah'] !== null)
<div class="alert-strip is-warning mb-4"><i class="bi bi-exclamation-triangle"></i><div>Kurang <strong>Rp {{ number_format($data['shortage'],0,',','.') }}</strong> lagi untuk impas bulan {{ $data['period'] }} ({{ $data['progress'] }}% tercapai).</div></div>
@else
<div class="alert-strip is-danger mb-4"><i class="bi bi-exclamation-triangle"></i><div>Belum bisa dihitung: belum ada omzet atau margin kontribusi nol/negatif. Pastikan ada penjualan dan HPP tercatat.</div></div>
@endif

<div class="row g-app mb-4">
    <div class="col-6 col-xl-3">
        <div class="card kpi-card grad-indigo">
            <div class="kpi-top"><div class="min-w-0"><div class="kpi-label">Minimal omzet (BEP)</div><div class="kpi-value">{{ $data['bep_rupiah'] === null ? '-' : 'Rp '.number_format($data['bep_rupiah'],0,',','.') }}</div></div><span class="icon-box tone-primary"><i class="bi bi-bullseye"></i></span></div>
            <div class="kpi-foot"><span>{{ $data['bep_units'] === null ? 'belum terhitung' : '≈ '.$data['bep_units'].' porsi @ Rp '.number_format($data['avg_price'],0,',','.') }}</span></div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card kpi-card grad-cyan">
            <div class="kpi-top"><div class="min-w-0"><div class="kpi-label">Terjual bulan ini</div><div class="kpi-value">{{ number_format($data['sold_units'],0,',','.') }} porsi</div></div><span class="icon-box tone-cyan"><i class="bi bi-receipt"></i></span></div>
            <div class="kpi-foot"><span>Rp {{ number_format($data['revenue'],0,',','.') }} dari {{ $data['order_count'] }} order ({{ $data['progress'] }}% dari BEP)</span></div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card kpi-card grad-mint">
            <div class="kpi-top"><div class="min-w-0"><div class="kpi-label">Biaya tetap</div><div class="kpi-value">Rp {{ number_format($data['fixed_total'],0,',','.') }}</div></div><span class="icon-box tone-success"><i class="bi bi-house-gear"></i></span></div>
            <div class="kpi-foot"><span>sewa • gaji • listrik/air</span></div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card kpi-card grad-amber">
            <div class="kpi-top"><div class="min-w-0"><div class="kpi-label">Biaya variabel</div><div class="kpi-value">Rp {{ number_format($data['variable_total'],0,',','.') }}</div></div><span class="icon-box tone-warning"><i class="bi bi-basket"></i></span></div>
            <div class="kpi-foot"><span>HPP Rp {{ number_format($data['cogs'],0,',','.') }} + operasional Rp {{ number_format($data['variable_expenses'],0,',','.') }}</span></div>
        </div>
    </div>
</div>

<div class="row g-app">
    <div class="col-xl-7">
        <div class="card mb-4">
            <div class="card-header"><div><h2 class="card-title">Rincian modal bulan {{ $data['period'] }}</h2><p class="card-subtitle">Tetap vs variabel · semua dari database</p></div></div>
            <div class="card-body">
                <div class="progress mb-3" style="height:22px">
                    <div class="progress-bar bg-success" style="width:{{ $data['progress'] }}%">{{ $data['progress'] }}%</div>
                </div>
                <ul class="legend-list">
                    <li><span class="legend-dot" style="background:#6366f1"></span><span>Omzet</span><strong class="ms-auto">Rp {{ number_format($data['revenue'],0,',','.') }}</strong></li>
                    <li><span class="legend-dot" style="background:#ef4444"></span><span>HPP (bahan baku dari BOM)</span><strong class="ms-auto">Rp {{ number_format($data['cogs'],0,',','.') }}</strong></li>
                    <li><span class="legend-dot" style="background:#f59e0b"></span><span>Biaya variabel lain</span><strong class="ms-auto">Rp {{ number_format($data['variable_expenses'],0,',','.') }}</strong></li>
                    @foreach($data['fixed_detail'] as $cat => $tot)
                    <li><span class="legend-dot" style="background:#10b981"></span><span> Tetap: {{ $cat }}</span><strong class="ms-auto">Rp {{ number_format($tot,0,',','.') }}</strong></li>
                    @endforeach
                    <li><span class="legend-dot" style="background:#06b6d1"></span><span>Margin kontribusi ({{ $data['cm_ratio'] }}%)</span><strong class="ms-auto">Rp {{ number_format($data['contribution'],0,',','.') }}</strong></li>
                </ul>
            </div>
        </div>
    </div>
    <div class="col-xl-5">
        <div class="card mb-4">
            <div class="card-header"><div><h2 class="card-title">Cara baca</h2><p class="card-subtitle">Rumus titik impas</p></div></div>
            <div class="card-body small text-muted">
                <p class="mb-2"><strong class="text-dark">BEP = biaya tetap ÷ rasio margin kontribusi.</strong> Margin kontribusi = omzet − biaya variabel (HPP + operasional).</p>
                <p class="mb-2">Biaya tetap (sewa, gaji, listrik/air) wajib tertutup dulu setiap bulan — diambil otomatis dari pengeluaran kategori tersebut termasuk yang diposting dari biaya rutin.</p>
                <p class="mb-0">Contoh: biaya tetap Rp 10 jt, margin 40% → minimal omzet Rp 25 jt (≈ dihitung ke porsi memakai harga jual rata-rata).</p>
            </div>
        </div>
    </div>
</div>
@endsection
