@php
    $firstName = explode(' ', trim($user?->name ?? 'Kasir'))[0];
    $shiftCount = is_iterable($shifts) ? count($shifts) : 0;
    $statusLabels = [
        'completed' => 'Selesai',
        'pending' => 'Pending',
        'processed' => 'Diproses',
        'cancelled' => 'Dibatalkan',
        'pending_approval' => 'Approval',
    ];
    $statusClass = [
        'completed' => 'status-success',
        'pending' => 'status-warning',
        'processed' => 'status-info',
        'cancelled' => 'status-danger',
        'pending_approval' => 'status-warning',
    ];
    $outletColors = ['var(--app-primary)', '#D97706', '#059669', '#0369A1', '#94A3B8'];
@endphp

<div class="page-header dash-page-header">
    <div>
        <div class="dash-eyebrow">
            <span class="live-dot"></span>
            <span>Live trading &middot; {{ $today->translatedFormat('l, d F Y') }}</span>
        </div>
        <h1 class="page-title">Dashboard resto</h1>
        <p class="page-subtitle">Ringkasan operasional hari ini &middot; {{ $todayCount }} transaksi selesai &middot; {{ $shiftCount }} tim di shift.</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-light" href="{{ url('/export/laporan/penjualan') }}"><i class="bi bi-download"></i>Export laporan</a>
        <a class="btn btn-primary" href="{{ url('/pos') }}"><i class="bi bi-upc-scan"></i>Buka kasir</a>
    </div>
</div>

{{-- HERO / COMMAND CENTER --}}
<section class="dash-hero mb-4">
    <div class="dash-hero-grid">
        <div class="dash-hero-main">
            <span class="welcome-chip"><span class="live-dot"></span>Register buka &middot; shift berjalan</span>
            <h2 class="dash-hero-title">{{ $greeting }}, {{ $firstName }}</h2>
            <p class="dash-hero-copy">
                Penjualan hari ini
                <span class="dash-inline-delta {{ $pctRev >= 0 ? 'is-up' : 'is-down' }}">
                    <i class="bi bi-arrow-{{ $pctRev >= 0 ? 'up' : 'down' }}-right"></i>{{ number_format(abs($pctRev), 1) }}%
                </span>
                vs kemarin ({{ tillora_rp($yRevenue) }}). Jam ramai sekitar <strong>{{ $peakLabel }}</strong>.
            </p>
            <div class="dash-hero-actions">
                <a class="btn btn-light" href="{{ url('/app/low-stock-alerts') }}">
                    <i class="bi bi-exclamation-triangle"></i>Cek stok menipis
                </a>
                <a class="btn btn-light" href="{{ url('/app/shift-management') }}">
                    <i class="bi bi-calendar-week"></i>Rota shift
                </a>
            </div>
        </div>

        <div class="dash-hero-stats">
            <div class="dash-stat">
                <div class="dash-stat-head">
                    <span>Target harian</span>
                    <strong>{{ round($dailyPct) }}%</strong>
                </div>
                <div class="dash-stat-value">{{ tillora_rp($todayRevenue) }}</div>
                <div class="dash-stat-sub">dari {{ tillora_rp($dailyTarget) }}</div>
                <div class="progress"><div class="progress-bar" style="width: {{ min(100, round($dailyPct)) }}%;"></div></div>
            </div>
            <div class="dash-stat">
                <div class="dash-stat-head">
                    <span>Pelanggan dilayani</span>
                    <i class="bi bi-people"></i>
                </div>
                <div class="dash-stat-value">{{ number_format($customersToday) }}</div>
                <div class="dash-stat-sub">pelanggan unik hari ini</div>
                <div class="progress"><div class="progress-bar" style="width: {{ min(100, max(0, $customersToday)) }}%;"></div></div>
            </div>
            <div class="dash-stat">
                <div class="dash-stat-head">
                    <span>Item per struk</span>
                    <i class="bi bi-basket"></i>
                </div>
                <div class="dash-stat-value">{{ number_format($itemsPerBasket, 1) }}</div>
                <div class="dash-stat-sub">rata-rata keranjang</div>
                <div class="progress"><div class="progress-bar" style="width: {{ min(100, max(0, $itemsPerBasket * 25)) }}%;"></div></div>
            </div>
        </div>
    </div>
