<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="color-scheme" content="light">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <link rel="apple-touch-icon" href="{{ asset('pwa/apple-touch-icon.png') }}">
    <meta name="theme-color" content="#0B1220">
    <meta name="apple-mobile-web-app-capable" content="yes">
    @php
        $appName = \App\Models\SystemSetting::getAppName();
        $heroSub = \App\Models\SystemSetting::getValue('hero_subheadline', 'Kelola menu, order meja, dapur (KDS), QR ordering, inventori bahan, dan laporan food cost — semua dalam satu dashboard.');
        $wa = \App\Models\SystemSetting::getValue('whatsapp_number', '6281296052010');
        $logoUrl = \App\Models\SystemSetting::getLogoUrl();
        $landingBadge = \App\Models\SystemSetting::getValue('landing_hero_badge', 'Solusi Lengkap untuk Bisnis Restoran');
        $landingTitle = \App\Models\SystemSetting::getValue('landing_hero_title', 'Aplikasi Kasir Restoran<br><span class="text-[#2563eb]">Modern &amp; Terlengkap</span>');
        $landingSubtitle = \App\Models\SystemSetting::getValue('landing_hero_subtitle', $heroSub);
        $landingCta1Label = \App\Models\SystemSetting::getValue('landing_cta_primary_label', 'Mulai Sekarang');
        $landingCta1Url = \App\Models\SystemSetting::getValue('landing_cta_primary_url', '#harga');
        $landingCta2Label = \App\Models\SystemSetting::getValue('landing_cta_secondary_label', 'Lihat Demo');
        $landingCta2Url = \App\Models\SystemSetting::getValue('landing_cta_secondary_url', '#demo');
        $landingHeroImage = \App\Models\SystemSetting::getValue('landing_hero_image', '');
        $landingTagline = \App\Models\SystemSetting::getValue('landing_tagline', 'Satu sistem untuk seluruh operasional restoran Anda.');
        $showStats = \App\Models\SystemSetting::getBool('landing_show_stats', true);
        $showTestimonials = \App\Models\SystemSetting::getBool('landing_show_testimonials', true);
        $showFaq = \App\Models\SystemSetting::getBool('landing_show_faq', true);
        $showPricing = \App\Models\SystemSetting::getBool('landing_show_pricing', true);
        $socialRaw = \App\Services\BrandService::get('socials');
        $socialLinks = is_string($socialRaw) ? (json_decode($socialRaw, true) ?: []) : [];
        $socialIcon = function (string $label): string {
            $l = strtolower($label);
            if (str_contains($l, 'instagram')) return 'brand-instagram';
            if (str_contains($l, 'facebook') || str_contains($l, 'fb')) return 'brand-facebook';
            if (str_contains($l, 'youtube') || str_contains($l, 'yt')) return 'brand-youtube';
            if (str_contains($l, 'whatsapp')) return 'brand-whatsapp';
            if (str_contains($l, 'twitter') || trim($l) === 'x') return 'brand-x';
            return 'link';
        };
        $heroCta = $landingCta1Url === '#harga' && ! $showPricing ? '/login' : $landingCta1Url;
        $modules = [
            ['icon' => 'cash', 'title' => 'Kasir POS', 'desc' => 'Transaksi cepat, split bill, multi-pembayaran.'],
            ['icon' => 'layout-grid', 'title' => 'Manajemen Meja', 'desc' => 'Floor plan, sesi meja, dan reservasi.'],
            ['icon' => 'flame', 'title' => 'Kitchen Display', 'desc' => 'Tiket dapur per stasiun secara real-time.'],
            ['icon' => 'qrcode', 'title' => 'QR Ordering', 'desc' => 'Pelanggan pesan mandiri dari meja.'],
            ['icon' => 'book', 'title' => 'Resep & Food Cost', 'desc' => 'Hitung HPP dan margin tiap menu.'],
            ['icon' => 'chart-bar', 'title' => 'Laporan Lengkap', 'desc' => 'Penjualan, stok, dan laba dalam satu layar.'],
        ];
        $capabilities = [
            ['icon' => 'package', 'title' => 'Menu, resep & food cost', 'desc' => 'Kelola outlet, kategori, varian porsi, modifier, kombo, dan resep dengan kalkulasi biaya otomatis.', 'points' => ['Multi-outlet dalam satu dashboard', 'Harga per channel: dine-in, takeaway, delivery, QR', 'Resep dengan food cost otomatis']],
            ['icon' => 'cash', 'title' => 'Kasir, waiter & QR ordering', 'desc' => 'Antarmuka kasir dan waiter untuk semua channel, dengan split bill, service charge, dan tip yang tercatat otomatis.', 'points' => ['Pilih meja dari floor plan lalu kirim ke dapur', 'Tamu memesan sendiri lewat QR di meja', 'Status order: baru, dimasak, siap, disajikan']],
            ['icon' => 'bell', 'title' => 'Inventori & batch', 'desc' => 'Stok bahan berkurang otomatis saat menu terjual, lengkap dengan batch FIFO/FEFO dan peringatan kedaluwarsa.', 'points' => ['Stock opname dengan alur approval', 'Transfer stok antar outlet', 'Peringatan stok minimum dan food waste']],
            ['icon' => 'truck', 'title' => 'Pembelian ke supplier', 'desc' => 'Buat PO, lacak status hingga diterima, dan catat riwayat harga beli per bahan.', 'points' => ['Workflow draft sampai diterima', 'Stok dan batch bertambah otomatis', 'Riwayat harga beli per supplier']],
            ['icon' => 'heart-filled', 'title' => 'Loyalitas pelanggan', 'desc' => 'Poin otomatis tiap transaksi, reward yang bisa ditukar, dan tier yang naik sesuai total belanja.', 'points' => ['Katalog reward dengan harga poin', 'Auto-upgrade reguler, member, VIP', 'Riwayat poin earned dan redeemed']],
            ['icon' => 'chart-bar', 'title' => 'Laporan resto & keuangan', 'desc' => 'Penjualan per channel, menu terlaris, jam tersibuk, food cost, hingga laba rugi dan arus kas.', 'points' => ['Chart harian, mingguan, bulanan', 'Top menu berdasarkan qty dan omzet', 'Export PDF dan Excel']],
        ];
        $reasons = [
            ['title' => '1× bayar', 'desc' => 'Lisensi lifetime, tanpa langganan bulanan.'],
            ['title' => 'Multi outlet', 'desc' => 'Semua cabang dalam satu dashboard pusat.'],
            ['title' => 'Full source code', 'desc' => 'Milik Anda, bebas dimodifikasi dan di-deploy sendiri.'],
            ['title' => '24/7', 'desc' => 'Kasir tetap jalan di server Anda.'],
        ];
        $services = [
            ['icon' => 'bolt', 'title' => 'Implementasi cepat', 'desc' => 'Panduan instalasi langkah demi langkah dan data awal siap pakai.'],
            ['icon' => 'lifebuoy', 'title' => 'Dukungan profesional', 'desc' => 'Konsultasi via WhatsApp dan dokumentasi lengkap.'],
            ['icon' => 'refresh', 'title' => 'Update berkala', 'desc' => 'Pembaruan fitur mengikuti kebutuhan resto Indonesia.'],
            ['icon' => 'code', 'title' => 'Source code milik Anda', 'desc' => 'Bebas dimodifikasi dan di-deploy di server sendiri.'],
        ];
        $faqs = [
            ['q' => 'Apa bedanya POS Resto dengan aplikasi kasir lainnya?', 'a' => 'POS Resto dibangun khusus untuk restoran Indonesia dengan fokus pada manajemen meja, dapur (KDS), QR ordering, resep dan food cost, serta laporan resto. Bukan hanya mencatat transaksi, tetapi mengelola operasional dari order meja, tiket dapur, stok bahan baku, pembelian ke supplier, hingga analisis menu dan laporan keuangan.'],
            ['q' => 'Apakah POS Resto bisa digunakan untuk banyak outlet?', 'a' => 'Ya. Setiap outlet memiliki data meja, stok bahan, transaksi, dan laporan yang terpisah namun bisa dipantau dari satu dashboard pusat. Transfer stok antar outlet juga didukung. Satu lisensi berlaku untuk satu perusahaan dengan banyak outlet, tanpa biaya per outlet.'],
            ['q' => 'Metode pembayaran apa saja yang didukung?', 'a' => 'POS Resto mendukung multi-pembayaran dalam satu transaksi: tunai, debit/kartu, QR, dan transfer bank, plus split bill dan service charge otomatis. Anda juga bisa menambah metode pembayaran kustom seperti voucher atau kredit toko. Sistem menghitung total, diskon, pajak, service charge, dan kembalian secara otomatis.'],
            ['q' => 'Apakah data saya aman? Bagaimana backup datanya?', 'a' => 'POS Resto menggunakan Laravel dengan enkripsi data, audit trail untuk setiap perubahan, dan role-based access control. Backup database bisa dijadwalkan harian otomatis. Untuk deployment on-premise, data sepenuhnya berada di server Anda sendiri.'],
            ['q' => 'Apakah ada aplikasi mobile untuk kasir?', 'a' => 'Tersedia aplikasi pendamping Android (Flutter) untuk order waiter dari HP/tablet, memantau tiket dapur (KDS), dan mengecek stok bahan. Aplikasi terhubung ke server POS Resto Anda. Hubungi penjualan untuk demo dan paket instalasinya.'],
        ];
    @endphp
    <title>{{ $appName }} — Solusi Kasir Modern untuk Restoran Anda</title>
    <meta name="description" content="{{ $appName }} adalah sistem kasir modern untuk restoran, kafe, dan rumah makan Indonesia. Kelola menu, order meja, dapur, inventori bahan, dan laporan food cost dalam satu dashboard.">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="{{ config('app.url') }}/">
    <meta property="og:title" content="{{ $appName }} — Solusi Kasir Modern untuk Restoran Anda">
    <meta property="og:description" content="Sistem kasir modern untuk restoran Indonesia. Floor plan, KDS, QR ordering, resep & food cost, laporan real-time.">
    <meta property="og:url" content="{{ config('app.url') }}/">
    <meta property="og:type" content="website">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $appName }} — Solusi Kasir Modern untuk Restoran Anda">
    <meta name="twitter:description" content="Sistem kasir modern untuk restoran Indonesia. Floor plan, KDS, QR ordering, resep & food cost, laporan real-time.">
    <meta property="og:image" content="{{ asset('brand/logo-posresto.png') }}">
    <meta name="twitter:image" content="{{ asset('brand/logo-posresto.png') }}">
    @fonts
    @vite(['resources/css/portal.css', 'resources/js/portal.js'])
    <script type="application/ld+json">
    {
        "@@context": "https://schema.org",
        "@@type": "SoftwareApplication",
        "name": "{{ $appName }}",
        "applicationCategory": "PointOfSaleApplication",
        "operatingSystem": "Web",
        "description": "Sistem kasir modern untuk restoran Indonesia",
        "offers": {
            "@@type": "Offer",
            "price": "4999000",
            "priceCurrency": "IDR",
            "availability": "https://schema.org/InStock",
            "description": "Lisensi standalone sekali bayar: source code + multi-outlet + update"
        }
    }
    </script>
    <style>
        :root { --lp-brand: #1d4ed8; --lp-ink: #0b1220; }
        .lp-hero-title span { color: var(--lp-brand) !important; }
        .lp-grid-bg {
            background-image:
                linear-gradient(rgba(11, 18, 32, 0.055) 1px, transparent 1px),
                linear-gradient(90deg, rgba(11, 18, 32, 0.055) 1px, transparent 1px);
            background-size: 34px 34px;
        }
        .lp-cta-panel {
            background:
                radial-gradient(70% 130% at 100% 0%, rgba(47, 107, 223, 0.55), transparent 58%),
                radial-gradient(45% 90% at 0% 100%, rgba(245, 158, 11, 0.18), transparent 60%),
                #0b1220;
        }
        .lp-reveal {
            opacity: 0;
            transform: translateY(18px);
            transition: opacity 0.6s cubic-bezier(0.16, 1, 0.3, 1), transform 0.6s cubic-bezier(0.16, 1, 0.3, 1);
        }
        .lp-reveal.is-visible { opacity: 1; transform: none; }
        @media (prefers-reduced-motion: reduce) {
            .lp-reveal { opacity: 1; transform: none; transition: none; }
            html { scroll-behavior: auto; }
        }
        details > summary { list-style: none; }
        details > summary::-webkit-details-marker { display: none; }
        details[open] .lp-faq-icon { transform: rotate(45deg); }
    </style>
</head>
<body class="font-sans antialiased text-ink-600 bg-[#f5f6f8]">

<nav class="pf-nav" x-data="{ open: false }">
    <div class="pf-shell">
        <div class="pf-nav-inner">
            <a href="/" class="pf-brand" aria-label="{{ $appName }} — Beranda">
                @if($logoUrl)
                    <img src="{{ $logoUrl }}" alt="" width="34" height="34" class="h-[34px] w-auto rounded-[10px]">
                @else
                    <span class="pf-brand-mark">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M7 2v20"/><path d="M4 2v6a3 3 0 0 0 3 3V2"/><path d="M4 2h3"/><path d="M17 2c-1.5 2-2 4-2 6 0 2.5 1 4 2 4v10"/><path d="M17 12h3a3 3 0 0 1 0 6h-3z"/><path d="M17 2v20"/></svg>
                    </span>
                @endif
                <span>{{ $appName }}</span>
            </a>
            <div class="hidden lg:flex items-center gap-8">
                <div class="pf-nav-links">
                    <a href="/" class="is-active">Beranda</a>
                    <a href="#fitur">Fitur</a>
                    <a href="#solusi">Solusi</a>
                    <a href="/docs">Panduan</a>
                    @if($showFaq)<a href="#faq">FAQ</a>@endif
                    <a href="/contact">Kontak</a>
                    <x-cms-menu location="header" class="contents" link-class="hover:text-brand-600">
                    </x-cms-menu>
                </div>
                <div class="flex items-center gap-2">
                    <a href="/login" class="pf-btn pf-btn-secondary pf-btn-sm">Masuk</a>
                    <a href="{{ $heroCta }}" class="pf-btn pf-btn-primary pf-btn-sm">{{ $landingCta1Label }}</a>
                </div>
            </div>
            <button type="button" @click="open = !open" class="lg:hidden inline-flex items-center justify-center w-10 h-10 rounded-[10px] border border-ink-100 text-ink-700 bg-white" aria-label="Menu navigasi" :aria-expanded="open">
                <svg x-show="!open" xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M4 12h16M4 17h16"/></svg>
                <svg x-show="open" x-cloak xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
        </div>
        <div x-show="open" x-cloak class="lg:hidden pb-4 flex flex-col gap-1 text-sm font-semibold text-ink-600">
            <a href="/" @click="open = false" class="px-3 py-2.5 rounded-[10px] text-brand-600 bg-brand-50">Beranda</a>
            <a href="#fitur" @click="open = false" class="px-3 py-2.5 rounded-[10px] hover:bg-ink-50">Fitur</a>
            <a href="#solusi" @click="open = false" class="px-3 py-2.5 rounded-[10px] hover:bg-ink-50">Solusi</a>
            <a href="/docs" class="px-3 py-2.5 rounded-[10px] hover:bg-ink-50">Panduan</a>
            @if($showFaq)<a href="#faq" @click="open = false" class="px-3 py-2.5 rounded-[10px] hover:bg-ink-50">FAQ</a>@endif
            <a href="/contact" class="px-3 py-2.5 rounded-[10px] hover:bg-ink-50">Kontak</a>
            <x-cms-menu location="header" class="contents" link-class="px-3 py-2.5 rounded-[10px] hover:bg-ink-50">
            </x-cms-menu>
            <div class="flex gap-2 mt-2">
                <a href="/login" class="pf-btn pf-btn-secondary flex-1">Masuk</a>
                <a href="{{ $heroCta }}" class="pf-btn pf-btn-primary flex-1">{{ $landingCta1Label }}</a>
            </div>
        </div>
    </div>
</nav>

{{-- HERO --}}
<section class="relative overflow-hidden bg-white">
    <div class="absolute inset-x-0 bottom-0 h-px bg-ink-100"></div>
    <div class="pf-shell pt-10 pb-14 lg:pt-16 lg:pb-20 grid lg:grid-cols-[1.02fr_0.98fr] gap-10 lg:gap-14 items-center">
        <div class="max-w-xl">
            <span class="inline-flex items-center gap-2 rounded-full border border-ink-100 bg-ink-50 px-3.5 py-1.5 text-[12px] font-semibold text-ink-500">
                <span class="w-1.5 h-1.5 rounded-full bg-brand-600"></span>
                {{ $landingBadge }}
            </span>
            <h1 class="lp-hero-title pf-title mt-5 text-[2.35rem] sm:text-5xl lg:text-[3.35rem] leading-[1.04]">
                {!! $landingTitle !!}
            </h1>
            <p class="mt-5 text-base sm:text-[1.05rem] leading-relaxed text-ink-400 max-w-[58ch]">{{ $landingSubtitle }}</p>
            <div class="mt-8 flex flex-col sm:flex-row gap-3">
                <a href="{{ $heroCta }}" class="pf-btn pf-btn-primary">{{ $landingCta1Label }}</a>
                <a href="{{ $landingCta2Url }}" class="pf-btn pf-btn-secondary">{{ $landingCta2Label }}</a>
            </div>
            <p class="mt-5 text-xs font-medium text-ink-300">{{ $landingTagline }}</p>
        </div>
        <div class="relative">
            <div class="lp-grid-bg absolute -inset-3 rounded-[30px] opacity-80" aria-hidden="true"></div>
            <div class="relative rounded-[24px] border border-ink-100 bg-white p-2 shadow-[0_32px_70px_-42px_rgba(11,18,32,0.5)]">
                <div class="rounded-[18px] overflow-hidden bg-ink-50">
                    @if($landingHeroImage)
                        <img src="{{ \Illuminate\Support\Facades\Storage::url($landingHeroImage) }}" alt="Hero {{ $appName }}" class="w-full block" loading="eager">
                    @else
                        <img src="{{ asset('marketing/mockup/hero-devices.png') }}?v=20261207a" alt="Perangkat kasir POS Resto — monitor, printer, tablet, dan HP" class="w-full block" loading="eager" onerror="this.onerror=null;this.style.display='none';">
                    @endif
                </div>
            </div>
            <div class="absolute -bottom-4 -left-3 sm:left-5 hidden sm:flex items-center gap-3 rounded-2xl border border-ink-100 bg-white px-4 py-3 shadow-[0_18px_40px_-24px_rgba(11,18,32,0.45)]">
                <span class="w-9 h-9 rounded-[10px] bg-brand-50 text-brand-600 inline-flex items-center justify-center"><x-ti name="cash" class="w-5 h-5" /></span>
                <span class="leading-tight">
                    <span class="block text-[11px] font-semibold text-ink-400">Kasir, dapur, laporan</span>
                    <span class="block text-sm font-bold text-ink-900">Satu alur kerja</span>
                </span>
            </div>
        </div>
    </div>
</section>

{{-- MODULE STRIP --}}
<section class="bg-white border-b border-ink-100">
    <div class="pf-shell">
        <div class="grid grid-cols-2 lg:grid-cols-6 divide-x divide-y lg:divide-y-0 divide-ink-100 border-x border-ink-100">
            @foreach($modules as $m)
            <div class="p-5 lg:px-4 lg:py-6">
                <span class="inline-flex items-center justify-center w-9 h-9 rounded-[10px] bg-brand-50 text-brand-600 mb-3"><x-ti :name="$m['icon']" class="w-[18px] h-[18px]" /></span>
                <div class="text-sm font-bold text-ink-900">{{ $m['title'] }}</div>
                <div class="text-xs leading-relaxed text-ink-400 mt-1">{{ $m['desc'] }}</div>
            </div>
            @endforeach
        </div>
    </div>
</section>

{{-- BENTO VISUAL --}}
<section class="py-20 lg:py-28 bg-[#f5f6f8]">
    <div class="pf-shell">
        <div class="max-w-2xl">
            <span class="pf-eyebrow">Satu sistem terintegrasi</span>
            <h2 class="pf-title mt-4 text-3xl sm:text-4xl lg:text-[2.65rem]">Kelola restoran dari kasir hingga laporan.</h2>
            <p class="mt-4 text-ink-400 leading-relaxed max-w-xl">Dari meja tamu sampai stok dapur, semua tercatat di satu aplikasi yang mudah dipakai tim Anda.</p>
        </div>
        <div class="mt-10 grid md:grid-cols-2 lg:grid-cols-4 gap-4 lg:auto-rows-[190px]">
            <article class="lp-reveal relative lg:col-span-2 lg:row-span-2 rounded-[20px] overflow-hidden border border-ink-100 bg-white group">
                <img src="{{ asset('marketing/mockup/tablet-floorplan.png') }}?v=20261207a" alt="Tablet menampilkan denah dan status meja restoran" class="absolute inset-0 w-full h-full object-cover transition duration-500 group-hover:scale-[1.02]" loading="lazy" onerror="this.remove()">
                <div class="absolute inset-0 bg-gradient-to-t from-ink-900/80 via-ink-900/10 to-transparent"></div>
                <div class="absolute inset-x-0 bottom-0 p-5 text-white">
                    <div class="text-xs font-semibold uppercase tracking-[0.12em] text-white/65">Floor plan &amp; meja</div>
                    <h3 class="text-xl font-bold mt-1">Lihat kondisi lantai dalam sekejap</h3>
                    <p class="text-sm text-white/75 mt-1">Meja tersedia, terisi, dan reservasi tampil real-time.</p>
                </div>
            </article>
            @foreach([
                ['img' => 'feat-kds.png', 'title' => 'Kitchen Display', 'desc' => 'Pesanan langsung ke dapur per stasiun.'],
                ['img' => 'feat-recipe.png', 'title' => 'Resep & food cost', 'desc' => 'Hitung biaya dan margin tiap menu.'],
                ['img' => 'feat-qr.png', 'title' => 'QR ordering', 'desc' => 'Tamu memesan mandiri dari meja.'],
                ['img' => 'feat-report.png', 'title' => 'Laporan & analisis', 'desc' => 'Pantau performa bisnis secara mendetail.'],
            ] as $tile)
            <article class="lp-reveal relative rounded-[20px] overflow-hidden border border-ink-100 bg-white group min-h-[190px]">
                <img src="{{ asset('marketing/mockup/'.$tile['img']) }}?v=20261207a" alt="{{ $tile['title'] }}" class="absolute inset-0 w-full h-full object-cover transition duration-500 group-hover:scale-[1.03]" loading="lazy" onerror="this.remove()">
                <div class="absolute inset-0 bg-gradient-to-t from-ink-900/85 via-ink-900/20 to-transparent"></div>
                <div class="absolute inset-x-0 bottom-0 p-4 text-white">
                    <h3 class="text-sm font-bold">{{ $tile['title'] }}</h3>
                    <p class="text-xs text-white/70 mt-0.5">{{ $tile['desc'] }}</p>
                </div>
            </article>
            @endforeach
        </div>
    </div>
</section>

{{-- KAPABILITAS --}}
<section id="fitur" class="py-20 lg:py-28 bg-white border-y border-ink-100">
    <div class="pf-shell">
        <div class="grid lg:grid-cols-[0.8fr_1.2fr] gap-10 lg:gap-16">
            <div class="lg:sticky lg:top-24 self-start">
                <span class="pf-eyebrow">Fitur lengkap</span>
                <h2 class="pf-title mt-4 text-3xl sm:text-4xl">Semua yang dibutuhkan restoran modern.</h2>
                <p class="mt-4 text-ink-400 leading-relaxed max-w-md">Modul yang saling terhubung, tanpa perlu input data dua kali. Dipakai dari kasir, dapur, gudang, sampai owner.</p>
                <a href="{{ $showPricing ? '#harga' : '/login' }}" class="pf-btn pf-btn-ink mt-7">Lihat lisensi</a>
            </div>
            <div class="grid sm:grid-cols-2 gap-x-10">
                @foreach($capabilities as $i => $cap)
                <article class="lp-reveal border-t border-ink-100 py-7">
                    <div class="flex items-center justify-between gap-3">
                        <span class="inline-flex items-center justify-center w-10 h-10 rounded-[12px] bg-brand-50 text-brand-600"><x-ti :name="$cap['icon']" class="w-5 h-5" /></span>
                        <span class="font-mono text-xs text-ink-300">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
                    </div>
                    <h3 class="mt-4 text-lg font-bold text-ink-900">{{ $cap['title'] }}</h3>
                    <p class="mt-1.5 text-sm leading-relaxed text-ink-400">{{ $cap['desc'] }}</p>
                    <ul class="mt-4 space-y-1.5 text-[13px] text-ink-500">
                        @foreach($cap['points'] as $point)
                        <li class="flex items-start gap-2"><span class="mt-[7px] w-1 h-1 rounded-full bg-brand-600 flex-shrink-0"></span><span>{{ $point }}</span></li>
                        @endforeach
                    </ul>
                </article>
                @endforeach
            </div>
        </div>
    </div>
</section>

{{-- SOLUSI KULINER --}}
<section id="solusi" class="py-20 lg:py-28 bg-[#f5f6f8]">
    <div class="pf-shell">
        <div class="flex flex-col lg:flex-row lg:items-end lg:justify-between gap-4">
            <div class="max-w-xl">
                <span class="pf-eyebrow">Semua jenis usaha</span>
                <h2 class="pf-title mt-4 text-3xl sm:text-4xl">Dipakai dari resto fine dining sampai food court.</h2>
            </div>
            <p class="text-sm text-ink-400 max-w-sm">Alur kerja bisa menyesuaikan cara bisnis kuliner Anda beroperasi.</p>
        </div>
        <div class="mt-10 grid grid-cols-2 lg:grid-cols-4 lg:grid-rows-2 gap-4">
            @php
                $cuisines = [
                    ['img' => 'cuisine-restoran.png', 'name' => 'Restoran', 'note' => 'Dine-in & reservasi meja'],
                    ['img' => 'cuisine-cafe.png', 'name' => 'Cafe & Coffee Shop', 'note' => 'Pesanan cepat & takeaway'],
                    ['img' => 'cuisine-cepat-saji.png', 'name' => 'Resto Cepat Saji', 'note' => 'Antrean & pesanan kilat'],
                    ['img' => 'cuisine-hotel.png', 'name' => 'Hotel & Catering', 'note' => 'Banyak outlet & event'],
                    ['img' => 'cuisine-foodcourt.png', 'name' => 'Food Court', 'note' => 'Banyak tenant dalam satu area'],
                ];
            @endphp
            @foreach($cuisines as $idx => $c)
            <article class="lp-reveal relative overflow-hidden rounded-[20px] bg-ink-200 group {{ $idx === 0 ? 'col-span-2 lg:row-span-2 min-h-[300px] lg:min-h-0' : 'aspect-[4/3] lg:aspect-auto lg:min-h-[200px]' }}">
                <img src="{{ asset('marketing/mockup/'.$c['img']) }}?v=20261207a" alt="{{ $c['name'] }}" class="absolute inset-0 w-full h-full object-cover transition duration-500 group-hover:scale-[1.03]" loading="lazy" onerror="this.remove()">
                <div class="absolute inset-0 bg-gradient-to-t from-ink-900/85 via-ink-900/10 to-transparent"></div>
                <div class="absolute inset-x-0 bottom-0 p-4 sm:p-5 text-white">
                    <div class="font-bold {{ $idx === 0 ? 'text-xl sm:text-2xl' : 'text-sm sm:text-base' }}">{{ $c['name'] }}</div>
                    <div class="text-xs text-white/70 mt-0.5">{{ $c['note'] }}</div>
                </div>
            </article>
            @endforeach
        </div>
    </div>
</section>

{{-- NILAI PRODUK --}}
@if($showStats)
<section class="py-20 bg-white border-y border-ink-100">
    <div class="pf-shell">
        <div class="grid lg:grid-cols-[0.75fr_1.25fr] gap-10 items-start">
            <div>
                <span class="pf-eyebrow">Kenapa POS Resto</span>
                <h2 class="pf-title mt-4 text-3xl sm:text-4xl">Satu sistem untuk seluruh operasional resto.</h2>
                <p class="mt-4 text-sm leading-relaxed text-ink-400 max-w-md">Tanpa biaya bulanan. Lisensi sekali bayar untuk satu perusahaan dengan banyak outlet.</p>
                <p class="mt-4 text-xs leading-relaxed text-ink-300">*Transaksi kasir tersimpan di server Anda; validasi lisensi berkala sesuai ketentuan lisensi.</p>
            </div>
            <div class="grid sm:grid-cols-2 border-t border-l border-ink-100">
                @foreach($reasons as $r)
                <div class="p-6 sm:p-8 border-r border-b border-ink-100">
                    <div class="pf-title text-3xl sm:text-4xl text-brand-600">{{ $r['title'] }}</div>
                    <p class="mt-2 text-sm text-ink-400 leading-relaxed">{{ $r['desc'] }}</p>
                </div>
                @endforeach
            </div>
        </div>
    </div>
</section>
@endif

{{-- LAYANAN --}}
@if($showTestimonials)
<section class="py-20 lg:py-24 bg-[#f5f6f8]">
    <div class="pf-shell">
        <div class="max-w-xl">
            <span class="pf-eyebrow">Pendampingan</span>
            <h2 class="pf-title mt-4 text-3xl sm:text-4xl">Dibangun untuk operasional resto, didukung penuh.</h2>
        </div>
        <div class="mt-10 grid sm:grid-cols-2 lg:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-ink-100 border border-ink-100 rounded-[20px] bg-white overflow-hidden">
            @foreach($services as $s)
            <div class="p-6">
                <span class="inline-flex items-center justify-center w-10 h-10 rounded-[12px] bg-ink-900 text-white"><x-ti :name="$s['icon']" class="w-5 h-5" /></span>
                <h3 class="mt-4 font-bold text-ink-900 text-sm">{{ $s['title'] }}</h3>
                <p class="mt-1.5 text-xs leading-relaxed text-ink-400">{{ $s['desc'] }}</p>
            </div>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- FAQ --}}
