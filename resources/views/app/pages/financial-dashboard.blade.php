@extends('app.layout')
@section('title','Financial Intelligence')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item"><a href="/app/break-even">BEP</a></li>
            <li class="breadcrumb-item active" aria-current="page">Financial Intelligence</li>
        </ol></nav>
        <h1 class="page-title">Financial Intelligence</h1>
        <p class="page-subtitle">Laba rugi, BEP, target harian &amp; kesehatan keuangan — semua dari transaksi aktual.</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-light" href="/app/break-even"><i class="bi bi-bullseye"></i> BEP Bulanan</a>
    </div>
</div>

<div class="card mb-4"><div class="card-body">
    <form method="GET" action="/app/financial-dashboard" class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label">Outlet</label>
            <select name="outlet_id" class="form-select" onchange="this.form.submit()">
                @foreach($outlets as $o)
                <option value="{{ $o->id }}" {{ (int) $outletId === (int) $o->id ? 'selected' : '' }}>{{ $o->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label">Periode</label>
            <select name="preset" class="form-select" onchange="this.form.submit()">
                @foreach(['today' => 'Hari ini', 'yesterday' => 'Kemarin', 'week' => 'Minggu ini', 'month' => 'Bulan ini', 'last_month' => 'Bulan lalu', 'year' => 'Tahun ini', 'custom' => 'Kustom'] as $k => $l)
                <option value="{{ $k }}" {{ $preset === $k ? 'selected' : '' }}>{{ $l }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label">Dari</label>
            <input type="date" name="start_date" class="form-control" value="{{ $start->format('Y-m-d') }}">
        </div>
        <div class="col-md-2">
            <label class="form-label">Sampai</label>
            <input type="date" name="end_date" class="form-control" value="{{ $end->format('Y-m-d') }}">
        </div>
        <div class="col-md-2">
            <button class="btn btn-primary w-100" type="submit"><i class="bi bi-funnel"></i> Terapkan</button>
        </div>
    </form>
</div></div>

{{-- Status kesehatan --}}
<div class="alert-strip mb-4 {{ $health['status'] === 'UNTUNG' ? 'is-success' : ($health['status'] === 'RUGI' ? 'is-danger' : 'is-warning') }}">
    <i class="bi {{ $health['status'] === 'UNTUNG' ? 'bi-check-circle' : 'bi-exclamation-triangle' }}"></i>
    <div><strong>Status: {{ $health['status'] }}</strong> — periode {{ $start->format('d M Y') }} s/d {{ $end->format('d M Y') }}.
    @foreach($health['alerts'] as $a)<div class="small mt-1">• {{ $a['message'] }}</div>@endforeach
    @if(empty($health['alerts']))<div class="small mt-1">Tidak ada peringatan — pertahankan.</div>@endif
    </div>
</div>

{{-- KPI --}}
<div class="row g-app mb-4">
    @php
    $kpis = [
        ['Net Sales', 'Rp '.number_format($summary['net_sales'],0,',','.'), 'grad-indigo', 'cash', number_format($summary['order_count']).' order'],
        ['Laba Kotor', 'Rp '.number_format($summary['gross_profit'],0,',','.'), 'grad-cyan', 'graph-up', 'HPP Rp '.number_format($summary['cogs'],0,',','.')],
        ['Laba Bersih', 'Rp '.number_format($summary['net_profit'],0,',','.'), $summary['net_profit'] >= 0 ? 'grad-mint' : 'grad-rose', 'wallet2', 'Opex Rp '.number_format($summary['opex_total'],0,',','.')],
        ['BEP Target', $bep['bep_rupiah'] === null ? 'tak terhitung' : 'Rp '.number_format($bep['bep_rupiah'],0,',','.'), 'grad-amber', 'bullseye', $bep['progress'].'% tercapai'],
        ['Kas Bersih', 'Rp '.number_format($summary['cash_net'],0,',','.'), 'grad-indigo', 'safe', 'Masuk Rp '.number_format($summary['cash_in'],0,',','.')],
        ['Nilai Persediaan', 'Rp '.number_format($summary['inventory_value'],0,',','.'), 'grad-cyan', 'boxes', 'Produk + bahan baku'],
        ['Target Harian', $target['required_per_day'] === null ? '-' : 'Rp '.number_format($target['required_per_day'],0,',','.'), 'grad-amber', 'calendar-check', 'Laju Rp '.number_format($target['pace_per_day'],0,',','.') .'/hari'],
        ['Proyeksi Akhir Bulan', 'Rp '.number_format($target['projected_eom'],0,',','.'), $target['bep'] !== null && $target['projected_eom'] >= $target['bep'] ? 'grad-mint' : 'grad-rose', 'flag', $target['eta_date'] ? 'ETA BEP: '.$target['eta_date'] : 'ETA: -'],
    ];
    @endphp
    @foreach($kpis as $k)
    <div class="col-6 col-xl-3">
        <div class="card kpi-card {{ $k[2] }}">
            <div class="kpi-top"><div class="min-w-0"><div class="kpi-label">{{ $k[0] }}</div><div class="kpi-value" style="font-size:1.15rem">{{ $k[1] }}</div></div><span class="icon-box tone-primary"><i class="bi bi-{{ $k[3] }}"></i></span></div>
            <div class="kpi-foot"><span>{{ $k[4] }}</span></div>
        </div>
    </div>
    @endforeach
</div>

<div class="row g-app">
    <div class="col-xl-7">
        <div class="card mb-4">
            <div class="card-header"><div><h2 class="card-title">Omzet vs BEP — 6 bulan</h2><p class="card-subtitle">Basis jurnal, konsisten dengan HPP</p></div></div>
            <div class="card-body"><canvas id="fiHistory" height="220"></canvas></div>
        </div>
        <div class="card mb-4">
            <div class="card-header"><div><h2 class="card-title">Pemasukan vs Pengeluaran</h2><p class="card-subtitle">Periode berjalan</p></div></div>
            <div class="card-body"><canvas id="fiCash" height="200"></canvas></div>
        </div>
        <div class="card mb-4">
            <div class="card-header"><div><h2 class="card-title">Simulasi laba vs BEP</h2><p class="card-subtitle">Tetap Rp {{ number_format($sim['fixed'],0,',','.') }} · margin {{ $sim['cm_ratio'] }}%</p></div></div>
            <div class="table-responsive"><table class="table table-hover align-middle mb-0">
                <thead><tr><th>Level</th><th class="table-num">Penjualan</th><th class="table-num">Laba/Rugi</th><th>Status</th></tr></thead>
                <tbody>
                    @foreach($sim['rows'] as $r)
                    <tr class="{{ $r['level'] == 100 ? 'table-primary' : '' }}">
                        <td class="fw-bold">{{ $r['level'] }}%</td>
                        <td class="table-num">{{ $r['sales'] === null ? '-' : 'Rp '.number_format($r['sales'],0,',','.') }}</td>
                        <td class="table-num {{ ($r['profit'] ?? 0) >= 0 ? 'text-success' : 'text-danger' }} fw-bold">{{ $r['profit'] === null ? '-' : 'Rp '.number_format($r['profit'],0,',','.') }}</td>
                        <td>@if($r['level'] == 100)<span class="status-badge status-info">BEP</span>@elseif(($r['profit'] ?? 0) >= 0)<span class="status-badge status-success">Untung</span>@else<span class="status-badge status-danger">Rugi</span>@endif</td>
                    </tr>
                    @endforeach
                </tbody>
            </table></div>
        </div>
    </div>
    <div class="col-xl-5">
        <div class="card mb-4">
            <div class="card-header"><div><h2 class="card-title">Target harian bulan berjalan</h2><p class="card-subtitle">Hari operasional aktual: {{ $target['sales_days'] }} hari ada penjualan</p></div></div>
            <div class="card-body">
                <ul class="legend-list">
                    <li><span class="legend-dot" style="background:#6366f1"></span><span>Terkumpul (MTD)</span><strong class="ms-auto">Rp {{ number_format($target['mtd_revenue'],0,',','.') }}</strong></li>
                    <li><span class="legend-dot" style="background:#ef4444"></span><span>Sisa ke BEP</span><strong class="ms-auto">{{ $target['remaining'] === null ? '-' : 'Rp '.number_format($target['remaining'],0,',','.') }}</strong></li>
                    <li><span class="legend-dot" style="background:#f59e0b"></span><span>Wajib/hari (sisa bulan)</span><strong class="ms-auto">{{ $target['required_per_day'] === null ? '-' : 'Rp '.number_format($target['required_per_day'],0,',','.') }}</strong></li>
                    <li><span class="legend-dot" style="background:#10b981"></span><span>Hari ini</span><strong class="ms-auto">Rp {{ number_format($target['today_revenue'],0,',','.') }}</strong></li>
                    <li><span class="legend-dot" style="background:#06b6d1"></span><span>Proyeksi akhir bulan</span><strong class="ms-auto">Rp {{ number_format($target['projected_eom'],0,',','.') }}</strong></li>
                </ul>
                <div class="progress mt-3" style="height:22px">
                    <div class="progress-bar {{ $bep['achieved'] ? 'bg-success' : 'bg-warning' }}" style="width:{{ min(100, $bep['progress']) }}%">{{ $bep['progress'] }}%</div>
                </div>
                <p class="small text-muted mt-2 mb-0">Formula: sisa ÷ sisa hari kalender. Laju = MTD ÷ hari berjalan. ETA dihitung dari laju saat ini.</p>
            </div>
        </div>
        <div class="card mb-4">
            <div class="card-header"><div><h2 class="card-title">Laba rugi periode</h2><p class="card-subtitle">Operasional vs jurnal (rekonsiliasi)</p></div></div>
            <div class="card-body">
                <ul class="legend-list">
                    <li><span class="legend-dot" style="background:#6366f1"></span><span>Gross (subtotal)</span><strong class="ms-auto">Rp {{ number_format($summary['gross_sales'],0,',','.') }}</strong></li>
                    <li><span class="legend-dot" style="background:#f59e0b"></span><span>Diskon</span><strong class="ms-auto">− Rp {{ number_format($summary['discount_total'],0,',','.') }}</strong></li>
                    <li><span class="legend-dot" style="background:#ef4444"></span><span>Refund/retur</span><strong class="ms-auto">− Rp {{ number_format($summary['refund_total'],0,',','.') }}</strong></li>
                    <li><span class="legend-dot" style="background:#10b981"></span><span>Net sales</span><strong class="ms-auto">Rp {{ number_format($summary['net_sales'],0,',','.') }}</strong></li>
                    <li><span class="legend-dot" style="background:#8b5cf6"></span><span>Pendapatan jurnal</span><strong class="ms-auto">Rp {{ number_format($summary['revenue_journal'],0,',','.') }}</strong></li>
                    <li><span class="legend-dot" style="background:#ef4444"></span><span>HPP terjual</span><strong class="ms-auto">− Rp {{ number_format($summary['cogs'],0,',','.') }}</strong></li>
                    <li><span class="legend-dot" style="background:#f59e0b"></span><span>Beban operasional</span><strong class="ms-auto">− Rp {{ number_format($summary['opex_total'],0,',','.') }}</strong></li>
                    <li><span class="legend-dot" style="{{ $summary['net_profit'] >= 0 ? 'background:#10b981' : 'background:#ef4444' }}"></span><span>Laba bersih</span><strong class="ms-auto">Rp {{ number_format($summary['net_profit'],0,',','.') }}</strong></li>
                </ul>
                <p class="small text-muted mt-2 mb-0">Pajak Rp {{ number_format($summary['tax_total'],0,',','.') }} · Service Rp {{ number_format($summary['service_total'],0,',','.') }} · Kembalian Rp {{ number_format($summary['change_given'],0,',','.') }} (tak masuk kas) · Tip titipan Rp {{ number_format($summary['tip_total'],0,',','.') }}.</p>
            </div>
        </div>
    </div>
</div>

<div class="card table-card">
    <div class="card-header"><div><h2 class="card-title">Profitabilitas menu</h2><p class="card-subtitle">HPP dari snapshot saat terjual · rekomendasi otomatis</p></div></div>
    <div class="table-responsive"><table class="table table-hover align-middle mb-0">
        <thead><tr><th>Menu</th><th class="table-num">Qty</th><th class="table-num">Omzet</th><th class="table-num">HPP</th><th class="table-num">Margin</th><th class="table-num">Food cost</th><th>Rekomendasi</th></tr></thead>
        <tbody>
            @forelse(array_slice($menu, 0, 30) as $m)
            <tr>
                <td class="fw-semibold">{{ $m['name'] }}<div class="small text-muted">{{ $m['category'] ?? '-' }}</div></td>
                <td class="table-num">{{ number_format($m['qty']) }}</td>
                <td class="table-num">Rp {{ number_format($m['revenue'],0,',','.') }}</td>
                <td class="table-num">Rp {{ number_format($m['cogs'],0,',','.') }}{{ $m['estimated'] ? '*' : '' }}</td>
                <td class="table-num {{ $m['margin'] >= 0 ? 'text-success' : 'text-danger' }} fw-bold">Rp {{ number_format($m['margin'],0,',','.') }}</td>
                <td class="table-num">{{ $m['food_cost_pct'] }}%</td>
                <td class="small">{{ $m['recommendation'] }}</td>
            </tr>
            @empty
            <tr><td colspan="7" class="text-center text-muted py-4">Belum ada penjualan di periode ini.</td></tr>
            @endforelse
        </tbody>
    </table></div>
</div>
<p class="small text-muted mt-2">* HPP estimasi (item lama tanpa snapshot) — memakai harga pokok produk saat ini.</p>

@php
$histJson = json_encode(array_map(function ($h) { return ['p' => $h['period'], 'rev' => $h['revenue'], 'bep' => $h['bep_rupiah']]; }, $history));
@endphp
@push('scripts')
<script>
(function(){
    var hist = {!! $histJson !!};
    var c1 = document.getElementById('fiHistory');
    if (c1 && window.Chart) {
        new Chart(c1, {type:'line', data:{labels: hist.map(h=>h.p), datasets:[
            {label:'Omzet', data: hist.map(h=>h.rev), borderColor:'#6366f1', backgroundColor:'rgba(99,102,241,.15)', fill:true, tension:.3},
            {label:'BEP', data: hist.map(h=>h.bep), borderColor:'#ef4444', borderDash:[6,4], fill:false, tension:.3, spanGaps:true}
        ]}, options:{responsive:true, plugins:{legend:{position:'bottom'}}}});
    }
    var c2 = document.getElementById('fiCash');
    if (c2 && window.Chart) {
        new Chart(c2, {type:'bar', data:{labels:['Kas masuk','Kas keluar'], datasets:[{data:[{{ $summary['cash_in'] }}, {{ $summary['cash_out'] }}], backgroundColor:['#10b981','#ef4444']}]}, options:{responsive:true, plugins:{legend:{display:false}}}});
    }
})();
</script>
@endpush
@endsection
