@extends('app.layout')
@section('title','Persetujuan Opname')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item"><a href="/app/inventory-history">Inventory</a></li>
            <li class="breadcrumb-item active" aria-current="page">Persetujuan Opname</li>
        </ol></nav>
        <h1 class="page-title">Persetujuan Stock Opname</h1>
        <p class="page-subtitle">Stok hanya berubah setelah disetujui manager.</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-primary" href="/app/stock-take-mobile"><i class="bi bi-plus-lg"></i> Opname baru</a>
    </div>
</div>

@if(session('success'))
<div class="alert alert-success">{{ session('success') }}</div>
@endif
@if($errors->any())
<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif

<div class="card table-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Nomor</th><th>Tanggal</th><th>Outlet</th><th>Oleh</th><th>Item</th><th>Selisih</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @forelse($rows as $o)
                <tr>
                    <td class="font-mono small">{{ $o->opname_number }}</td>
                    <td class="small">{{ $o->created_at?->format('d M Y H:i') }}</td>
                    <td class="small">{{ $o->outlet->name ?? '-' }}</td>
                    <td class="small">{{ $o->user->name ?? '-' }}</td>
                    <td class="small">{{ $o->stockOpnameItems->count() }} baris</td>
                    <td class="small">
                        @php $diff = $o->stockOpnameItems->sum('difference'); @endphp
                        <span class="{{ $diff == 0 ? 'text-success' : 'text-warning' }} fw-bold">{{ $diff > 0 ? '+' : '' }}{{ number_format($diff) }}</span>
                    </td>
                    <td><span class="status-badge {{ $o->status === 'completed' ? 'status-success' : 'status-warning' }}">{{ ucfirst($o->status) }}</span></td>
                    <td class="text-end">
                        @if($o->status === 'pending')
                        <form method="POST" action="{{ route('tillora.stockopnames.approve', $o) }}" class="d-inline" onsubmit="return confirm('Terapkan selisih opname {{ $o->opname_number }} ke stok?')">
                            @csrf
                            <button class="btn btn-success btn-sm" type="submit"><i class="bi bi-check2-circle"></i> Setujui</button>
                        </form>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="8" class="text-center text-muted py-4">Belum ada opname. <a href="/app/stock-take-mobile">Buat opname baru</a>.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="card table-card mt-4">
    <div class="card-header"><div><h2 class="card-title">Write-off menunggu approval</h2><p class="card-subtitle">Stok berkurang hanya setelah disetujui</p></div></div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Nomor</th><th>Barang</th><th>Outlet</th><th>Oleh</th><th>Qty</th><th class="table-num">Rugi</th><th>Alasan</th><th></th></tr></thead>
            <tbody>
                @forelse($pendingWriteoffs as $w)
                <tr>
                    <td class="font-mono small">{{ $w->writeoff_number }}</td>
                    <td class="fw-semibold small">{{ $w->product->name ?? '-' }}@if($w->product_variant_id)<span class="text-muted"> (varian)</span>@endif</td>
                    <td class="small">{{ $w->outlet->name ?? '-' }}</td>
                    <td class="small">{{ $w->user->name ?? '-' }}</td>
                    <td class="small">{{ number_format($w->quantity) }}</td>
                    <td class="table-num fw-bold">{{ tillora_rp($w->total_loss) }}</td>
                    <td class="small">{{ $w->reason ?? '-' }}</td>
                    <td class="text-end">
                        <form method="POST" action="{{ route('supply.writeoffs.approve', $w) }}" class="d-inline" onsubmit="return confirm('Setujui write-off {{ $w->writeoff_number }}? Stok akan dikurangi.')">
                            @csrf
                            <button class="btn btn-success btn-sm" type="submit"><i class="bi bi-check2-circle"></i> Setujui</button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="8" class="text-center text-muted py-4">Tidak ada write-off pending.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