@if($showFaq)
<section id="faq" class="py-20 lg:py-28 bg-white border-t border-ink-100">
    <div class="pf-shell grid lg:grid-cols-[0.75fr_1.25fr] gap-10 lg:gap-16">
        <div class="lg:sticky lg:top-24 self-start">
            <span class="pf-eyebrow">FAQ</span>
            <h2 class="pf-title mt-4 text-3xl sm:text-4xl">Pertanyaan yang sering ditanyakan.</h2>
            <p class="mt-4 text-sm text-ink-400 leading-relaxed max-w-sm">Belum menemukan jawabannya? Tim kami siap membantu lewat WhatsApp atau email.</p>
            <a href="/contact" class="pf-btn pf-btn-secondary mt-6">Hubungi kami</a>
        </div>
        <div class="divide-y divide-ink-100 border-y border-ink-100">
            @foreach($faqs as $faq)
            <details class="group py-1">
                <summary class="flex items-center justify-between gap-6 py-5 cursor-pointer font-semibold text-ink-900">
                    <span>{{ $faq['q'] }}</span>
                    <span class="lp-faq-icon flex-shrink-0 inline-flex items-center justify-center w-7 h-7 rounded-full border border-ink-100 text-ink-500 transition-transform duration-200">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" d="M12 5v14M5 12h14"/></svg>
                    </span>
                </summary>
                <p class="pb-5 pr-10 text-sm leading-relaxed text-ink-400">{{ $faq['a'] }}</p>
            </details>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- DEMO --}}
