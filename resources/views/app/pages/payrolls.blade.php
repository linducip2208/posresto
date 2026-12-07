@extends('app.layout')
@section('title','Payroll Karyawan')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item"><a href="/app/expenses">Expenses</a></li>
            <li class="breadcrumb-item active" aria-current="page">Payroll</li>
        </ol></nav>
        <h1 class="page-title">Payroll Karyawan</h1>
        <p class="page-subtitle">Gaji pokok + tunjangan + komisi − potongan telat − potongan lain. Finalize memposting Expense gaji.</p>
    </div>
</div>

@if(session('success'))
<div class="alert-strip is-success mb-4"><i class="bi bi-check-circle"></i><div>{{ session('success') }}</div></div>
@endif

<div class="card mb-4"><div class="card-body">
    <div class="row g-2 align-items-end">
        <div class="col-md-8">
            <form method="GET" action="/app/payrolls" class="row g-2">
                <div class="col-md-5">
                    <label class="form-label">Outlet</label>
                    <select name="outlet_id" class="form-select" onchange="this.form.submit()">
                        @foreach($outlets as $o)
                        <option value="{{ $o->id }}" {{ (int) $outletId === (int) $o->id ? 'selected' : '' }}>{{ $o->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Bulan</label>
                    <select name="month" class="form-select" onchange="this.form.submit()">
                        @for($m = 1; $m <= 12; $m++)
                        <option value="{{ $m }}" {{ (int) $month === $m ? 'selected' : '' }}>{{ \Carbon\Carbon::create(null, $m, 1)->translatedFormat('F') }}</option>
                        @endfor
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Tahun</label>
                    <select name="year" class="form-select" onchange="this.form.submit()">
                        @for($y = now()->format('Y') - 1; $y <= now()->format('Y') + 1; $y++)
                        <option value="{{ $y }}" {{ (int) $year === (int) $y ? 'selected' : '' }}>{{ $y }}</option>
                        @endfor
                    </select>
                </div>
            </form>
        </div>
        <div class="col-md-4 text-md-end">
            <form method="POST" action="{{ route('finance.payroll.generate') }}" class="d-inline">
                @csrf
                <input type="hidden" name="outlet_id" value="{{ $outletId }}">
                <input type="hidden" name="year" value="{{ $year }}">
                <input type="hidden" name="month" value="{{ $month }}">
                <button class="btn btn-primary" type="submit"><i class="bi bi-magic"></i> Generate payroll</button>
            </form>
        </div>
    </div>
</div></div>

<div class="row g-app mb-4">
    <div class="col-6 col-xl-4">
        <div class="card kpi-card grad-indigo">
            <div class="kpi-top"><div class="min-w-0"><div class="kpi-label">Total bersih {{ $month }}/{{ $year }}</div><div class="kpi-value">{{ tillora_rp($total) }}</div></div><span class="icon-box tone-primary"><i class="bi bi-cash-stack"></i></span></div>
            <div class="kpi-foot"><span>{{ $rows->count() }} karyawan</span></div>
        </div>
    </div>
</div>

<div class="card table-card">
    <div class="card-header"><div><h2 class="card-title">Daftar payroll</h2><p class="card-subtitle">Draft bisa diubah · finalize mengunci + posting Expense gaji</p></div></div>
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead><tr><th>Karyawan</th><th>Hadir/Telat</th><th>Omzet ditangani</th><th class="table-num">Pokok</th><th class="table-num">Tunjangan</th><th class="table-num">Komisi</th><th class="table-num">Pot. telat</th><th class="table-num">Pot. lain</th><th class="table-num">Bersih</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @forelse($rows as $p)
                <tr>
                    <td class="fw-semibold">{{ $p->user ? $p->user->name : '-' }}<div class="small text-muted fw-normal">{{ $p->user->role ?? '' }}</div></td>
                    <td class="small">{{ $p->present_days }}/{{ $p->workdays }} hari
                        @if ($p->late_count)<span class="badge bg-warning text-dark">{{ $p->late_count }}× telat</span>@endif
                    </td>
                    <td class="small">{{ tillora_rp($p->sales_total) }}</td>
                    <td class="table-num">{{ tillora_rp($p->base_salary) }}</td>
                    <td class="table-num">{{ tillora_rp($p->allowances) }}</td>
                    <td class="table-num">{{ tillora_rp($p->commission) }}</td>
                    <td class="table-num text-danger">{{ tillora_rp($p->late_deduction) }}</td>
                    <td class="table-num text-danger">{{ tillora_rp($p->deductions) }}</td>
                    <td class="table-num fw-bold">{{ tillora_rp($p->net_pay) }}</td>
                    <td>@if($p->status === 'draft')<span class="badge bg-secondary">Draft</span>@elseif($p->status === 'finalized')<span class="badge bg-primary">Final</span>@else<span class="badge bg-success">Lunas</span>@endif</td>
                    <td class="text-end text-nowrap">
                        @if($p->status === 'draft')
                        <a class="btn btn-ghost btn-sm" href="{{ route('finance.payroll.edit', $p) }}" title="Ubah"><i class="bi bi-pencil"></i></a>
                        <form method="POST" action="{{ route('finance.payroll.finalize', $p) }}" class="d-inline" onsubmit="return confirm('Finalize + posting Expense gaji?')">
                            @csrf<button class="btn btn-ghost btn-sm text-primary" type="submit" title="Finalize"><i class="bi bi-check2-circle"></i></button>
                        </form>
                        @elseif($p->status === 'finalized')
                        <form method="POST" action="{{ route('finance.payroll.paid', $p) }}" class="d-inline">
                            @csrf<button class="btn btn-ghost btn-sm text-success" type="submit" title="Tandai lunas"><i class="bi bi-cash"></i></button>
                        </form>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="12" class="text-center text-muted py-4">Belum ada payroll periode ini. Klik <strong>Generate payroll</strong>.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
