<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light">
    <meta name="theme-color" content="#0B1220">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <title>FAQ — {{ \App\Services\BrandService::name() }}</title>
    <meta name="description" content="Pertanyaan yang sering diajukan tentang aplikasi POS Resto.">
    <link rel="canonical" href="{{ config('app.url') }}/faq">
    <meta property="og:title" content="FAQ — {{ \App\Services\BrandService::name() }}">
    <meta property="og:description" content="Pertanyaan yang sering diajukan tentang aplikasi POS Resto.">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ config('app.url') }}/faq">
    <meta property="og:image" content="{{ config('app.url') }}/brand/logo-posresto.png">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="FAQ — {{ \App\Services\BrandService::name() }}">
    <meta name="twitter:description" content="Pertanyaan yang sering diajukan tentang aplikasi POS Resto.">
    <meta name="twitter:image" content="{{ config('app.url') }}/brand/logo-posresto.png">
    @fonts
    @vite('resources/css/portal.css')
</head>
<body class="font-sans bg-ink-50 text-ink-600 antialiased">
    <nav class="pf-nav">
        <div class="pf-shell">
            <div class="pf-nav-inner">
                <a href="{{ route('home') }}" class="pf-brand">
                    <span class="pf-brand-mark"><x-ti name="building-store" class="w-[18px] h-[18px]" /></span>
                    <span>{{ \App\Services\BrandService::name() }}</span>
                </a>
                <div class="pf-nav-links hidden md:flex">
                    <a href="{{ route('home') }}">Beranda</a>
                    <a href="{{ route('blog.index') }}">Blog</a>
                    <a href="/docs">Dokumentasi</a>
                    <a href="{{ route('faq') }}" class="is-active">FAQ</a>
                </div>
                <a href="{{ route('login') }}" class="pf-btn pf-btn-primary pf-btn-sm">Masuk</a>
            </div>
        </div>
    </nav>

    <section class="pf-public-hero py-14 sm:py-20">
        <div class="pf-shell max-w-3xl text-center">
            <div class="text-[11px] font-bold uppercase tracking-[0.16em] text-white/50">Pusat bantuan</div>
            <h1 class="pf-title text-white text-4xl sm:text-5xl mt-3">Pertanyaan umum</h1>
            <p class="text-white/60 text-base sm:text-lg mt-4 max-w-xl mx-auto">Jawaban singkat untuk hal yang paling sering ditanyakan tentang POS Resto.</p>
        </div>
    </section>

    <div class="pf-shell max-w-3xl py-12 sm:py-16">
        @php
        $faqs = [
            ['q' => 'Apa itu POS Resto?', 'a' => 'POS Resto adalah aplikasi Point of Sale lengkap untuk restoran, kafe, dan rumah makan di Indonesia. Mencakup manajemen meja, waiter & kasir, dapur (KDS), QR ordering, resep & food cost, inventori bahan, delivery, laporan resto, dan program loyalitas pelanggan.'],
            ['q' => 'Apakah bisa multi-outlet?', 'a' => 'Ya, POS Resto mendukung multi-outlet (cabang). Setiap outlet bisa punya meja, stok bahan, karyawan, dan transaksi terpisah namun tetap terintegrasi dalam satu dashboard.'],
            ['q' => 'Payment gateway apa yang didukung?', 'a' => 'POS Resto mendukung provider payment berbasis format REST Redirect, REST API, dan QR. Tambahkan nama, endpoint, credential, dan header sendiri melalui admin panel.'],
            ['q' => 'Apakah ada fitur loyalitas pelanggan?', 'a' => 'Ya, POS Resto memiliki fitur loyalty points dan membership tier. Pelanggan otomatis mendapat poin setiap transaksi dan bisa naik tier untuk mendapatkan benefit lebih.'],
            ['q' => 'Bagaimana dengan laporan keuangan?', 'a' => 'Tersedia laporan resto: penjualan per channel/jam/menu/pelayan, food cost teoritis vs aktual, waste, plus laporan keuangan (P&L, cash flow) dan laporan stok bahan. Semua bisa diexport ke PDF.'],
            ['q' => 'Apakah ada API untuk integrasi?', 'a' => 'Ya, tersedia REST API v1 untuk integrasi dengan aplikasi mobile atau third-party. Meliputi produk, kategori, pesanan, pelanggan, dan payment gateway.'],
            ['q' => 'Bagaimana cara instalasi?', 'a' => 'POS Resto adalah aplikasi Laravel standar. Clone repository, jalankan composer install dan npm install, setup .env, migrate database, dan seed demo data. Lihat halaman /docs untuk tutorial lengkap.'],
            ['q' => 'Apakah bisa custom/modifikasi?', 'a' => 'Source code POS Resto bisa dibeli untuk dimodifikasi sesuai kebutuhan bisnis Anda. Hubungi kami via WhatsApp untuk informasi lebih lanjut.'],
        ];
        @endphp
        <div class="space-y-3">
            @foreach($faqs as $faq)
                <details class="group pf-card px-5 sm:px-6 py-1">
                    <summary class="flex items-center justify-between gap-4 py-5 cursor-pointer list-none">
                        <span class="font-semibold text-ink-900">{{ $faq['q'] }}</span>
                        <span class="flex-shrink-0 inline-flex items-center justify-center w-7 h-7 rounded-full border border-ink-100 text-ink-400 transition-transform duration-200 group-open:rotate-180">
                            <x-ti name="chevron-down" class="w-4 h-4" />
                        </span>
                    </summary>
                    <div class="pb-5 pr-8 text-sm leading-relaxed text-ink-400">{{ $faq['a'] }}</div>
                </details>
            @endforeach
        </div>
        <div class="mt-10 text-center">
            <p class="text-sm text-ink-400 mb-4">Masih ada pertanyaan?</p>
            <a href="{{ route('contact') }}" class="pf-btn pf-btn-primary">Hubungi kami</a>
        </div>
    </div>

    <footer class="pf-footer">
        <div class="pf-shell py-8 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-ink-400">
            <span>&copy; {{ date('Y') }} {{ \App\Services\BrandService::name() }} · Powered by Laravel</span>
            <span class="flex gap-5">
                <a href="/privacy" class="hover:text-brand-600">Kebijakan Privasi</a>
                <a href="/terms" class="hover:text-brand-600">Syarat &amp; Ketentuan</a>
                <a href="/contact" class="hover:text-brand-600">Kontak</a>
                <a href="/faq" class="hover:text-brand-600">FAQ</a>
            </span>
        </div>
    </footer>
</body>
</html>
