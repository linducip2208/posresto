@extends('app.layout')
@section('title','PIN Waiter')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
                <li class="breadcrumb-item"><a href="/app/waiter">Waiter</a></li>
                <li class="breadcrumb-item active" aria-current="page">PIN</li>
            </ol>
        </nav>
        <h1 class="page-title">Perangkat terkunci</h1>
        <p class="page-subtitle">Sesi {{ $session->session_number }} di {{ $session->table?->name }} — masukkan PIN waiter outlet ini.</p>
    </div>
</div>

@if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

<div class="row justify-content-center"><div class="col-md-5">
<div class="card"><div class="card-body">
    <form method="POST" action="/app/resto/waiter/pin">@csrf
        <input type="hidden" name="session_id" value="{{ $session->id }}">
        <div class="mb-3"><label class="form-label">PIN waiter (4–8 digit)</label><input type="password" name="pin" class="form-control form-control-lg text-center" inputmode="numeric" maxlength="8" required autofocus></div>
        <button class="btn btn-primary w-100 btn-lg" type="submit">Buka</button>
    </form>
</div></div>
</div></div>
@endsection
