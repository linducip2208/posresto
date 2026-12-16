@extends('app.layout')
@section('title', 'Purchase Order Baru')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
                <li class="breadcrumb-item"><a href="/app/purchase-orders">Pembelian</a></li>
                <li class="breadcrumb-item active" aria-current="page">Purchase order baru</li>
            </ol>
        </nav>
        <h1 class="page-title">Purchase order baru</h1>
        <p class="page-subtitle">Pesan produk jual atau bahan baku. Bahan baku akan masuk sebagai batch FIFO saat PO diterima.</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-light" href="/app/purchase-orders"><i class="bi bi-arrow-left"></i>Kembali</a>
    </div>
</div>

<div class="row g-app">
    <div class="col-xl-8">
        <div class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Informasi pesanan</h2>
                    <p class="card-subtitle">PO dimulai sebagai draft dan stok baru bertambah setelah diterima.</p>
                </div>
            </div>
            <div class="card-body">
                @if(session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif
                @if($errors->any())
                    <div class="alert alert-danger" role="alert">
                        <div>
                            <strong>PO belum tersimpan.</strong>
                            <ul class="mb-0 mt-1">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                        </div>
                    </div>
                @endif
                <form method="POST" action="{{ route('tillora.store.po') }}" id="poForm">
                    @csrf
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label" for="supplier_id">Supplier</label>
                            <select id="supplier_id" name="supplier_id" class="form-select @error('supplier_id') is-invalid @enderror" required>
                                <option value="">Pilih supplier</option>
                                @foreach($suppliers as $s)
                                    <option value="{{ $s->id }}" @selected(old('supplier_id') == $s->id)>{{ $s->name }}</option>
                                @endforeach
                            </select>
                            @error('supplier_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="outlet_id">Outlet penerima</label>
                            <select id="outlet_id" name="outlet_id" class="form-select @error('outlet_id') is-invalid @enderror" required>
                                @foreach($outlets as $outlet)
                                    <option value="{{ $outlet->id }}" @selected((int) old('outlet_id', $selectedOutletId) === (int) $outlet->id)>{{ $outlet->name }}</option>
                                @endforeach
                            </select>
                            @error('outlet_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="notes">Catatan</label>
                            <input id="notes" name="notes" type="text" class="form-control" value="{{ old('notes') }}" placeholder="Catatan untuk penerimaan (opsional)">
                        </div>
                    </div>

                    <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mt-4 mb-2">
                        <div>
                            <h2 class="form-section-title mb-0">Item pesanan</h2>
                            <p class="form-text mb-0">Tentukan jenis item. Untuk bahan baku, nomor batch dan tanggal kedaluwarsa boleh diisi sekarang atau saat penerimaan.</p>
                        </div>
                        <button type="button" class="btn btn-light btn-sm" id="addRow"><i class="bi bi-plus-lg"></i>Tambah item</button>
                    </div>

                    <div class="table-responsive po-items-wrap">
                        <table class="table align-middle po-items-table" id="itemsTable">
                            <thead>
                                <tr>
                                    <th style="min-width:145px">Jenis</th>
                                    <th style="min-width:220px">Produk / bahan baku</th>
                                    <th style="width:120px">Qty</th>
                                    <th style="width:160px">Harga / unit</th>
                                    <th style="min-width:185px">Batch bahan</th>
                                    <th style="width:48px"></th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr class="item-row">
                                    <td>
                                        <select class="form-select po-line-type" data-field="type" name="items[0][type]" aria-label="Jenis item">
                                            <option value="product">Produk jual</option>
                                            <option value="raw_material">Bahan baku</option>
                                        </select>
                                    </td>
                                    <td>
                                        <select class="form-select po-product-select" data-field="product_id" name="items[0][product_id]" required>
                                            <option value="">Pilih produk</option>
                                            @foreach($products as $p)
                                                <option value="{{ $p->id }}">{{ $p->name }} ({{ $p->sku }})</option>
                                            @endforeach
                                        </select>
                                        <select class="form-select po-material-select d-none" data-field="raw_material_id" name="items[0][raw_material_id]" disabled>
                                            <option value="">Pilih bahan baku</option>
                                            @foreach($materials as $m)
                                                <option value="{{ $m->id }}">{{ $m->name }} ({{ $m->unit?->code ?? $m->code }})</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td><input data-field="quantity" name="items[0][quantity]" type="number" min="1" step="1" value="1" class="form-control po-quantity" required></td>
                                    <td><input data-field="unit_price" name="items[0][unit_price]" type="number" min="0" step="0.01" value="0" class="form-control" required></td>
                                    <td>
                                        <div class="po-material-fields d-none">
                                            <input data-field="batch_number" name="items[0][batch_number]" class="form-control form-control-sm mb-1" maxlength="50" placeholder="No. batch (opsional)" disabled>
                                            <input data-field="expiry_date" name="items[0][expiry_date]" type="date" class="form-control form-control-sm" aria-label="Tanggal kedaluwarsa batch" disabled>
                                        </div>
                                        <span class="po-product-hint small text-muted">Batch bahan tidak diperlukan.</span>
                                    </td>
                                    <td><button type="button" class="btn btn-ghost btn-icon btn-sm remove-row" aria-label="Hapus item"><i class="bi bi-trash3"></i></button></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="po-receive-note mt-3">
                        <span class="icon-box icon-sm tone-primary"><i class="bi bi-info-circle"></i></span>
                        <span>Saat PO berstatus <strong>diterima</strong>, produk menambah stok jual. Bahan baku membuat batch otomatis, membawa biaya beli, dan langsung masuk urutan FIFO/FEFO.</span>
                    </div>

                    <div class="d-flex justify-content-end gap-2 mt-4">
                        <a href="/app/purchase-orders" class="btn btn-light">Batal</a>
                        <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i>Buat draft PO</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <aside class="col-xl-4">
        <div class="card po-help-card">
            <div class="card-body">
                <span class="icon-box tone-warning"><i class="bi bi-box-seam"></i></span>
                <h2 class="card-title mt-3">Penerimaan bahan baku</h2>
                <p class="card-subtitle mt-1">Untuk setiap baris bahan baku, PO menyimpan harga beli dan detail batch.</p>
                <ol class="po-steps mt-3">
                    <li><span>01</span><div><strong>Buat draft</strong><small>Pilih supplier, bahan, jumlah, dan biaya.</small></div></li>
                    <li><span>02</span><div><strong>Kirim ke supplier</strong><small>Ubah status draft menjadi dipesan.</small></div></li>
                    <li><span>03</span><div><strong>Terima barang</strong><small>Stok, batch, ledger, dan jurnal tercatat otomatis.</small></div></li>
                </ol>
                <a class="btn btn-light btn-sm mt-2" href="/app/ingredient-batches"><i class="bi bi-boxes"></i>Lihat batch bahan</a>
            </div>
        </div>
    </aside>
</div>
@endsection

@push('styles')
<style>
    .po-items-wrap { border: 1px solid var(--app-border); border-radius: 12px; }
    .po-items-table { min-width: 860px; }
    .po-items-table thead th { background: var(--app-bg); }
    .po-items-table .item-row td { vertical-align: top; }
    .po-items-table .form-control, .po-items-table .form-select { min-height: 38px; }
    .po-receive-note { display:flex; align-items:flex-start; gap:.7rem; padding:.8rem .9rem; color:var(--app-body); background:var(--app-primary-soft); border:1px solid rgba(var(--app-primary-rgb),.14); border-radius:11px; font-size:.78rem; line-height:1.55; }
    .po-receive-note .icon-box { flex-shrink:0; }
    .po-help-card { position:sticky; top:7.5rem; }
    .po-steps { display:grid; gap:.8rem; list-style:none; margin:0; padding:0; }
    .po-steps li { display:flex; align-items:flex-start; gap:.7rem; padding:.7rem 0; border-top:1px solid var(--app-border); }
    .po-steps li > span { display:grid; place-items:center; flex:none; width:27px; height:27px; color:var(--app-primary); background:var(--app-primary-soft); border-radius:8px; font-size:.65rem; font-weight:700; }
    .po-steps li div { display:grid; gap:.1rem; }
    .po-steps strong { color:var(--app-heading); font-size:.8rem; }
    .po-steps small { color:var(--app-muted); font-size:.72rem; line-height:1.45; }
</style>
@endpush

@push('scripts')
<script>
(function () {
    const tbody = document.querySelector('#itemsTable tbody');
    const addButton = document.getElementById('addRow');
    if (!tbody || !addButton) return;

    function configure(row) {
        const type = row.querySelector('[data-field="type"]').value;
        const isMaterial = type === 'raw_material';
        const product = row.querySelector('.po-product-select');
        const material = row.querySelector('.po-material-select');
        const materialFields = row.querySelector('.po-material-fields');
        const productHint = row.querySelector('.po-product-hint');
        const quantity = row.querySelector('.po-quantity');

        product.disabled = isMaterial;
        product.required = !isMaterial;
        product.classList.toggle('d-none', isMaterial);
        material.disabled = !isMaterial;
        material.required = isMaterial;
        material.classList.toggle('d-none', !isMaterial);
        materialFields.classList.toggle('d-none', !isMaterial);
        productHint.classList.toggle('d-none', isMaterial);
        quantity.min = isMaterial ? '0.0001' : '1';
        quantity.step = isMaterial ? '0.0001' : '1';
        quantity.value = quantity.value || (isMaterial ? '0.0001' : '1');
        row.querySelectorAll('.po-material-fields [data-field]').forEach((el) => { el.disabled = !isMaterial; });
    }

    function reindex() {
        tbody.querySelectorAll('.item-row').forEach((row, index) => {
            row.querySelectorAll('[data-field]').forEach((field) => {
                field.name = `items[${index}][${field.dataset.field}]`;
            });
            configure(row);
        });
    }

    addButton.addEventListener('click', () => {
        const row = tbody.querySelector('.item-row').cloneNode(true);
        row.querySelectorAll('input').forEach((field) => {
            if (field.dataset.field === 'quantity') field.value = '1';
            else if (field.dataset.field === 'unit_price') field.value = '0';
            else field.value = '';
        });
        row.querySelectorAll('select').forEach((field) => { field.selectedIndex = 0; });
        tbody.appendChild(row);
        reindex();
    });

    tbody.addEventListener('change', (event) => {
        const type = event.target.closest('[data-field="type"]');
        if (type) configure(type.closest('.item-row'));
    });

    tbody.addEventListener('click', (event) => {
        const remove = event.target.closest('.remove-row');
        if (!remove || tbody.querySelectorAll('.item-row').length <= 1) return;
        remove.closest('.item-row').remove();
        reindex();
    });

    reindex();
})();
</script>
@endpush
