@extends('app.layout')
@section('title','Batch Bahan')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
                <li class="breadcrumb-item active" aria-current="page">Batch Bahan</li>
            </ol>
        </nav>
        <h1 class="page-title">Batch Bahan (FIFO/FEFO)</h1>
        <p class="page-subtitle">Otomatis: stok awal, penerimaan, transfer, dan opname tercatat per batch; pemakaian memotong FEFO lalu FIFO.</p>
    </div>
</div>

@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
@if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

<div class="row g-app">
    <div class="col-xl-8">
        <div class="card table-card"><div class="table-toolbar"><strong>150 batch terbaru</strong></div>
        <div class="card-body p-0"><div class="table-responsive"><table class="table mb-0">
            <thead><tr><th>Batch</th><th>Bahan</th><th>Sisa</th><th>Kedaluwarsa</th><th>Status</th></tr></thead>
            <tbody>
            @forelse($batches as $b)
                <tr>
                    <td><strong>{{ $b->batch_number }}</strong><br><small class="text-muted">{{ $b->received_date?->format('d/m/y') }} &middot; Rp {{ number_format($b->unit_cost,0,',','.') }}</small></td>
                    <td>{{ $b->rawMaterial?->name }}</td>
                    <td>{{ rtrim(rtrim(number_format($b->quantity_remaining,2), '0'), '.') }}</td>
                    <td>@if($b->expiry_date)<span class="badge bg-{{ $b->expiry_date->isPast() ? 'danger' : ($b->expiry_date->diffInDays(now()) <= 7 ? 'warning' : 'success') }}">{{ $b->expiry_date->format('d/m/y') }}</span>@else — @endif</td>
                    <td><span class="badge bg-secondary">{{ $b->status }}</span></td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-muted">Belum ada batch.</td></tr>
            @endforelse
            </tbody>
        </table></div></div></div>
    </div>
    <div class="col-xl-4">
        <div class="card"><div class="card-header"><h2 class="card-title h6 mb-0">Terima bahan</h2></div>
        <div class="card-body"><form method="POST" action="/app/resto/batches">@csrf
            <div class="mb-2"><label class="form-label">Bahan</label><select name="raw_material_id" class="form-select" required><option value="">—</option>@foreach($materials as $m)<option value="{{ $m->id }}">{{ $m->name }}</option>@endforeach</select></div>
            <div class="row g-2 mb-2">
                <div class="col-6"><label class="form-label">Qty</label><input type="number" name="quantity" min="0.01" step="0.01" class="form-control" required></div>
                <div class="col-6"><label class="form-label">Harga/unit</label><input type="number" name="unit_cost" min="0" step="100" class="form-control" required></div>
            </div>
            <div class="row g-2 mb-2">
                <div class="col-6"><label class="form-label">Tgl terima</label><input type="date" name="received_date" value="{{ today()->toDateString() }}" class="form-control"></div>
                <div class="col-6"><label class="form-label">Kedaluwarsa</label><input type="date" name="expiry_date" class="form-control"></div>
            </div>
            <div class="mb-2"><label class="form-label">No. batch (opsional)</label><input name="batch_number" class="form-control" maxlength="50"></div>
            <div class="mb-2"><label class="form-label">Catatan</label><input name="notes" class="form-control" maxlength="255"></div>
            <button class="btn btn-primary w-100" type="submit">Simpan batch</button>
        </form></div></div>
        <div class="card mt-3"><div class="card-header"><h2 class="card-title h6 mb-0">Transfer antar outlet</h2></div>
        <div class="card-body"><form method="POST" action="/app/resto/materials/transfer">@csrf
            <div class="mb-2"><label class="form-label">Bahan (outlet asal)</label><select name="raw_material_id" class="form-select" required><option value="">—</option>@foreach($materials as $m)<option value="{{ $m->id }}">{{ $m->name }}</option>@endforeach</select></div>
            <div class="mb-2"><label class="form-label">Ke outlet</label><select name="to_outlet_id" class="form-select" required><option value="">—</option>@foreach($outlets as $o)<option value="{{ $o->id }}">{{ $o->name }}</option>@endforeach</select></div>
            <div class="mb-2"><label class="form-label">Qty</label><input type="number" name="quantity" min="0.01" step="0.01" class="form-control" required></div>
            <button class="btn btn-outline-primary w-100" type="submit">Transfer</button>
        </form></div></div>
    </div>
</div>
@endsection
