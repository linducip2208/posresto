@extends('app.layout')
@section('title','Kitchen Display')

@section('content')
<script>
// Pantau tiket baru tiap 15 detik; reload + bunyi hanya bila ada perubahan.
// Dilewati saat staf mengetik; penyegar paksa tiap 5 menit sebagai fallback.
(function(){
    var station = new URLSearchParams(window.location.search).get('station_id') || '0';
    var last = null;
    function beep(){
        try {
            var Ctx = window.AudioContext || window.webkitAudioContext;
            var ctx = new Ctx();
            var o = ctx.createOscillator(), g = ctx.createGain();
            o.connect(g); g.connect(ctx.destination);
            o.frequency.value = 880; g.gain.value = 0.15;
            o.start(); o.stop(ctx.currentTime + 0.4);
        } catch (e) {}
    }
    function ping(){
        var a = document.activeElement;
        if (a && /INPUT|TEXTAREA|SELECT/.test(a.tagName)) return;
        fetch('/app/resto/kitchen/ping?station_id=' + encodeURIComponent(station), {headers: {'X-Requested-With': 'XMLHttpRequest'}})
            .then(function(r){ return r.json(); })
            .then(function(j){
                if (last && (j.active !== last.active || j.ready !== last.ready || j.newest_id !== last.newest_id)) {
                    if ((j.newest_id || 0) > (last.newest_id || 0)) beep();
                    window.location.reload();
                    return;
                }
                last = j;
            }).catch(function(){});
    }
    setInterval(ping, 15000);
    setTimeout(function(){ window.location.reload(); }, 300000);
})();
</script>
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
                <li class="breadcrumb-item active" aria-current="page">Kitchen Display</li>
            </ol>
        </nav>
        <h1 class="page-title">Kitchen Display</h1>
        <p class="page-subtitle">Tiket dapur per stasiun — refresh otomatis 60 detik.</p>
    </div>
    <div class="page-actions">
        <form method="GET" action="/app/kitchen-display" class="d-inline-flex gap-2">
            <select name="station_id" class="form-select" onchange="this.form.submit()">
                <option value="0">Semua stasiun</option>
                @foreach($stations as $st)<option value="{{ $st->id }}" {{ (int)$stationId === $st->id ? 'selected' : '' }}>{{ $st->name }}</option>@endforeach
            </select>
            <select name="status" class="form-select" onchange="this.form.submit()">
                <option value="active" {{ $status === 'active' ? 'selected' : '' }}>Aktif</option>
                <option value="ready" {{ $status === 'ready' ? 'selected' : '' }}>Siap saji</option>
                <option value="done" {{ $status === 'done' ? 'selected' : '' }}>Selesai</option>
                <option value="all" {{ $status === 'all' ? 'selected' : '' }}>Semua</option>
            </select>
        </form>
    </div>
</div>

@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
@if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

<div class="row g-app mb-3">
    <div class="col-xl-6">
        <div class="card"><div class="card-body py-2">
            <form method="POST" action="/app/resto/kitchen/stations" class="d-flex gap-2">@csrf
                <input name="name" class="form-control" placeholder="Stasiun baru (mis. Grill)" required maxlength="100">
                <input name="code" class="form-control" placeholder="Kode" maxlength="20" style="max-width:110px">
                <button class="btn btn-outline-primary" type="submit">Tambah</button>
            </form>
        </div></div>
    </div>
    <div class="col-xl-6">
        <div class="card"><div class="card-body py-2">
            <form method="POST" action="/app/resto/kitchen/printers" class="d-flex gap-2">@csrf
                <select name="kitchen_station_id" class="form-select"><option value="">Semua stasiun</option>@foreach($stations as $st)<option value="{{ $st->id }}">{{ $st->name }}</option>@endforeach</select>
                <input name="printer_name" class="form-control" placeholder="Nama printer" required maxlength="100">
                <button class="btn btn-outline-primary" type="submit">Printer</button>
            </form>
            @if($printers->count())<div class="small text-muted mt-1">Printer: {{ $printers->map(fn($p)=>($p->station?->name ?? 'Semua').' → '.$p->printer_name)->join(', ') }}</div>@endif
        </div></div>
    </div>
</div>