</section>

{{-- KPI --}}
<div class="row g-app mb-4">
    <div class="col-6 col-xl-3">
        <div class="card kpi-card grad-indigo dash-kpi">
            <div class="kpi-top">
                <div class="min-w-0">
                    <div class="kpi-label">Pendapatan hari ini</div>
                    <div class="kpi-value">{{ tillora_rp($todayRevenue) }}</div>
                </div>
                <span class="icon-box tone-primary"><i class="bi bi-currency-dollar"></i></span>
            </div>
            <div class="kpi-foot">
                <span class="kpi-delta {{ $pctRev >= 0 ? 'is-up' : 'is-down' }}">
                    <i class="bi bi-arrow-{{ $pctRev >= 0 ? 'up' : 'down' }}-right"></i>{{ number_format(abs($pctRev), 1) }}%
                </span>
                <span>vs kemarin</span>
            </div>
            <div class="kpi-spark"><canvas id="sparkRev" aria-label="Tren pendapatan 10 hari terakhir"></canvas></div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card kpi-card grad-cyan dash-kpi">
            <div class="kpi-top">
                <div class="min-w-0">
                    <div class="kpi-label">Transaksi</div>
                    <div class="kpi-value">{{ number_format($todayCount) }}</div>
                </div>
                <span class="icon-box tone-cyan"><i class="bi bi-receipt"></i></span>
            </div>
            <div class="kpi-foot">
                <span class="kpi-delta {{ $pctCount >= 0 ? 'is-up' : 'is-down' }}">
                    <i class="bi bi-arrow-{{ $pctCount >= 0 ? 'up' : 'down' }}-right"></i>{{ number_format(abs($pctCount), 1) }}%
                </span>
                <span>vs kemarin</span>
            </div>
            <div class="kpi-spark"><canvas id="sparkCount" aria-label="Tren transaksi"></canvas></div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card kpi-card grad-mint dash-kpi">
            <div class="kpi-top">
                <div class="min-w-0">
                    <div class="kpi-label">Rata-rata struk</div>
                    <div class="kpi-value">{{ tillora_rp($avgBasket) }}</div>
                </div>
                <span class="icon-box tone-success"><i class="bi bi-basket"></i></span>
            </div>
            <div class="kpi-foot">
                <span class="kpi-delta is-up"><i class="bi bi-arrow-up-right"></i>{{ number_format($itemsPerBasket, 1) }}</span>
                <span>item per struk</span>
            </div>
            <div class="kpi-spark"><canvas id="sparkAvg" aria-label="Tren rata-rata struk"></canvas></div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card kpi-card grad-amber dash-kpi">
            <div class="kpi-top">
                <div class="min-w-0">
                    <div class="kpi-label">Gross margin</div>
                    <div class="kpi-value">{{ number_format($margin, 1) }}%</div>
                </div>
                <span class="icon-box tone-warning"><i class="bi bi-percent"></i></span>
            </div>
            <div class="kpi-foot">
                <span class="kpi-delta is-up"><i class="bi bi-arrow-up-right"></i>live</span>
                <span>pendapatan &minus; HPP</span>
            </div>
            <div class="kpi-spark"><canvas id="sparkMargin" aria-label="Tren gross margin"></canvas></div>
        </div>
    </div>
</div>

