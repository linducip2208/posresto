@php
$typeLabels = [
    'home' => 'Halaman Utama',
    'product' => 'Halaman Menu',
    'category' => 'Kategori Menu',
    'brand' => 'Brand',
    'best-category' => 'Menu Terbaik per Kategori',
    'best-category-year' => 'Menu Terbaik per Tahun',
    'alternatives' => 'Alternatif POS Resto',
    'compare' => 'Perbandingan POS Resto',
    'price-list' => 'Daftar Harga',
    'guide' => 'Panduan & Tips',
    'store-location' => 'Lokasi Resto',
    'docs' => 'Dokumentasi',
    'pos' => 'POS',
];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sitemap — {{ $totalPages }}+ Halaman | POS Resto</title>
    @fonts
    @vite('resources/css/portal.css')
    <style>body{font-family:Inter, sans-serif; background:#f8fafc}</style>
</head>
<body class="p-6 max-w-5xl mx-auto">
    <div class="mb-8">
        <a href="/" class="text-brand-600 hover:text-brand-800 text-sm">&larr; Kembali ke Beranda</a>
        <h1 class="text-3xl font-extrabold text-ink-900 mt-2">Sitemap</h1>
        <p class="text-ink-500 mt-1">{{ $totalPages }}+ halaman terindeks untuk SEO</p>
    </div>

    @foreach($grouped as $type => $pages)
    <div class="mb-8">
        <h2 class="text-lg font-bold text-ink-800 mb-3 flex items-center gap-2">
            <span class="bg-brand-100 text-brand-700 px-3 py-1 rounded-lg text-xs font-semibold uppercase">{{ $typeLabels[$type] ?? $type }}</span>
            <span class="text-sm text-ink-400 font-normal">{{ count($pages) }} halaman</span>
        </h2>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-2">
            @foreach($pages as $page)
            <a href="{{ $page['url'] }}" class="block bg-white border border-ink-200 rounded-lg px-3 py-2 text-sm text-ink-700 hover:border-brand-300 hover:text-brand-700 hover:shadow-sm transition-all truncate" title="{{ $page['title'] }}">
                {{ Str::limit($page['title'], 60) }}
            </a>
            @endforeach
        </div>
    </div>
    @endforeach

    <div class="text-center text-sm text-ink-400 py-8 border-t mt-8">
        Sitemap ini di-generate otomatis setiap 24 jam. Terakhir update: {{ now()->format('d M Y H:i') }} WIB
    </div>
</body>
</html>