<div class="row g-app mb-4">
    <div class="col-6 col-xl-3"><div class="card kpi-card grad-indigo"><div class="kpi-top"><div class="min-w-0"><div class="kpi-label">Baru / diterima</div><div class="kpi-value">{{ number_format($stats['new']) }}</div></div><span class="icon-box tone-primary"><i class="bi bi-bell"></i></span></div></div></div>
    <div class="col-6 col-xl-3"><div class="card kpi-card grad-amber"><div class="kpi-top"><div class="min-w-0"><div class="kpi-label">Dimasak</div><div class="kpi-value">{{ number_format($stats['preparing']) }}</div></div><span class="icon-box tone-warning"><i class="bi bi-fire"></i></span></div></div></div>
    <div class="col-6 col-xl-3"><div class="card kpi-card grad-cyan"><div class="kpi-top"><div class="min-w-0"><div class="kpi-label">Siap saji</div><div class="kpi-value">{{ number_format($stats['ready']) }}</div></div><span class="icon-box tone-cyan"><i class="bi bi-check2-circle"></i></span></div></div></div>
    <div class="col-6 col-xl-3"><div class="card kpi-card grad-rose"><div class="kpi-top"><div class="min-w-0"><div class="kpi-label">Terlambat</div><div class="kpi-value">{{ number_format($stats['delayed']) }}</div></div><span class="icon-box tone-danger"><i class="bi bi-alarm"></i></span></div></div></div>
</div>

<div class="row g-app">
@forelse($tickets as $t)
    <div class="col-md-6 col-xl-4">
        <div class="card mb-4 {{ $t->is_delayed ? 'border-danger' : '' }}">
            <div class="card-header d-flex justify-content-between align-items-center">
                <strong>{{ $t->ticket_number }}</strong>
                <span class="badge bg-{{ $t->status === 'ready' ? 'success' : ($t->status === 'served' ? 'secondary' : 'warning') }}">{{ ucfirst($t->status) }}</span>
            </div>
            <div class="card-body">
                <div class="small text-muted mb-2">Order #{{ $t->order?->order_number }} &middot; {{ $t->station?->name ?? 'Tanpa stasiun' }} &middot; {{ $t->created_at?->format('H:i') }} ({{ $t->created_at?->diffForHumans() }})@if($t->is_delayed) &middot; <span class="text-danger">TERLAMBAT</span>@endif</div>
                @if($t->notes)<div class="alert alert-warning py-1 small">{{ $t->notes }}</div>@endif
                <ul class="list-group list-group-flush mb-2">
                    @foreach($t->items as $it)
                    <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                        <span>{{ $it->completed_quantity }}/{{ $it->quantity }} &times; {{ $it->product_name_snapshot }} <span class="badge bg-light text-dark">{{ $it->status }}</span>@if($it->notes)<br><small class="text-muted">{{ $it->notes }}</small>@endif</span>
                    </li>
                    @endforeach
                </ul>
                <div class="d-flex flex-wrap gap-1">
                    @if(in_array($t->status, ['new']))<form method="POST" action="/app/resto/kitchen/{{ $t->id }}/advance">@csrf<input type="hidden" name="to" value="accepted"><button class="btn btn-sm btn-primary" type="submit">Terima</button></form>@endif
                    @if(in_array($t->status, ['accepted']))<form method="POST" action="/app/resto/kitchen/{{ $t->id }}/advance">@csrf<input type="hidden" name="to" value="preparing"><button class="btn btn-sm btn-warning" type="submit">Masak</button></form>@endif
                    @if(in_array($t->status, ['new','accepted','preparing']))<form method="POST" action="/app/resto/kitchen/{{ $t->id }}/advance">@csrf<input type="hidden" name="to" value="ready"><button class="btn btn-sm btn-success" type="submit">Siap</button></form>@endif
                    @if($t->status === 'ready')<form method="POST" action="/app/resto/kitchen/{{ $t->id }}/advance">@csrf<input type="hidden" name="to" value="served"><button class="btn btn-sm btn-success" type="submit">Sajikan</button></form>@endif
                    @if($t->status === 'served')<form method="POST" action="/app/resto/kitchen/{{ $t->id }}/recall">@csrf<button class="btn btn-sm btn-outline-danger" type="submit" onclick="return confirm('Recall tiket ke dapur?')">Recall</button></form>@endif
                    @if(!in_array($t->status, ['served','cancelled']))<form method="POST" action="/app/resto/kitchen/{{ $t->id }}/advance">@csrf<input type="hidden" name="to" value="cancelled"><button class="btn btn-sm btn-outline-danger" type="submit" onclick="return confirm('Batalkan tiket?')">Batal</button></form>@endif
                </div>
            </div>
        </div>
    </div>
@empty
    <div class="col-12"><div class="alert alert-info">Tidak ada tiket pada filter ini.</div></div>
@endforelse
</div>
@endsection
