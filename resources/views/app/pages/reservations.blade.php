@extends('app.layout')
@section('title','Reservasi & Antrean')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
                <li class="breadcrumb-item active" aria-current="page">Reservasi</li>
            </ol>
        </nav>
        <h1 class="page-title">Reservasi & Antrean</h1>
        <p class="page-subtitle">Kelola booking meja, deposit, dan waiting list.</p>
    </div>
</div>

@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
@if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

<div class="row g-app">
    <div class="col-xl-8">
        <div class="card table-card mb-4">
            <div class="table-toolbar"><strong>Reservasi {{ $date }}</strong>
                <form method="GET" action="/app/reservations" class="d-inline ms-2"><input type="date" name="date" value="{{ $date }}" class="form-control form-control-sm d-inline w-auto" onchange="this.form.submit()"></form>
            </div>
            <div class="card-body p-0"><div class="table-responsive"><table class="table mb-0">
                <thead><tr><th>No</th><th>Tamu</th><th>Jam</th><th>Meja</th><th>Status</th><th>Aksi</th></tr></thead>
                <tbody>
                @forelse($reservations as $rsv)
                    <tr>
                        <td><strong>{{ $rsv->reservation_number }}</strong><br><small class="text-muted">{{ $rsv->guest_count }} tamu</small></td>
                        <td>{{ $rsv->customer_name }}<br><small class="text-muted">{{ $rsv->customer_phone }}</small></td>
                        <td>{{ substr($rsv->time_slot,0,5) }}</td>
                        <td>{{ $rsv->table?->name ?? '-' }}</td>
                        <td><span class="badge bg-secondary">{{ ucfirst($rsv->status) }}</span></td>
                        <td class="text-nowrap">
                            @if(in_array($rsv->status,['booked','confirmed']))<form method="POST" action="/app/resto/reservations/{{ $rsv->id }}/status" class="d-inline">@csrf<input type="hidden" name="status" value="seated"><button class="btn btn-sm btn-success" type="submit">Duduki</button></form>@endif
                            @if(!in_array($rsv->status,['seated','completed','cancelled','no_show']))<form method="POST" action="/app/resto/reservations/{{ $rsv->id }}/status" class="d-inline">@csrf<input type="hidden" name="status" value="cancelled"><button class="btn btn-sm btn-outline-danger" type="submit" onclick="return confirm('Batalkan reservasi ini?')">Batal</button></form>@endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted">Belum ada reservasi tanggal ini.</td></tr>
                @endforelse
                </tbody>
            </table></div></div>
        </div>

        <div class="card table-card">
            <div class="table-toolbar"><strong>Waiting list</strong></div>
            <div class="card-body p-0"><div class="table-responsive"><table class="table mb-0">
                <thead><tr><th>Tamu</th><th>Antre sejak</th><th>Status</th><th>Aksi</th></tr></thead>
                <tbody>
                @forelse($waiting as $w)
                    <tr>
                        <td>{{ $w->customer_name }} ({{ $w->guest_count }})<br><small class="text-muted">{{ $w->customer_phone }}</small></td>
                        <td>{{ $w->queued_at?->format('H:i') }}</td>
                        <td><span class="badge bg-warning">{{ ucfirst($w->status) }}</span></td>
                        <td class="text-nowrap">
                            @if($w->status === 'waiting')<form method="POST" action="/app/resto/waiting/{{ $w->id }}/call" class="d-inline">@csrf<button class="btn btn-sm btn-primary" type="submit">Panggil</button></form>@endif
                            @if($w->status === 'called')<form method="POST" action="/app/resto/waiting/{{ $w->id }}/seat" class="d-inline-flex gap-1">@csrf
                                <select name="dining_table_id" class="form-select form-select-sm" required>@foreach($tables as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach</select>
                                <button class="btn btn-sm btn-success" type="submit">Duduki</button></form>@endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-muted">Waiting list kosong.</td></tr>
                @endforelse
                </tbody>
            </table></div></div>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="card mb-4">
            <div class="card-header"><h2 class="card-title h6 mb-0">Reservasi baru</h2></div>
            <div class="card-body">
                <form method="POST" action="/app/resto/reservations">@csrf
                    <div class="mb-2"><label class="form-label">Nama tamu</label><input name="customer_name" class="form-control" required></div>
                    <div class="mb-2"><label class="form-label">No. HP</label><input name="customer_phone" class="form-control" required></div>
                    <div class="row g-2 mb-2">
                        <div class="col-7"><label class="form-label">Tanggal</label><input type="date" name="reservation_date" value="{{ $date }}" class="form-control" required></div>
                        <div class="col-5"><label class="form-label">Jam</label><input type="time" name="time_slot" class="form-control" required></div>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6"><label class="form-label">Tamu</label><input type="number" name="guest_count" value="2" min="1" class="form-control"></div>
                        <div class="col-6"><label class="form-label">Meja (opsional)</label><select name="dining_table_id" class="form-select"><option value="">-</option>@foreach($tables as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach</select></div>
                    </div>
                    <div class="mb-2"><label class="form-label">Catatan</label><textarea name="notes" class="form-control" rows="2"></textarea></div>
                    <button class="btn btn-primary w-100" type="submit">Simpan reservasi</button>
                </form>
            </div>
        </div>
        <div class="card">
            <div class="card-header"><h2 class="card-title h6 mb-0">Tambah antrean</h2></div>
            <div class="card-body">
                <form method="POST" action="/app/resto/waiting">@csrf
                    <div class="mb-2"><label class="form-label">Nama tamu</label><input name="customer_name" class="form-control" required></div>
                    <div class="mb-2"><label class="form-label">No. HP</label><input name="customer_phone" class="form-control"></div>
                    <div class="mb-2"><label class="form-label">Jumlah tamu</label><input type="number" name="guest_count" value="2" min="1" class="form-control"></div>
                    <button class="btn btn-outline-primary w-100" type="submit">Masuk antrean</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
