@extends('app.layout')
@section('title','Waiter')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
                <li class="breadcrumb-item active" aria-current="page">Waiter</li>
            </ol>
        </nav>
        <h1 class="page-title">Waiter</h1>
        <p class="page-subtitle">Pilih meja → kelola sesi & order. {{ $stats['open_sessions'] }} sesi open.</p>
    </div>
</div>

@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
@if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

@if(($openCalls ?? collect())->count())
<div class="alert alert-warning">🔔 {{ $openCalls->count() }} panggilan aktif — lihat <a href="/app/floor-plan">floor plan</a> untuk menindaklanjuti.</div>
@endif

@foreach($areas as $area)<div class="card table-card mb-3">
    <div class="table-toolbar"><strong>{{ $area->name }}</strong></div>
    <div class="card-body">
        <div class="row g-2">
            @foreach($area->tables as $t)
            @php $sess = $openSessions->firstWhere('dining_table_id', $t->id); @endphp
            @php $isLocked = ($locked[$t->outlet_id] ?? false); @endphp
            <div class="col-6 col-md-4 col-xl-3">
                @if($sess)
                <a href="/app/resto/waiter/sessions/{{ $sess->id }}" class="card h-100 text-decoration-none border-warning">
                    <div class="card-body py-2">
                        <strong>{{ $t->name }}</strong>
                        <span class="badge bg-warning float-end">{{ $sess->guest_count }} tamu</span>
                        <div class="small text-muted">{{ $sess->session_number }} &middot; {{ $sess->orders->count() }} order @if($isLocked)&middot; 🔒@endif</div>
                    </div>
                </a>
                @else
                <div class="card h-100">
                    <div class="card-body py-2">
                        <strong>{{ $t->name }}</strong>
                        <span class="badge bg-success float-end">Kosong</span>
                        <form method="POST" action="/app/resto/sessions/open" class="d-flex flex-column gap-1 mt-1">@csrf
                            <input type="hidden" name="dining_table_id" value="{{ $t->id }}">
                            <input type="hidden" name="via" value="waiter">
                            <div class="d-flex gap-1">
                                <input type="number" name="guest_count" value="1" min="1" max="50" class="form-control form-control-sm" style="max-width:64px">
                                <button class="btn btn-sm btn-primary" type="submit">Duduki</button>
                            </div>
                            @if($isLocked)<input type="password" name="waiter_pin" class="form-control form-control-sm" placeholder="PIN waiter" inputmode="numeric" maxlength="8" required>@endif
                        </form>
                    </div>
                </div>
                @endif
            </div>
            @endforeach
        </div>
    </div>
</div>
@endforeach

@if($canManagePin ?? false)
<div class="card mt-3"><div class="card-header"><h2 class="card-title h6 mb-0">PIN waiter per outlet</h2></div>
<div class="card-body"><form method="POST" action="/app/resto/waiter/pin/set" class="d-flex gap-2">@csrf
    <select name="outlet_id" class="form-select" required>@foreach($outlets as $o)<option value="{{ $o->id }}">{{ $o->name }}</option>@endforeach</select>
    <input type="password" name="pin" class="form-control" placeholder="4–8 digit (kosongkan = nonaktif)" minlength="4" maxlength="8">
    <button class="btn btn-outline-primary" type="submit">Simpan</button>
</form><small class="text-muted">Bila aktif, perangkat waiter wajib PIN untuk buka sesi & tambah order.</small></div></div>
@endif
@endsection