@if(\App\Support\DemoMode::enabled())
<section id="demo" class="py-20 lg:py-24 bg-[#f5f6f8] border-t border-ink-100">
    <div class="pf-shell">
        <div class="max-w-xl">
            <span class="pf-eyebrow">Coba langsung</span>
            <h2 class="pf-title mt-4 text-3xl sm:text-4xl">Masuk ke panel admin dengan akun demo.</h2>
            <p class="mt-4 text-sm text-ink-400 leading-relaxed">Data demo sudah disiapkan. Pilih peran yang ingin dijelajahi.</p>
        </div>
        <div class="mt-9 pf-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="pf-table">
                    <thead>
                        <tr>
                            <th>Role</th>
                            <th>Email</th>
                            <th>Password</th>
                            <th>Cakupan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach([
                            ['Owner', 'owner@posresto.test', 'bg-brand-50 text-brand-700', 'Akses penuh — semua outlet, laporan, pengaturan sistem'],
                            ['Admin', 'admin@posresto.test', 'bg-emerald-50 text-emerald-700', 'Kelola data master, transaksi, inventori, laporan'],
                            ['Manager', 'manager@posresto.test', 'bg-sky-50 text-sky-700', 'Kelola data master, laporan, approval transaksi, tim'],
                            ['Kasir', 'kasir@posresto.test', 'bg-amber-50 text-amber-700', 'Transaksi penjualan dine-in/takeaway/delivery, cetak struk'],
                            ['Gudang', 'gudang@posresto.test', 'bg-ink-100 text-ink-700', 'Kelola stok bahan, stock opname, PO, transfer stok'],
                        ] as $acc)
                        <tr>
                            <td><span class="pf-badge {{ $acc[2] }}">{{ $acc[0] }}</span></td>
                            <td class="font-mono text-xs text-ink-700">{{ $acc[1] }}</td>
                            <td class="font-mono text-xs text-ink-700">password</td>
                            <td class="text-ink-400">{{ $acc[3] }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        <div class="mt-7">
            <a href="/login" class="pf-btn pf-btn-primary">Masuk ke panel admin <span aria-hidden="true">&rarr;</span></a>
        </div>
    </div>
</section>
@endif

{{-- HARGA --}}
@if($showPricing)
@php
    $waNumber = \App\Models\SystemSetting::getValue('whatsapp_number', '6281296052010');
    $waBuy = 'https://wa.me/' . $waNumber . '?text=' . urlencode('Halo, saya tertarik beli lisensi POS Resto');
    $waConsult = 'https://wa.me/' . $waNumber . '?text=' . urlencode('Halo, saya ingin konsultasi kebutuhan kasir resto');
@endphp
<section id="harga" class="py-20 lg:py-28 bg-white border-t border-ink-100">
    <div class="pf-shell">
        <div class="max-w-xl">
            <span class="pf-eyebrow">Lisensi standalone</span>
            <h2 class="pf-title mt-4 text-3xl sm:text-4xl">Sekali bayar, source code milik Anda.</h2>
            <p class="mt-4 text-sm text-ink-400 leading-relaxed">Tanpa biaya bulanan, tanpa batasan outlet per lisensi perusahaan. Instalasi di server sendiri.</p>
        </div>
        <div class="mt-10 grid md:grid-cols-3 gap-5 items-stretch">
            <article class="relative rounded-[20px] p-7 sm:p-8 bg-ink-900 text-white overflow-hidden flex flex-col shadow-[0_30px_70px_-38px_rgba(11,18,32,0.7)]">
                <div class="absolute inset-0 opacity-70 pointer-events-none" style="background: radial-gradient(70% 55% at 100% 0%, rgba(29,78,216,.55), transparent 60%);"></div>
                <div class="relative flex flex-col flex-1">
                    <div class="flex items-center justify-between gap-3">
                        <h3 class="font-bold text-xl">Source Code + Lisensi</h3>
                        <span class="pf-badge bg-white/10 text-white">Paling dipilih</span>
                    </div>
                    <p class="mt-2 text-sm text-white/60">Untuk 1 perusahaan, instalasi di server sendiri.</p>
                    <div class="mt-7 pb-6 border-b border-white/10">
                        <span class="pf-title text-4xl text-white">Rp 4,9 jt</span>
                        <span class="text-white/55 text-sm"> sekali bayar</span>
                    </div>
                    <ul class="mt-6 space-y-3 text-sm text-white/75 flex-1">
                        @foreach(['Full source code (Laravel + API v1)', 'Multi-outlet & multi-user', 'Kasir, KDS, QR ordering, inventori, laporan', 'Lifetime pakai + update berkala', '6 bulan support + panduan instalasi'] as $feat)
                        <li class="flex items-start gap-2.5"><x-ti name="check" class="w-4 h-4 mt-0.5 text-amber-400 flex-shrink-0" /><span>{{ $feat }}</span></li>
                        @endforeach
                    </ul>
                    <a href="{{ $waBuy }}" target="_blank" rel="noopener" class="pf-btn pf-btn-light pf-btn-block mt-8">Beli Lisensi</a>
                </div>
            </article>
            <article class="pf-card p-7 sm:p-8 flex flex-col">
                <h3 class="font-bold text-xl text-ink-900">Konsultasi</h3>
                <p class="mt-2 text-sm text-ink-400">Diskusikan kebutuhan resto Anda lebih dulu.</p>
                <div class="mt-7 pb-6 border-b border-ink-100">
                    <span class="pf-title text-4xl">Gratis</span>
                </div>
                <ul class="mt-6 space-y-3 text-sm text-ink-500 flex-1">
                    @foreach(['Tanya jawab fitur via WhatsApp', 'Estimasi kebutuhan perangkat', 'Rencana migrasi data'] as $feat)
                    <li class="flex items-start gap-2.5"><x-ti name="check" class="w-4 h-4 mt-0.5 text-brand-600 flex-shrink-0" /><span>{{ $feat }}</span></li>
                    @endforeach
                </ul>
                <a href="{{ $waConsult }}" target="_blank" rel="noopener" class="pf-btn pf-btn-secondary pf-btn-block mt-8">Konsultasi</a>
            </article>
            <article class="pf-card p-7 sm:p-8 flex flex-col">
                <h3 class="font-bold text-xl text-ink-900">Lihat Demo</h3>
                <p class="mt-2 text-sm text-ink-400">Coba langsung dengan akun demo.</p>
                <div class="mt-7 pb-6 border-b border-ink-100">
                    <span class="pf-title text-4xl">Demo</span>
                    <span class="text-ink-400 text-sm"> interaktif</span>
                </div>
                <ul class="mt-6 space-y-3 text-sm text-ink-500 flex-1">
                    @foreach(['Akun Owner, Kasir & Gudang', 'Eksplor kasir, dapur & laporan', 'Tanpa instalasi'] as $feat)
                    <li class="flex items-start gap-2.5"><x-ti name="check" class="w-4 h-4 mt-0.5 text-brand-600 flex-shrink-0" /><span>{{ $feat }}</span></li>
                    @endforeach
                </ul>
                <a href="#demo" class="pf-btn pf-btn-secondary pf-btn-block mt-8">Lihat Demo</a>
            </article>
        </div>
        <p class="mt-6 text-xs text-ink-300">Harga dapat berubah sewaktu-waktu. Hubungi penjualan untuk penawaran terkini. Tidak ada biaya langganan bulanan.</p>
    </div>
</section>
@endif

{{-- FINAL CTA --}}
<section class="py-14 lg:py-20 bg-white">
    <div class="pf-shell">
        <div class="lp-cta-panel relative overflow-hidden rounded-[24px] px-7 py-10 sm:px-10 sm:py-12 lg:px-14 flex flex-col lg:flex-row lg:items-center gap-7">
            <div class="absolute inset-0 opacity-60 pointer-events-none lp-grid-bg" style="filter:invert(1);opacity:.06"></div>
            <div class="relative flex-1">
                <h2 class="pf-title text-white text-2xl sm:text-3xl max-w-xl">Mulai rapikan operasional restoran Anda hari ini.</h2>
                <p class="mt-2 text-sm text-white/65 max-w-lg">Efisiensi kasir, dapur, stok, dan laporan dalam satu sistem yang bisa Anda miliki sendiri.</p>
            </div>
            <a href="{{ $heroCta }}" class="pf-btn pf-btn-light relative shrink-0">{{ $landingCta1Label }} <span aria-hidden="true">&rarr;</span></a>
        </div>
    </div>
</section>

{{-- FOOTER --}}
<footer class="pf-footer">
    <div class="pf-shell py-9">
        <div class="flex flex-col lg:flex-row lg:items-center gap-6">
            <a href="/" class="pf-brand">
                <span class="pf-brand-mark">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M7 2v20"/><path d="M4 2v6a3 3 0 0 0 3 3V2"/><path d="M4 2h3"/><path d="M17 2c-1.5 2-2 4-2 6 0 2.5 1 4 2 4v10"/><path d="M17 12h3a3 3 0 0 1 0 6h-3z"/><path d="M17 2v20"/></svg>
                </span>
                <span>{{ $appName }}</span>
            </a>
            <nav class="flex flex-wrap items-center gap-x-6 gap-y-2 lg:ml-8 text-sm font-semibold text-ink-500">
                <a href="/" class="hover:text-brand-600">Beranda</a>
                <a href="#fitur" class="hover:text-brand-600">Fitur</a>
                <a href="#solusi" class="hover:text-brand-600">Solusi</a>
                <a href="/docs" class="hover:text-brand-600">Panduan</a>
                @if($showFaq)<a href="#faq" class="hover:text-brand-600">FAQ</a>@endif
                <a href="/privacy" class="hover:text-brand-600">Privasi</a>
                <a href="/terms" class="hover:text-brand-600">Ketentuan</a>
                <x-cms-menu location="footer" class="contents" link-class="hover:text-brand-600">
                </x-cms-menu>
            </nav>
            <div class="flex items-center gap-2 lg:ml-auto">
                @foreach($socialLinks as $soc)
                    <a href="{{ $soc['url'] }}" target="_blank" rel="noopener" class="w-9 h-9 rounded-full border border-ink-100 flex items-center justify-center text-ink-400 hover:border-brand-200 hover:text-brand-600 transition" title="{{ $soc['label'] }}">
                        <x-ti :name="$socialIcon($soc['label'] ?? '')" class="w-4 h-4" />
                    </a>
                @endforeach
            </div>
        </div>
        <div class="mt-7 pt-5 border-t border-ink-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs text-ink-400">
            <span>&copy; {{ date('Y') }} {{ $appName }}. Seluruh hak cipta dilindungi.</span>
            <span>Dibangun untuk restoran Indonesia.</span>
        </div>
    </div>
</footer>

@include('components.purchase-cta')

<script>
(function () {
    var items = document.querySelectorAll('.lp-reveal');
    if (!items.length) return;
    if (!('IntersectionObserver' in window) || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        items.forEach(function (el) { el.classList.add('is-visible'); });
        return;
    }
    var io = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-visible');
                io.unobserve(entry.target);
            }
        });
    }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
    items.forEach(function (el) { io.observe(el); });
})();
</script>
</body>
</html>
