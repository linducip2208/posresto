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

@foreach($areas as $area)
<div class="card table-card mb-3">
    <div class="table-toolbar"><strong>{{ $area->name }}</strong></div>
    <div class="card-body">
        <div class="row g-2">
            @foreach($area->tables as $t)
            @php $sess = $openSessions->firstWhere('dining_table_id', $t->id); @endphp
            <div class="col-6 col-md-4 col-xl-3">
                @if($sess)
                <a href="/app/waiter/sessions/{{ $sess->id }}" class="card h-100 text-decoration-none border-warning">
                    <div class="card-body py-2">
                        <strong>{{ $t->name }}</strong>
                        <span class="badge bg-warning float-end">{{ $sess->guest_count }} tamu</span>
                        <div class="small text-muted">{{ $sess->session_number }} &middot; {{ $sess->orders->count() }} order</div>
                    </div>
                </a>
                @else
                <div class="card h-100">
                    <div class="card-body py-2">
                        <strong>{{ $t->name }}</strong>
                        <span class="badge bg-success float-end">Kosong</span>
                        <form method="POST" action="/app/resto/sessions/open" class="d-flex gap-1 mt-1">@csrf
                            <input type="hidden" name="dining_table_id" value="{{ $t->id }}">
                            <input type="number" name="guest_count" value="1" min="1" max="50" class="form-control form-control-sm" style="max-width:64px">
                            <button class="btn btn-sm btn-primary" type="submit">Duduki</button>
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
@endsection