{{-- TREN & OUTLET --}}
<div class="row g-app mb-4">
    <div class="col-xl-8">
        <div class="card dash-card h-100">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Tren pendapatan</h2>
                    <p class="card-subtitle">30 hari terakhir vs 30 hari sebelumnya &middot; data asli</p>
                </div>
                <span class="dash-chip">30 hari</span>
            </div>
            <div class="card-body">
                <div class="chart-box chart-lg"><canvas id="dashRevenue" aria-label="Grafik tren pendapatan 30 hari"></canvas></div>
                <div class="chart-legend">
                    <span><i class="legend-dot" style="background: var(--app-primary);"></i>Periode ini</span>
                    <span><i class="legend-dot" style="background: #94A3B8;"></i>Periode lalu</span>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="card dash-card h-100">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Penjualan per toko</h2>
                    <p class="card-subtitle">Porsi pendapatan hari ini</p>
                </div>
            </div>
            <div class="card-body">
                <div class="chart-box chart-donut"><canvas id="salesByOutlet" aria-label="Grafik penjualan per toko"></canvas></div>
                <ul class="legend-list dash-outlet-list">
                    @forelse($byOutlet as $i => $r)
                    <li>
                        <span><i class="legend-dot" style="background: {{ $outletColors[$i % count($outletColors)] }};"></i>{{ $r->outlet?->name ?? 'Outlet #'.$r->outlet_id }}</span>
                        <strong>{{ tillora_rp($r->total) }}</strong>
                    </li>
                    @empty
                    <li class="text-muted">Belum ada penjualan hari ini.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
</div>

{{-- TRANSAKSI & STOK --}}
<div class="row g-app mb-4">
    <div class="col-xxl-8">
        <div class="card table-card dash-card h-100">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Transaksi terbaru</h2>
                    <p class="card-subtitle">Penjualan terakhir semua kasir</p>
                </div>
                <a class="btn btn-light btn-sm" href="{{ url('/app/sales-list') }}">Lihat semua<i class="bi bi-arrow-right"></i></a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Struk</th>
                            <th>Pelanggan</th>
                            <th class="table-num">Item</th>
                            <th class="table-num">Total</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recent as $o)
                        <tr>
                            <td>
                                <div class="cell-receipt">
                                    <span class="receipt-icon"><i class="bi bi-receipt"></i></span>
                                    <div>
                                        <span class="table-id">{{ $o->order_number }}</span>
                                        <span class="cell-sub">{{ $o->created_at->format('d M · H:i') }}</span>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="cell-user">
                                    <span class="avatar tone-{{ $o->customer ? 'primary' : 'neutral' }}">{{ strtoupper(substr($o->customer?->name ?? 'WL', 0, 2)) }}</span>
                                    <div>
                                        <span class="cell-title">{{ $o->customer?->name ?? 'Walk-in' }}</span>
                                        <span class="cell-sub">{{ $o->outlet?->name ?? '-' }}</span>
                                    </div>
                                </div>
                            </td>
                            <td class="table-num text-muted">{{ $o->order_items_count }}</td>
                            <td class="table-num fw-semibold">{{ tillora_rp($o->total_amount) }}</td>
                            <td>
                                <span class="status-badge {{ $statusClass[$o->order_status] ?? 'status-info' }}">
                                    {{ $statusLabels[$o->order_status] ?? ucfirst($o->order_status) }}
                                </span>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5">
                                <div class="dash-empty">
                                    <span class="dash-empty-icon"><i class="bi bi-receipt"></i></span>
                                    <strong>Belum ada transaksi</strong>
                                    <span>Transaksi yang selesai hari ini akan tampil di sini.</span>
                                </div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-xxl-4">
        <div class="card dash-card h-100">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Peringatan stok</h2>
                    <p class="card-subtitle">Diurutkan paling kritis</p>
                </div>
                <a class="btn btn-light btn-sm" href="{{ url('/app/products-list') }}">Semua<i class="bi bi-arrow-right"></i></a>
            </div>
            <div class="card-body">
                <div class="stock-summary dash-stock-summary">
                    <div class="sum-out"><span>Habis</span><strong>{{ $outOfStock }}</strong></div>
                    <div class="sum-critical"><span>Kritis</span><strong>{{ $criticalCount }}</strong></div>
                    <div class="sum-low"><span>Rendah</span><strong>{{ $lowStock->count() }}</strong></div>
                </div>
                <ul class="stock-alerts dash-stock-alerts">
                    @forelse($lowStock as $p)
                    <li class="stock-alert {{ $p->current_stock <= 0 ? 'sev-out' : ($p->current_stock <= ($p->min_stock / 2) ? 'sev-critical' : 'sev-low') }}">
                        <span class="sa-thumb">
                            @php
                                $img = $p->image;
                                $imgUrl = $img ? (str_starts_with($img, 'http') ? $img : (str_starts_with($img, 'storage/') ? asset($img) : asset('storage/'.$img))) : asset('app-assets/images/products/mug.svg');
                            @endphp
                            <img src="{{ $imgUrl }}" onerror="this.onerror=null;this.src='{{ asset('app-assets/images/products/mug.svg') }}'" alt="">
                        </span>
                        <div class="min-w-0">
                            <div class="sa-top"><span class="sa-name" title="{{ $p->name }}">{{ $p->name }}</span></div>
                            <div class="sa-meta">{{ $p->sku }} &middot; {{ $p->category?->name ?? 'Tanpa kategori' }}</div>
                            <div class="sa-level">
                                <span class="sev-pill">{{ $p->current_stock <= 0 ? 'Habis' : ($p->current_stock <= ($p->min_stock / 2) ? 'Kritis' : 'Rendah') }}</span>
                                <span><strong>{{ $p->current_stock }}</strong> / {{ $p->min_stock }} min</span>
                            </div>
                        </div>
                        <a class="btn btn-reorder btn-sm" href="{{ url('/app/purchase-create') }}" title="Buat purchase order"><i class="bi bi-cart-plus"></i>Reorder</a>
                    </li>
                    @empty
                    <li class="dash-empty dash-empty-sm">
                        <span class="dash-empty-icon"><i class="bi bi-shield-check"></i></span>
                        <strong>Stok aman</strong>
                        <span>Tidak ada bahan atau produk di bawah batas minimum.</span>
                    </li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
