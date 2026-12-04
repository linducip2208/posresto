@extends('app.layout')
@section('title','Resep & Food Cost')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
                <li class="breadcrumb-item active" aria-current="page">Resep</li>
            </ol>
        </nav>
        <h1 class="page-title">Resep & Food Cost</h1>
        <p class="page-subtitle">Komposisi bahan, yield, costing, dan margin per menu.</p>
    </div>
</div>

@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
@if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

<div class="card table-card">
    <div class="table-toolbar"><strong>Daftar resep</strong></div>
    <div class="card-body p-0"><div class="table-responsive"><table class="table mb-0">
        <thead><tr><th>Menu</th><th>Resep</th><th>Yield</th><th>Biaya/porsi</th><th>Margin</th><th>Aksi</th></tr></thead>
        <tbody>
        @forelse($headers as $h)
            @php $v = $h->versions->first(); @endphp
            <tr>
                <td><strong>{{ $h->product?->name ?? '-' }}</strong><br><small class="text-muted">Jual Rp {{ number_format($h->product?->selling_price ?? 0,0,',','.') }}</small></td>
                <td>{{ $h->name }} <span class="badge bg-secondary">{{ $h->status }}</span></td>
                <td>{{ rtrim(rtrim(number_format($h->yield_quantity,2), '0'), '.') }}</td>
                <td>{{ $v ? 'Rp '.number_format($v->cost_per_serving,0,',','.') : '-' }}</td>
                <td>
                    @if($v && $h->product?->selling_price > 0 && $v->cost_per_serving > 0)
                        {{ number_format((1 - $v->cost_per_serving / $h->product->selling_price) * 100, 1) }}%
                    @else - @endif
                </td>
                <td>
                    @foreach($h->versions as $vv)<span class="badge bg-{{ $vv->status === 'active' ? 'success' : ($vv->status === 'draft' ? 'warning' : 'secondary') }}">v{{ $vv->version_number }} {{ $vv->status }}</span> @endforeach
                    <form method="POST" action="/app/resto/recipes/{{ $v?->id }}/recalc" class="d-inline">@csrf<button class="btn btn-sm btn-outline-primary" type="submit" {{ $v ? '' : 'disabled' }}>Hitung ulang</button></form>
                    @if($v && $v->status === 'draft')<form method="POST" action="/app/resto/recipes/versions/{{ $v->id }}/approve" class="d-inline">@csrf<button class="btn btn-sm btn-success" type="submit">Aktifkan</button></form>@endif
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="text-center text-muted">Belum ada resep. Buat dari formulir di bawah.</td></tr>
        @endforelse
        </tbody>
    </table></div></div>
</div>

<div class="row g-app mt-3">
    <div class="col-xl-5">
        <div class="card"><div class="card-header"><h2 class="card-title h6 mb-0">Resep baru</h2></div>
        <div class="card-body"><form method="POST" action="/app/resto/recipes">@csrf
            <div class="mb-2"><label class="form-label">Menu</label><select name="product_id" class="form-select" required><option value="">—</option>@foreach($menus as $m)<option value="{{ $m->id }}">{{ $m->name }}</option>@endforeach</select></div>
            <div class="row g-2 mb-2">
                <div class="col-7"><label class="form-label">Nama resep</label><input name="name" class="form-control" placeholder="mis. Resep Ayam Geprek" required></div>
                <div class="col-5"><label class="form-label">Yield (porsi)</label><input type="number" name="yield_quantity" value="1" min="0.01" step="0.01" class="form-control"></div>
            </div>
            <button class="btn btn-primary w-100" type="submit">Buat draft v1</button>
        </form></div></div>
    </div>
    <div class="col-xl-7">
        <div class="card"><div class="card-header"><h2 class="card-title h6 mb-0">Tambah bahan ke draft</h2></div>
        <div class="card-body"><form method="POST" action="/app/resto/recipes/items">@csrf
            <div class="mb-2"><label class="form-label">Versi draft</label><select name="recipe_version_id" class="form-select" required><option value="">—</option>@foreach($draftVersions as $dv)<option value="{{ $dv->id }}">{{ $dv->header?->product?->name }} — v{{ $dv->version_number }}</option>@endforeach</select></div>
            <div class="row g-2 mb-2">
                <div class="col-6"><label class="form-label">Bahan</label><select name="raw_material_id" class="form-select" required><option value="">—</option>@foreach($materials as $m)<option value="{{ $m->id }}">{{ $m->name }} (Rp {{ number_format($m->cost_per_unit,0,',','.') }})</option>@endforeach</select></div>
                <div class="col-3"><label class="form-label">Qty</label><input type="number" name="quantity" min="0.0001" step="0.0001" class="form-control" required></div>
                <div class="col-3"><label class="form-label">Susut %</label><input type="number" name="waste_percent" value="0" min="0" max="100" step="0.01" class="form-control"></div>
            </div>
            <button class="btn btn-outline-primary w-100" type="submit">Tambah & hitung costing</button>
        </form></div></div>
    </div>
</div>
@endsection
