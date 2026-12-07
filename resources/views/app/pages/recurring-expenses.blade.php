@extends('app.layout')
@section('title','Biaya Rutin Bulanan')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item"><a href="/app/expenses">Expenses</a></li>
            <li class="breadcrumb-item active" aria-current="page">Biaya Rutin</li>
        </ol></nav>
        <h1 class="page-title">Biaya Rutin Bulanan</h1>
        <p class="page-subtitle">Gaji, sewa, listrik/air — diposting otomatis tiap tanggal 1 via scheduler, masuk laba rugi.</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-primary" href="{{ route('finance.recurring.create') }}"><i class="bi bi-plus-lg"></i> Tambah biaya rutin</a>
    </div>
</div>

@if(session('success'))
<div class="alert-strip is-success mb-4"><i class="bi bi-check-circle"></i><div>{{ session('success') }}</div></div>
@endif

<div class="row g-app mb-4">
    <div class="col-6 col-xl-4">
        <div class="card kpi-card grad-indigo">
            <div class="kpi-top"><div class="min-w-0"><div class="kpi-label">Total rutin aktif / bulan</div><div class="kpi-value">{{ tillora_rp($total) }}</div></div><span class="icon-box tone-primary"><i class="bi bi-arrow-repeat"></i></span></div>
            <div class="kpi-foot"><span>{{ number_format($rows->where('active', true)->count(),0,',','.') }} item aktif</span></div>
        </div>
    </div>
</div>

<div class="card table-card">
    <div class="card-header"><div><h2 class="card-title">Daftar biaya rutin</h2><p class="card-subtitle">Per outlet · diposting tanggal 1 setiap bulan</p></div></div>
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead><tr><th>Nama</th><th>Kategori</th><th>Outlet</th><th class="table-num">Nominal / bulan</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @forelse($rows as $r)
                <tr>
                    <td class="fw-semibold">{{ $r->name }}@if($r->notes)<div class="small text-muted fw-normal">{{ $r->notes }}</div>@endif</td>
                    <td><span class="badge bg-light text-dark">{{ $r->category ?: 'Lainnya' }}</span></td>
                    <td class="small text-muted">{{ $r->outlet ? $r->outlet->name : '-' }}</td>
                    <td class="table-num fw-semibold">{{ tillora_rp($r->amount) }}</td>
                    <td>@if($r->active)<span class="badge bg-success">Aktif</span>@else<span class="badge bg-secondary">Nonaktif</span>@endif</td>
                    <td class="text-end text-nowrap">
                        <a class="btn btn-ghost btn-sm" href="{{ route('finance.recurring.edit', $r) }}" title="Ubah"><i class="bi bi-pencil"></i></a>
                        <form method="POST" action="{{ route('finance.recurring.destroy', $r) }}" class="d-inline" onsubmit="return confirm('Hapus biaya rutin ini? Expense yang sudah terposting tidak ikut terhapus.')">
                            @csrf @method('DELETE')<button class="btn btn-ghost btn-sm text-danger" type="submit" title="Hapus"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="6" class="text-center text-muted py-4">Belum ada biaya rutin. <a href="{{ route('finance.recurring.create') }}">Tambahkan gaji, sewa, listrik/air</a>.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
