@extends('app.layout')
@section('title','Floor Plan')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
                <li class="breadcrumb-item active" aria-current="page">Floor Plan</li>
            </ol>
        </nav>
        <h1 class="page-title">Floor Plan</h1>
        <p class="page-subtitle">Denah meja, status hunian, dan sesi aktif per outlet.</p>
    </div>
</div>

@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
@if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

<div class="row g-app mb-4">
    <div class="col-6 col-xl-3"><div class="card kpi-card grad-indigo"><div class="kpi-top"><div class="min-w-0"><div class="kpi-label">Total meja</div><div class="kpi-value">{{ number_format($stats['total']) }}</div></div><span class="icon-box tone-primary"><i class="bi bi-grid-1x2"></i></span></div></div></div>
    <div class="col-6 col-xl-3"><div class="card kpi-card grad-cyan"><div class="kpi-top"><div class="min-w-0"><div class="kpi-label">Tersedia</div><div class="kpi-value">{{ number_format($stats['available']) }}</div></div><span class="icon-box tone-cyan"><i class="bi bi-check-circle"></i></span></div></div></div>
    <div class="col-6 col-xl-3"><div class="card kpi-card grad-amber"><div class="kpi-top"><div class="min-w-0"><div class="kpi-label">Terisi</div><div class="kpi-value">{{ number_format($stats['occupied']) }}</div></div><span class="icon-box tone-warning"><i class="bi bi-people"></i></span></div></div></div>
    <div class="col-6 col-xl-3"><div class="card kpi-card grad-rose"><div class="kpi-top"><div class="min-w-0"><div class="kpi-label">Sesi open</div><div class="kpi-value">{{ number_format($stats['open_sessions']) }}</div></div><span class="icon-box tone-danger"><i class="bi bi-receipt"></i></span></div></div></div>
</div>

@forelse($areas as $area)<div class="card table-card mb-4">
    <div class="table-toolbar"><strong>{{ $area->name }}</strong><span class="text-muted ms-2">{{ ucfirst($area->area_type) }} &middot; lantai {{ $area->floor }}</span><a href="/app/floor-editor" class="btn btn-sm btn-outline-primary ms-auto">Editor denah</a></div>
    <div class="card-body">
        <div class="row g-3">
            @foreach($area->tables as $t)
            @php $sess = $openSessions->firstWhere('dining_table_id', $t->id); @endphp
            <div class="col-6 col-md-4 col-xl-3">
                <div class="card h-100 border-{{ $t->status === 'available' ? 'success' : ($t->status === 'occupied' ? 'warning' : 'secondary') }}">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <strong>{{ $t->name }}</strong>
                            <span class="badge bg-{{ $t->status === 'available' ? 'success' : ($t->status === 'occupied' ? 'warning' : 'secondary') }}">{{ ucfirst($t->status) }}</span>
                        </div>
                        <div class="text-muted small mb-2">Kapasitas {{ $t->capacity }} &middot; {{ $t->code }}</div>
                        @if($sess)
                        <div class="small mb-2">Sesi <strong>{{ $sess->session_number }}</strong> &middot; {{ $sess->guest_count }} tamu{{ $sess->orders->count() ? ' &middot; '.$sess->orders->count().' order' : '' }}</div>
                        <form method="POST" action="/app/resto/sessions/{{ $sess->id }}/close" class="d-inline">@csrf<button class="btn btn-sm btn-outline-secondary" type="submit">Tutup sesi</button></form>
                        @else
                        <form method="POST" action="/app/resto/sessions/open" class="d-flex gap-2">@csrf
                            <input type="hidden" name="dining_table_id" value="{{ $t->id }}">
                            <input type="number" name="guest_count" value="1" min="1" max="50" class="form-control form-control-sm" style="max-width:70px" title="Jumlah tamu">
                            <button class="btn btn-sm btn-primary" type="submit">Buka</button>
                        </form>
                        @endif
                    </div>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</div>
@empty
<div class="alert alert-info">Belum ada area/meja. Tambahkan area &amp; meja dulu agar floor plan tampil.</div>
@endforelse

<div class="card table-card">
    <div class="table-toolbar"><strong>Sesi open</strong></div>
    <div class="card-body p-0">
        <div class="table-responsive"><table class="table mb-0">
            <thead><tr><th>Sesi</th><th>Meja</th><th>Tamu</th><th>Dibuka</th><th>Order</th><th>Aksi</th></tr></thead>
            <tbody>
            @forelse($openSessions as $s)
                <tr>
                    <td><strong>{{ $s->session_number }}</strong></td>
                    <td>{{ $s->table?->name ?? '-' }}</td>
                    <td>{{ $s->guest_count }}</td>
                    <td>{{ $s->opened_at?->format('H:i') }}</td>
                    <td>{{ $s->orders->count() }}</td>
                    <td>
                        <form method="POST" action="/app/resto/sessions/{{ $s->id }}/transfer" class="d-inline-flex gap-1">@csrf
                            <select name="dining_table_id" class="form-select form-select-sm" required>
                                @foreach($tables->where('status','available') as $opt)<option value="{{ $opt->id }}">{{ $opt->name }}</option>@endforeach
                            </select>
                            <button class="btn btn-sm btn-outline-primary" type="submit">Pindah</button>
                        </form>
                        @if($openSessions->where('id','!=',$s->id)->count())
                        <form method="POST" action="/app/resto/sessions/{{ $s->id }}/merge" class="d-inline-flex gap-1 mt-1">@csrf
                            <select name="source_session_id" class="form-select form-select-sm" required>
                                @foreach($openSessions->where('id','!=',$s->id) as $src)<option value="{{ $src->id }}">{{ $src->session_number }}</option>@endforeach
                            </select>
                            <button class="btn btn-sm btn-outline-secondary" type="submit" onclick="return confirm('Gabung sesi?')">Gabung</button>
                        </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted">Tidak ada sesi open.</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </div>
</div>

@if(($openCalls ?? collect())->count())
<div class="card table-card border-warning">
    <div class="table-toolbar"><strong>🔔 Panggilan aktif ({{ $openCalls->count() }})</strong></div>
    <div class="card-body p-0"><div class="table-responsive"><table class="table mb-0">
        <thead><tr><th>Waktu</th><th>Meja</th><th>Jenis</th><th>Aksi</th></tr></thead>
        <tbody>
        @foreach($openCalls as $c)
            <tr>
                <td>{{ $c->created_at?->format('H:i') }}</td>
                <td>{{ $c->table?->name ?? '—' }}</td>
                <td><span class="badge bg-warning">{{ $c->call_type === 'bill' ? 'Minta bill' : 'Panggil pelayan' }}</span></td>
                <td class="text-nowrap">
                    <form method="POST" action="/app/resto/calls/{{ $c->id }}" class="d-inline">@csrf<input type="hidden" name="action" value="ack"><button class="btn btn-sm btn-primary" type="submit">Terima</button></form>
                    <form method="POST" action="/app/resto/calls/{{ $c->id }}" class="d-inline">@csrf<input type="hidden" name="action" value="done"><button class="btn btn-sm btn-success" type="submit">Selesai</button></form>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table></div></div>
</div>
@endif
@endsection
