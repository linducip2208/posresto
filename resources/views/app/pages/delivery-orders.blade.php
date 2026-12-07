@extends('app.layout')
@section('title','Delivery')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
                <li class="breadcrumb-item active" aria-current="page">Delivery</li>
            </ol>
        </nav>
        <h1 class="page-title">Delivery</h1>
        <p class="page-subtitle">Antar order, tetapkan kurir, lacak status.</p>
    </div>
    <div class="page-actions">
        <form method="GET" action="/app/delivery-orders" class="d-inline">
            <select name="status" class="form-select" onchange="this.form.submit()">
                <option value="active" {{ $status === 'active' ? 'selected' : '' }}>Aktif</option>
                <option value="all" {{ $status === 'all' ? 'selected' : '' }}>Semua</option>
                <option value="pending" {{ $status === 'pending' ? 'selected' : '' }}>Pending</option>
                <option value="delivered" {{ $status === 'delivered' ? 'selected' : '' }}>Terkirim</option>
            </select>
        </form>
    </div>
</div>

@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
@if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

<div class="row g-app mb-4">
    <div class="col-4"><div class="card kpi-card grad-amber"><div class="kpi-top"><div class="min-w-0"><div class="kpi-label">Menunggu</div><div class="kpi-value">{{ number_format($stats['pending']) }}</div></div><span class="icon-box tone-warning"><i class="bi bi-hourglass"></i></span></div></div></div>
    <div class="col-4"><div class="card kpi-card grad-cyan"><div class="kpi-top"><div class="min-w-0"><div class="kpi-label">Di jalan</div><div class="kpi-value">{{ number_format($stats['on_the_way']) }}</div></div><span class="icon-box tone-cyan"><i class="bi bi-truck"></i></span></div></div></div>
    <div class="col-4"><div class="card kpi-card grad-indigo"><div class="kpi-top"><div class="min-w-0"><div class="kpi-label">Terkirim</div><div class="kpi-value">{{ number_format($stats['delivered']) }}</div></div><span class="icon-box tone-primary"><i class="bi bi-check2-circle"></i></span></div></div></div>
</div>

<div class="card table-card"><div class="table-toolbar"><strong>Pengiriman ({{ $deliveries->count() }})</strong></div>
<div class="card-body p-0"><div class="table-responsive"><table class="table mb-0">
    <thead><tr><th>No</th><th>Order</th><th>Penerima & alamat</th><th>Kurir</th><th>Status</th><th>Aksi</th></tr></thead>
    <tbody>
    @forelse($deliveries as $d)
        <tr>
            <td><strong>{{ $d->delivery_number }}</strong><br><small class="text-muted">{{ $d->created_at?->format('d/m H:i') }}</small></td>
            <td>#{{ $d->order?->order_number }}<br><small class="text-muted">Rp {{ number_format($d->order?->total_amount ?? 0,0,',','.') }}</small></td>
            <td>{{ $d->recipient_name ?? '—' }}<br><small class="text-muted">{{ $d->shipping_address }}</small></td>
            <td>{{ $d->driver?->name ?? '—' }}</td>
            <td><span class="badge bg-secondary">{{ ucfirst($d->status) }}</span></td>
            <td class="text-nowrap">
                @if(!in_array($d->status,['delivered','cancelled']))
                <form method="POST" action="/app/resto/deliveries/{{ $d->id }}/assign" class="d-inline-flex gap-1 mb-1">@csrf
                    <select name="driver_id" class="form-select form-select-sm" required><option value="">Kurir...</option>@foreach($drivers as $dr)<option value="{{ $dr->id }}" {{ $d->driver_id == $dr->id ? 'selected' : '' }}>{{ $dr->name }}</option>@endforeach</select>
                    <button class="btn btn-sm btn-outline-primary" type="submit">OK</button>
                </form>
                <form method="POST" action="/app/resto/deliveries/{{ $d->id }}/advance" class="d-inline">@csrf<button class="btn btn-sm btn-success" type="submit">Maju</button></form>
                @endif
            </td>
        </tr>
    @empty
        <tr><td colspan="6" class="text-center text-muted">Tidak ada pengiriman.</td></tr>
    @endforelse
    </tbody>
</table></div></div></div>

<div class="card mt-3"><div class="table-toolbar"><strong>Zona tarif</strong></div>
<div class="card-body">
    <form method="POST" action="/app/resto/zones" class="d-flex gap-2 mb-2">@csrf
        <input name="name" class="form-control" placeholder="Nama zona" required maxlength="100">
        <input type="number" name="fee" min="0" step="500" class="form-control" placeholder="Ongkir" required style="max-width:140px">
        <button class="btn btn-outline-primary" type="submit">Tambah</button>
    </form>
    <ul class="list-group list-group-flush">
    @forelse($zones as $z)
        <li class="list-group-item d-flex justify-content-between align-items-center px-0">{{ $z->name }} — <strong>Rp {{ number_format($z->fee,0,',','.') }}</strong>
        <form method="POST" action="/app/resto/zones/{{ $z->id }}">@csrf @method('DELETE')<button class="btn btn-sm btn-link text-danger" type="submit" onclick="return confirm('Hapus zona ini?')">&times;</button></form></li>
    @empty<li class="list-group-item px-0 text-muted">Belum ada zona (pakai ongkir flat).</li>@endforelse
    </ul>
</div></div>
@endsection
