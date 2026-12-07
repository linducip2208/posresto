@extends('app.layout')
@section('title','Ubah Payroll')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item"><a href="/app/payrolls">Payroll</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ $payroll->user->name ?? '-' }}</li>
        </ol></nav>
        <h1 class="page-title">Ubah payroll — {{ $payroll->user->name ?? '-' }}</h1>
        <p class="page-subtitle">Periode {{ $payroll->month }}/{{ $payroll->year }} · hadir {{ $payroll->present_days }}/{{ $payroll->workdays }} hari · telat {{ $payroll->late_count }}× · omzet ditangani Rp {{ number_format($payroll->sales_total,0,',','.') }}</p>
    </div>
</div>

@if($errors->any())
<div class="alert-strip is-danger mb-4"><i class="bi bi-exclamation-triangle"></i><div><strong>Gagal menyimpan.</strong><ul class="mb-0 mt-1">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div></div>
@endif

<div class="row g-app"><div class="col-lg-8">
<div class="card"><div class="card-body">
    <form method="POST" action="{{ route('finance.payroll.update', $payroll) }}">
        @csrf @method('PUT')
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Gaji pokok (Rp) *</label>
                <input type="number" name="base_salary" min="0" step="0.01" class="form-control" value="{{ old('base_salary', $payroll->base_salary) }}" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Tunjangan (Rp) *</label>
                <input type="number" name="allowances" min="0" step="0.01" class="form-control" value="{{ old('allowances', $payroll->allowances) }}" required>
            </div>
        </div>
        <div class="row g-3 mt-1">
            <div class="col-md-6">
                <label class="form-label">Komisi (otomatis)</label>
                <input class="form-control" value="{{ tillora_rp($payroll->commission) }}" disabled>
                <div class="form-text">Dari {{ $payroll->user->commission_percent ?? 0 }}% omzet yang ditangani.</div>
            </div>
            <div class="col-md-6">
                <label class="form-label">Potongan telat (otomatis)</label>
                <input class="form-control" value="{{ tillora_rp($payroll->late_deduction) }}" disabled>
                <div class="form-text">{{ $payroll->late_count }}× terlambat × tarif per kejadian.</div>
            </div>
        </div>
        <div class="row g-3 mt-1">
            <div class="col-md-6">
                <label class="form-label">Potongan lain (Rp) *</label>
                <input type="number" name="deductions" min="0" step="0.01" class="form-control" value="{{ old('deductions', $payroll->deductions) }}" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Catatan</label>
                <input name="notes" class="form-control" value="{{ old('notes', $payroll->notes) }}" maxlength="1000">
            </div>
        </div>
        <div class="alert-strip is-success mt-3"><i class="bi bi-calculator"></i><div>Bersih saat ini: <strong>{{ tillora_rp($payroll->net_pay) }}</strong> (dihitung ulang saat disimpan).</div></div>
        <div class="mt-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i>Simpan</button>
            <a href="/app/payrolls?outlet_id={{ $payroll->outlet_id }}&year={{ $payroll->year }}&month={{ $payroll->month }}" class="btn btn-light">Batal</a>
        </div>
    </form>
</div></div>
</div></div>
@endsection
