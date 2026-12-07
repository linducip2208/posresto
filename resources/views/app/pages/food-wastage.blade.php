@extends('app.layout')
@section('title','Food Waste')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
                <li class="breadcrumb-item active" aria-current="page">Food Waste</li>
            </ol>
        </nav>
        <h1 class="page-title">Food Waste</h1>
        <p class="page-subtitle">Catat bahan/makanan terbuang — stok berkurang + tercatat biaya.</p>
    </div>
</div>

@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
@if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

<div class="row g-app">
    <div class="col-xl-7">
        <div class="card table-card"><div class="table-toolbar"><strong>100 catatan terakhir</strong></div>
        <div class="card-body p-0">
            @forelse($records as $w)
            <div class="border-bottom p-2">
                <div class="d-flex justify-content-between"><strong>{{ $w->waste_date->format('d/m/Y') }}</strong><span class="badge bg-secondary">{{ $w->reason }}</span></div>
                <ul class="mb-1 small">@foreach($w->items as $it)<li>{{ rtrim(rtrim(number_format($it->quantity,2),'0'),'.') }} &times; {{ $it->rawMaterial?->name ?? $it->product_id }} — Rp {{ number_format($it->total_cost,0,',','.') }}</li>@endforeach</ul>
                <div class="small text-muted">Total Rp {{ number_format($w->total_cost,0,',','.') }}@if($w->notes) &middot; {{ $w->notes }}@endif</div>
            </div>
            @empty
            <p class="text-muted p-3 mb-0">Belum ada catatan waste.</p>
            @endforelse
        </div></div>
    </div>
    <div class="col-xl-5">
        <div class="card"><div class="card-header"><h2 class="card-title h6 mb-0">Catat waste</h2></div>
        <div class="card-body"><form method="POST" action="/app/resto/wastage">@csrf
            <div class="row g-2 mb-2">
                <div class="col-6"><label class="form-label">Tanggal</label><input type="date" name="waste_date" value="{{ today()->toDateString() }}" class="form-control" required></div>
                <div class="col-6"><label class="form-label">Alasan</label><select name="reason" class="form-select" required><option value="spoiled">Basi/rusak</option><option value="overcooked">Gagal masak</option><option value="expired">Kedaluwarsa</option><option value="customer_return">Retur pelanggan</option><option value="prep_waste">Sisa persiapan</option><option value="other">Lainnya</option></select></div>
            </div>
            <div class="mb-2"><label class="form-label">Bahan</label><select name="raw_material_id" class="form-select" required><option value="">—</option>@foreach($materials as $m)<option value="{{ $m->id }}">{{ $m->name }} (stok {{ $m->current_stock }})</option>@endforeach</select></div>
            <div class="mb-2"><label class="form-label">Qty terbuang</label><input type="number" name="quantity" min="0.01" step="0.01" class="form-control" required></div>
            <div class="mb-2"><label class="form-label">Catatan</label><input name="notes" class="form-control" maxlength="255"></div>
            <button class="btn btn-primary w-100" type="submit" onclick="return confirm('Catat waste dan kurangi stok?')">Catat waste</button>
        </form></div></div>
    </div>
</div>
@endsection