</div>

{{-- PRODUK, JAM, TIM --}}
<div class="row g-app mb-4">
    <div class="col-lg-6 col-xl-4">
        <div class="card dash-card h-100">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Produk terlaris</h2>
                    <p class="card-subtitle">7 hari terakhir &middot; berdasarkan unit terjual</p>
                </div>
                <a class="btn btn-light btn-sm" href="{{ url('/app/products-list') }}">Detail</a>
            </div>
            <div class="card-body">
                @forelse($topProducts as $i => $t)
                <div class="rank-bar dash-rank">
                    <span class="d-flex align-items-center gap-2 min-w-0">
                        <span class="rank-no">{{ $i + 1 }}</span>
                        <span class="text-truncate fw-semibold text-heading">{{ $t->product?->name ?? 'Produk #'.$t->product_id }}</span>
                    </span>
                    <span class="text-muted text-nowrap">{{ number_format($t->qty) }} terjual</span>
                    <div class="progress"><div class="progress-bar" style="width: {{ round($t->qty / $maxQty * 100) }}%;"></div></div>
                </div>
                @empty
                <div class="dash-empty dash-empty-sm">
                    <span class="dash-empty-icon"><i class="bi bi-bar-chart"></i></span>
                    <strong>Belum ada penjualan</strong>
                    <span>Data produk terlaris akan muncul setelah ada transaksi minggu ini.</span>
                </div>
                @endforelse
            </div>
        </div>
    </div>
    <div class="col-lg-6 col-xl-4">
        <div class="card dash-card h-100">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Penjualan per jam</h2>
                    <p class="card-subtitle">Hari ini, semua kasir (08&ndash;21)</p>
                </div>
            </div>
            <div class="card-body">
                <div class="chart-box chart-sm"><canvas id="hourlySales" aria-label="Grafik penjualan per jam"></canvas></div>
                <div class="alert-strip is-info mt-3 py-2">
                    <i class="bi bi-lightning-charge"></i>
                    <span class="small flex-grow-1">Puncak jam <strong class="text-heading">{{ $peakLabel }}</strong> &mdash; pertimbangkan menambah kasir.</span>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="card dash-card h-100">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Tim shift</h2>
                    <p class="card-subtitle">Yang sedang bertugas</p>
                </div>
                <a class="btn btn-light btn-sm" href="{{ url('/app/shift-management') }}">Rota</a>
            </div>
            <div class="card-body">
                @if($shifts->isNotEmpty())
                <ul class="list-app dash-team-list">
                    @foreach($shifts as $s)
                    @php
                        $u = is_object($s) && isset($s->user) && $s->user instanceof \App\Models\User ? $s->user : $s;
                        $shiftState = is_object($s) && isset($s->status) ? $s->status : 'open';
                        $isOpenShift = $shiftState === 'open';
                        $outletName = is_object($s) && isset($s->outlet) && $s->outlet ? $s->outlet->name : null;
                    @endphp
                    <li>
                        <span class="avatar"><img src="{{ asset('app-assets/images/avatars/avatar-11.svg') }}" alt=""></span>
                        <div class="list-main">
                            <span class="list-title">{{ $u->name ?? '-' }}</span>
                            <span class="list-sub">{{ ucfirst($u->role ?? 'staff') }}@if($outletName) &middot; {{ $outletName }}@endif</span>
                        </div>
                        <div class="list-end">
                            <span class="status-badge {{ $isOpenShift ? 'status-success' : 'status-neutral' }}">{{ $isOpenShift ? 'Aktif' : 'Standby' }}</span>
                        </div>
                    </li>
                    @endforeach
                </ul>
                @else
                <div class="dash-empty dash-empty-sm">
                    <span class="dash-empty-icon"><i class="bi bi-people"></i></span>
                    <strong>Belum ada tim di shift</strong>
                    <span>Buka shift kasir untuk mulai mencatat operasional.</span>
                </div>
                @endif
            </div>
        </div>
    </div>
