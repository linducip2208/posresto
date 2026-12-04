@extends('app.layout')
@section('title','Resep & Food Cost')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
                <li class="breadcrumb-item active" aria-current="page">Resep</li>
            </ol>
        </nav>
        <h1 class="page-title">Resep & Food Cost</h1>
        <p class="page-subtitle">Komposisi bahan, yield, costing, dan margin per menu.</p>
    </div>
</div>

@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
@if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

<div class="card table-card">
    <div class="table-toolbar"><strong>Daftar resep</strong></div>
    <div class="card-body p-0"><div class="table-responsive"><table class="table mb-0">
        <thead><tr><th>Menu</th><th>Resep</th><th>Yield</th><th>Biaya/porsi</th><th>Margin</th><th>Aksi</th></tr></thead>
        <tbody>
        @forelse($headers as $h)
            @php $v = $h->versions->first(); @endphp
            <tr>
                <td><strong>{{ $h->product?->name ?? '-' }}</strong><br><small class="text-muted">Jual Rp {{ number_format($h->product?->selling_price ?? 0,0,',','.') }}</small></td>
                <td>{{ $h->name }} <span class="badge bg-secondary">{{ $h->status }}</span></td>
                <td>{{ rtrim(rtrim(number_format($h->yield_quantity,2), '0'), '.') }}</td>
                <td>{{ $v ? 'Rp '.number_format($v->cost_per_serving,0,',','.') : '-' }}</td>
                <td>
                    @if($v && $h->product?->selling_price > 0 && $v->cost_per_serving > 0)
                        {{ number_format((1 - $v->cost_per_serving / $h->product->selling_price) * 100, 1) }}%
                    @else - @endif
                </td>
                <td><form method="POST" action="/app/resto/recipes/{{ $v?->id }}/recalc" class="d-inline">@csrf<button class="btn btn-sm btn-outline-primary" type="submit" {{ $v ? '' : 'disabled' }}>Hitung ulang</button></form></td>
            </tr>
        @empty
            <tr><td colspan="6" class="text-center text-muted">Belum ada resep. Tambahkan lewat menu bahan baku + resep per produk.</td></tr>
        @endforelse
        </tbody>
    </table></div></div>
</div>
@endsection
