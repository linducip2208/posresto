@extends('app.layout')
@section('title', ($recurring->exists ? 'Ubah' : 'Tambah') . ' Biaya Rutin')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item"><a href="/app/recurring-expenses">Biaya Rutin</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ $recurring->exists ? 'Ubah' : 'Baru' }}</li>
        </ol></nav>
        <h1 class="page-title">{{ $recurring->exists ? 'Ubah biaya rutin' : 'Tambah biaya rutin' }}</h1>
        <p class="page-subtitle">Diposting otomatis sebagai pengeluaran tiap tanggal 1 (gaji, sewa, listrik/air).</p>
    </div>
</div>

@if($errors->any())
<div class="alert-strip is-danger mb-4"><i class="bi bi-exclamation-triangle"></i><div><strong>Gagal menyimpan.</strong><ul class="mb-0 mt-1">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div></div>
@endif

<div class="row g-app"><div class="col-lg-8">
<div class="card"><div class="card-body">
    <form method="POST" action="{{ $recurring->exists ? route('finance.recurring.update', $recurring) : route('finance.recurring.store') }}">
        @csrf @if($recurring->exists) @method('PUT') @endif
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Outlet *</label>
                <select name="outlet_id" class="form-select" required>
                    @foreach($outlets as $o)
                    <option value="{{ $o->id }}" {{ (string) old('outlet_id', $recurring->outlet_id ?? '') === (string) $o->id ? 'selected' : '' }}>{{ $o->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Kategori *</label>
                <select name="category" class="form-select" required>
                    @foreach(\App\Http\Controllers\FinanceController::EXPENSE_CATEGORIES as $c)
                    <option value="{{ $c }}" {{ old('category', $recurring->category) === $c ? 'selected' : '' }}>{{ ucfirst($c) }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="row g-3 mt-1">
            <div class="col-md-6">
                <label class="form-label">Nama biaya *</label>
                <input name="name" class="form-control" value="{{ old('name', $recurring->name) }}" maxlength="150" placeholder="mis. Gaji karyawan, Sewa ruko, Listrik" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Nominal / bulan (Rp) *</label>
                <input type="number" name="amount" min="1" step="0.01" class="form-control" value="{{ old('amount', $recurring->amount) }}" required>
            </div>
        </div>
        <div class="mt-3">
            <label class="form-label">Catatan</label>
            <input name="notes" class="form-control" value="{{ old('notes', $recurring->notes) }}" maxlength="1000">
        </div>
        <div class="mt-3 form-check">
            <input type="hidden" name="active" value="0">
            <input type="checkbox" name="active" value="1" class="form-check-input" id="recActive" {{ old('active', $recurring->active ?? true) ? 'checked' : '' }}>
            <label class="form-check-label" for="recActive">Aktif (ikut diposting tiap tanggal 1)</label>
        </div>
        <div class="mt-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i>Simpan</button>
            <a href="/app/recurring-expenses" class="btn btn-light">Batal</a>
        </div>
    </form>
</div></div>
</div></div>
@endsection