</div>

{{-- PERFORMA OUTLET --}}
@if($storePerf->isNotEmpty())
<div class="dash-section-head">
    <div>
        <h2 class="dash-section-title">Performa outlet</h2>
        <p class="dash-section-sub">Progres penjualan bulan ini terhadap target tiap outlet.</p>
    </div>
    <a class="btn btn-light btn-sm" href="{{ url('/app/stores-list') }}">Kelola outlet<i class="bi bi-arrow-right"></i></a>
</div>
<div class="row g-app mb-2">
    @foreach($storePerf as $sp)
    @php $pct = round($sp->pct); $achieved = $pct >= 100; @endphp
    <div class="col-md-6 col-xl-3">
        <div class="card dash-card dash-store h-100">
            <div class="card-body">
                <div class="dash-store-top">
                    <div class="min-w-0">
                        <h3 class="dash-store-name">{{ $sp->outlet->name }}</h3>
                        <p class="dash-store-code">{{ $sp->outlet->code ?: 'Outlet aktif' }}</p>
                    </div>
                    <span class="dash-store-pct {{ $achieved ? 'is-achieved' : '' }}">{{ $pct }}%</span>
                </div>
                <div class="progress dash-store-progress"><div class="progress-bar" style="width: {{ min(100, $pct) }}%;"></div></div>
                <div class="dash-store-foot">
                    <span><strong>{{ tillora_rp($sp->mtd) }}</strong> tercapai</span>
                    <span>target {{ tillora_rp($sp->target) }}</span>
                </div>
            </div>
        </div>
    </div>
    @endforeach
</div>
@endif
