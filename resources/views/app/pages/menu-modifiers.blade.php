@extends('app.layout')
@section('title','Modifier & Kombo Menu')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
                <li class="breadcrumb-item active" aria-current="page">Modifier Menu</li>
            </ol>
        </nav>
        <h1 class="page-title">Modifier & Kombo Menu</h1>
        <p class="page-subtitle">Level gula/es/pedas, topping, add-on, dan paket kombo.</p>
    </div>
</div>

@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
@if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

<div class="row g-app">
    <div class="col-xl-7">
        @forelse($groups as $g)
        <div class="card table-card mb-3">
            <div class="table-toolbar"><strong>{{ $g->name }}</strong><span class="text-muted ms-2">{{ $g->selection_type }} &middot; maks {{ $g->max_select }}{{ $g->required ? ' &middot; wajib' : '' }}</span></div>
            <div class="card-body p-0"><div class="table-responsive"><table class="table mb-0">
                <thead><tr><th>Opsi</th><th class="text-end">Selisih harga</th></tr></thead>
                <tbody>
                @foreach($g->options as $o)
                    <tr><td>{{ $o->name }}</td><td class="text-end">{{ $o->price_delta > 0 ? '+'.number_format($o->price_delta,0,',','.') : 'Rp 0' }}</td></tr>
                @endforeach
                </tbody>
            </table></div></div>
            <div class="card-body border-top">
                <form method="POST" action="/app/resto/modifiers/options" class="d-flex gap-2">@csrf
                    <input type="hidden" name="modifier_group_id" value="{{ $g->id }}">
                    <input name="name" class="form-control" placeholder="Opsi baru..." required>
                    <input type="number" name="price_delta" value="0" min="0" step="500" class="form-control" style="max-width:140px" title="Selisih harga">
                    <button class="btn btn-outline-primary" type="submit">Tambah</button>
                </form>
                <form method="POST" action="/app/resto/modifiers/attach" class="d-flex gap-2 mt-2">@csrf
                    <input type="hidden" name="modifier_group_id" value="{{ $g->id }}">
                    <select name="product_id" class="form-select" required><option value="">Pasang ke menu...</option>@foreach($products as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select>
                    <button class="btn btn-outline-success" type="submit">Pasang</button>
                </form>
            </div>
        </div>
        @empty
        <div class="alert alert-info">Belum ada grup modifier. Buat grup pertama di kanan.</div>
        @endforelse
    </div>
    <div class="col-xl-5">
        <div class="card mb-3">
            <div class="card-header"><h2 class="card-title h6 mb-0">Grup modifier baru</h2></div>
            <div class="card-body">
                <form method="POST" action="/app/resto/modifiers/groups">@csrf
                    <div class="mb-2"><label class="form-label">Nama grup</label><input name="name" class="form-control" placeholder="mis. Level Gula" required></div>
                    <div class="row g-2 mb-2">
                        <div class="col-6"><label class="form-label">Tipe</label><select name="selection_type" class="form-select"><option value="single">Pilih satu</option><option value="multiple">Pilih banyak</option></select></div>
                        <div class="col-6"><label class="form-label">Maks pilih</label><input type="number" name="max_select" value="1" min="1" class="form-control"></div>
                    </div>
                    <div class="form-check mb-2"><input type="checkbox" name="required" value="1" class="form-check-input" id="req"><label class="form-check-label" for="req">Wajib dipilih</label></div>
                    <button class="btn btn-primary w-100" type="submit">Buat grup</button>
                </form>
            </div>
        </div>
        <div class="card table-card">
            <div class="table-toolbar"><strong>Paket kombo</strong></div>
            <div class="card-body">
                @forelse($combos as $c)
                <div class="border rounded p-2 mb-2"><strong>{{ $c->name }}</strong> — Rp {{ number_format($c->combo_price,0,',','.') }}
                    <ul class="mb-1 small text-muted">@foreach($c->items as $it)<li>{{ $it->quantity }} &times; {{ $it->product?->name }}
                        <form method="POST" action="/app/resto/combos/items/{{ $it->id }}" class="d-inline">@csrf @method('DELETE')<button class="btn btn-sm btn-link text-danger p-0" type="submit" onclick="return confirm('Hapus isi kombo ini?')">&times;</button></form>
                    </li>@endforeach</ul>
                    <form method="POST" action="/app/resto/combos/items" class="d-flex gap-1">@csrf
                        <input type="hidden" name="menu_combo_id" value="{{ $c->id }}">
                        <select name="product_id" class="form-select form-select-sm" required><option value="">+ isi...</option>@foreach($products as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select>
                        <input type="number" name="quantity" value="1" min="1" max="100" class="form-control form-control-sm" style="max-width:60px">
                        <button class="btn btn-sm btn-outline-primary" type="submit">+</button>
                    </form>
                </div>
                @empty
                <p class="text-muted">Belum ada kombo. Buat lewat API atau tambah manual.</p>
                @endforelse
                <form method="POST" action="/app/resto/combos">@csrf
                    <div class="mb-2"><label class="form-label">Nama kombo</label><input name="name" class="form-control" placeholder="mis. Paket Ayam + Es Teh" required></div>
                    <div class="mb-2"><label class="form-label">Harga paket</label><input type="number" name="combo_price" min="0" step="500" class="form-control" required></div>
                    <button class="btn btn-outline-primary w-100" type="submit">Buat kombo</button>
                </form>
            </div>
        </div>
        <div class="card table-card"><div class="table-toolbar"><strong>Impor menu (CSV)</strong></div>
        <div class="card-body">
            <p class="small text-muted">Kolom: nama, kategori, harga_jual, harga_modal, stok, satuan, tipe_menu(food/beverage/dessert/snack/combo), waktu_masak_menit, habis(0/1). <a href="/app/resto/menu/template">Unduh template</a></p>
            <form method="POST" action="/app/resto/menu/import" enctype="multipart/form-data" class="d-flex gap-2">@csrf
                <input type="file" name="file" accept=".csv,.txt" class="form-control" required>
                <button class="btn btn-outline-primary" type="submit">Impor</button>
            </form>
        </div></div>
    </div>
</div>

<div class="row g-app mt-3">
    <div class="col-xl-4">
        <div class="card table-card"><div class="table-toolbar"><strong>Stok menu (habis/tersedia)</strong></div>
        <div class="card-body p-0" style="max-height:380px;overflow:auto"><table class="table mb-0">
            <thead><tr><th>Menu</th><th>Status</th><th></th></tr></thead><tbody>
            @foreach($products as $p)
            <tr><td>{{ $p->name }}</td>
                <td>@if($p->is_sold_out)<span class="badge bg-danger">HABIS</span>@else<span class="badge bg-success">Ada</span>@endif</td>
                <td><form method="POST" action="/app/resto/products/{{ $p->id }}/sold-out">@csrf<button class="btn btn-sm btn-outline-secondary" type="submit">Balik</button></form></td></tr>
            @endforeach
            </tbody></table></div></div>
    </div>
    <div class="col-xl-4">
        <div class="card table-card"><div class="table-toolbar"><strong>Harga per channel</strong></div>
        <div class="card-body">
            <form method="POST" action="/app/resto/channel-prices" class="d-flex flex-column gap-2 mb-3">@csrf
                <select name="product_id" class="form-select" required><option value="">Menu...</option>@foreach($products as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select>
                <div class="d-flex gap-2">
                <select name="channel" class="form-select" required>@foreach($channels as $k=>$v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select>
                <input type="number" name="price" min="0" step="500" class="form-control" placeholder="Harga" required>
                <button class="btn btn-outline-primary" type="submit">Simpan</button>
                </div>
            </form>
            <ul class="list-group list-group-flush" style="max-height:260px;overflow:auto">
            @forelse($channelPrices as $cp)
                <li class="list-group-item d-flex justify-content-between align-items-center px-0">{{ $cp->product?->name }} &middot; {{ $channels[$cp->channel] ?? $cp->channel }} — <strong>Rp {{ number_format($cp->price,0,',','.') }}</strong>
                <form method="POST" action="/app/resto/channel-prices/{{ $cp->id }}">@csrf @method('DELETE')<button class="btn btn-sm btn-link text-danger" type="submit" onclick="return confirm('Hapus harga channel ini?')">&times;</button></form></li>
            @empty<li class="list-group-item px-0 text-muted">Belum ada harga khusus.</li>@endforelse
            </ul>
        </div></div>
    </div>
    <div class="col-xl-4">
        <div class="card table-card"><div class="table-toolbar"><strong>Jadwal tampil menu</strong></div>
        <div class="card-body">
            <form method="POST" action="/app/resto/availability" class="d-flex flex-column gap-2 mb-3">@csrf
                <select name="product_id" class="form-select" required><option value="">Menu...</option>@foreach($products as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select>
                <div class="d-flex gap-2">
                <select name="day_of_week" class="form-select"><option value="">Tiap hari</option><option value="mon">Senin</option><option value="tue">Selasa</option><option value="wed">Rabu</option><option value="thu">Kamis</option><option value="fri">Jumat</option><option value="sat">Sabtu</option><option value="sun">Minggu</option></select>
                <input type="time" name="start_time" class="form-control"><input type="time" name="end_time" class="form-control">
                </div>
                <button class="btn btn-outline-primary" type="submit">Tambah jadwal</button>
            </form>
            <ul class="list-group list-group-flush" style="max-height:260px;overflow:auto">
            @forelse($availability as $a)
                <li class="list-group-item d-flex justify-content-between align-items-center px-0"><span>{{ $a->product?->name }} &middot; {{ $a->day_of_week ?? 'tiap hari' }} {{ $a->start_time ? substr($a->start_time,0,5).'-'.substr($a->end_time,0,5) : '' }}</span>
                <form method="POST" action="/app/resto/availability/{{ $a->id }}">@csrf @method('DELETE')<button class="btn btn-sm btn-link text-danger" type="submit" onclick="return confirm('Hapus jadwal ini?')">&times;</button></form></li>
            @empty<li class="list-group-item px-0 text-muted">Belum ada jadwal khusus.</li>@endforelse
            </ul>
        </div></div>
    </div>
</div>
@endsection
