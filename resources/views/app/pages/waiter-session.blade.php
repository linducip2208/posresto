@extends('app.layout')
@section('title','Sesi Waiter')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
                <li class="breadcrumb-item"><a href="/app/waiter">Waiter</a></li>
                <li class="breadcrumb-item active" aria-current="page">{{ $session->session_number }}</li>
            </ol>
        </nav>
        <h1 class="page-title">{{ $session->table?->name }} &middot; {{ $session->guest_count }} tamu</h1>
        <p class="page-subtitle">Sesi {{ $session->session_number }} dibuka {{ $session->opened_at?->format('H:i') }}</p>
    </div>
    <div class="page-actions">
        <form method="POST" action="/app/resto/sessions/{{ $session->id }}/close" class="d-inline">@csrf<button class="btn btn-outline-secondary" type="submit" onclick="return confirm('Tutup sesi?')">Tutup sesi</button></form>
    </div>
</div>

@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
@if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

<div class="row g-app">
    <div class="col-xl-6">
        <div class="card table-card mb-3">
            <div class="table-toolbar"><strong>Order sesi ini ({{ $session->orders->count() }})</strong></div>
            <div class="card-body p-0">
                @forelse($session->orders as $o)
                <div class="border-bottom p-2">
                    <div class="d-flex justify-content-between"><strong>#{{ $o->order_number }}</strong><span><span class="badge bg-secondary">{{ $o->order_status }}</span> <span class="badge bg-info">{{ $o->payment_status }}</span></span></div>
                    <ul class="mb-1 small">
                        @foreach($o->orderItems as $it)
                        <li>{{ $it->quantity }} &times; {{ $it->product_name_snapshot ?? $it->product?->name }} ({{ $it->production_status }})
                            @if($it->modifiers->count())<span class="text-muted">+ {{ $it->modifiers->pluck('option_name_snapshot')->join(', ') }}</span>@endif
                            @if($it->item_notes)<br><em>{{ $it->item_notes }}</em>@endif
                            @if(!in_array($o->order_status, ['completed','cancelled']))
                            <form method="POST" action="/app/resto/order-items/{{ $it->id }}" class="d-inline-flex gap-1">@csrf @method('PATCH')<input type="number" name="quantity" value="{{ $it->quantity }}" min="1" max="100" class="form-control form-control-sm" style="max-width:60px"><button class="btn btn-sm btn-outline-primary" type="submit">Qty</button></form>
                            <form method="POST" action="/app/resto/order-items/{{ $it->id }}" class="d-inline">@csrf @method('DELETE')<button class="btn btn-sm btn-link text-danger p-0" type="submit" onclick="return confirm('Batalkan item ini?')">batal</button></form>
                            @endif
                        </li>
                        @endforeach
                    </ul>
                    <div class="small text-muted">Total Rp {{ number_format($o->total_amount,0,',','.') }}</div>
                </div>
                @empty
                <p class="text-muted p-3 mb-0">Belum ada order. Tambahkan dari menu.</p>
                @endforelse
            </div>
        </div>
    </div>
    <div class="col-xl-6">
        <div class="card">
            <div class="card-header"><h2 class="card-title h6 mb-0">Tambah order (kasir bayar belakangan)</h2></div>
            <div class="card-body">
                <form method="POST" action="/app/resto/waiter/sessions/{{ $session->id }}/items">@csrf
                    <div class="mb-2"><label class="form-label">Menu</label><select name="product_id" id="waiter-product" class="form-select" required><option value="">— pilih —</option>@foreach($menu as $m)<option value="{{ $m->id }}">{{ $m->name }} — Rp {{ number_format($m->selling_price,0,',','.') }}</option>@endforeach</select></div>
                    <div class="row g-2 mb-2">
                        <div class="col-4"><label class="form-label">Qty</label><input type="number" name="quantity" value="1" min="1" max="100" class="form-control" required></div>
                        <div class="col-8"><label class="form-label">Catatan</label><input name="item_notes" class="form-control" maxlength="500" placeholder="mis. sambal pisah"></div>
                    </div>
                    <div class="mb-2" id="waiter-modifiers">
                        @foreach($menu as $m)
                        <div class="waiter-mods border rounded p-2 mb-2" data-product="{{ $m->id }}" style="display:none">
                            <strong class="small">{{ $m->name }}</strong>
                            @foreach($m->modifierGroups as $mg)
                            <div class="small mt-1"><span class="text-muted">{{ $mg->modifierGroup->name }}{{ $mg->modifierGroup->required ? ' (wajib)' : '' }}</span>
                                @foreach($mg->modifierGroup->options as $o)
                                <div class="form-check"><input class="form-check-input" type="checkbox" name="modifiers[{{ $o->id }}]" value="1" id="wm{{ $m->id }}_{{ $o->id }}"><label class="form-check-label" for="wm{{ $m->id }}_{{ $o->id }}">{{ $o->name }}{{ $o->price_delta > 0 ? ' (+'.number_format($o->price_delta,0,',','.').')' : '' }}</label></div>
                                @endforeach
                            </div>
                            @endforeach
                        </div>
                        @endforeach
                    </div>
                    <button class="btn btn-primary w-100" type="submit">Kirim ke dapur</button>
                </form>
            </div>
        </div>
    </div>
</div>
<script>
(function(){var s=document.getElementById('waiter-product');function t(){var v=s.value;document.querySelectorAll('.waiter-mods').forEach(function(e){e.style.display=e.getAttribute('data-product')===v?'':'none';});}s.addEventListener('change',t);t();})();
</script>
@endsection
