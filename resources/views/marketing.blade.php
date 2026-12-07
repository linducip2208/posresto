<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="color-scheme" content="light">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <link rel="apple-touch-icon" href="{{ asset('pwa/apple-touch-icon.png') }}">
    <meta name="theme-color" content="#2563EB">
    <meta name="apple-mobile-web-app-capable" content="yes">
    @php
        $appName = \App\Models\SystemSetting::getAppName();
        $heroHeadline = \App\Models\SystemSetting::getValue('hero_headline', 'Solusi Kasir Modern untuk Restoran Anda');
        $heroSub = \App\Models\SystemSetting::getValue('hero_subheadline', 'Kelola menu, order meja, dapur (KDS), QR ordering, inventori bahan, dan laporan food cost — semua dalam satu dashboard. Dukung multi-outlet, QR ordering, dan program loyalitas.');
        $wa = \App\Models\SystemSetting::getValue('whatsapp_number', '6281296052010');
        $logoUrl = \App\Models\SystemSetting::getLogoUrl();
        // Konten landing (Website & Brand → Pengaturan Website → Konten Landing).
        $landingBadge = \App\Models\SystemSetting::getValue('landing_hero_badge', 'Solusi Lengkap untuk Bisnis Restoran');
        $landingTitle = \App\Models\SystemSetting::getValue('landing_hero_title', 'Aplikasi Kasir Restoran<br><span class="text-[#2563eb]">Modern & Terlengkap</span>');
        $landingSubtitle = \App\Models\SystemSetting::getValue('landing_hero_subtitle', $heroSub);
        $landingCta1Label = \App\Models\SystemSetting::getValue('landing_cta_primary_label', 'Mulai Sekarang');
        $landingCta1Url = \App\Models\SystemSetting::getValue('landing_cta_primary_url', '#harga');
        $landingCta2Label = \App\Models\SystemSetting::getValue('landing_cta_secondary_label', 'Lihat Demo');
        $landingCta2Url = \App\Models\SystemSetting::getValue('landing_cta_secondary_url', '/login');
        $landingHeroImage = \App\Models\SystemSetting::getValue('landing_hero_image', '');
        $landingTagline = \App\Models\SystemSetting::getValue('landing_tagline', 'Satu Sistem Untuk Seluruh Operasional Restoran Anda!');
        $showStats = \App\Models\SystemSetting::getBool('landing_show_stats', true);
        $showTestimonials = \App\Models\SystemSetting::getBool('landing_show_testimonials', true);
        $showPress = \App\Models\SystemSetting::getBool('landing_show_press', true);
        $showFaq = \App\Models\SystemSetting::getBool('landing_show_faq', true);
        $showPricing = \App\Models\SystemSetting::getBool('landing_show_pricing', true);
        $stat1 = (int) \App\Models\SystemSetting::getValue('landing_stat_1', '5000');
        $stat2 = (int) \App\Models\SystemSetting::getValue('landing_stat_2', '100');
        $stat3 = (int) \App\Models\SystemSetting::getValue('landing_stat_3', '50');
        $stat4 = (int) \App\Models\SystemSetting::getValue('landing_stat_4', '99');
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
        // Versi cache-buster untuk screenshot marketing (naikkan tiap ganti gambar).
        $shotV = '20261020c';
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
    <meta property="og:image" content="{{ asset('brand/logo-posretail.png') }}">
    <meta name="twitter:image" content="{{ asset('brand/logo-posretail.png') }}">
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
            "@@type": "AggregateOffer",
            "lowPrice": "0",
            "highPrice": "9900000",
            "priceCurrency": "IDR",
            "offerCount": "3"
        }
    }
    </script>
    <style>
        html { scroll-behavior: smooth; }
        ::selection { background: #4338ca; color: white; }

        .gradient-hero {
            background: #f8faff;
            position: relative;
            overflow: hidden;
        }
        .gradient-hero::before {
            content: '';
            position: absolute;
            top: -180px;
            right: -140px;
            width: 640px;
            height: 640px;
            background: radial-gradient(circle, rgba(37,99,235,0.14) 0%, transparent 70%);
            border-radius: 50%;
            pointer-events: none;
        }
        .gradient-hero::after {
            content: '';
            position: absolute;
            bottom: -220px;
            left: -160px;
            width: 560px;
            height: 560px;
            background: radial-gradient(circle, rgba(59,130,246,0.12) 0%, transparent 70%);
            border-radius: 50%;
            pointer-events: none;
        }

        .glass {
            backdrop-filter: blur(16px) saturate(180%);
            -webkit-backdrop-filter: blur(16px) saturate(180%);
            background: rgba(255,255,255,0.06);
            border: 1px solid rgba(255,255,255,0.1);
        }

        .card-hover {
            transition: all 0.35s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .card-hover:hover {
            transform: translateY(-6px);
            box-shadow: 0 24px 48px -12px rgba(0,0,0,0.18), 0 0 0 1px rgba(99,102,241,0.2);
        }

        .browser-mock {
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 8px 40px rgba(0,0,0,0.15), 0 1px 3px rgba(0,0,0,0.08);
            border: 1px solid rgba(0,0,0,0.08);
            background: white;
            transition: transform 0.3s ease;
        }
        .browser-mock:hover { transform: scale(1.02); }
        .browser-mock-header {
            background: #f1f5f9;
            padding: 10px 14px;
            display: flex;
            align-items: center;
            gap: 8px;
            border-bottom: 1px solid #e2e8f0;
        }
        .browser-dot { width: 11px; height: 11px; border-radius: 50%; }
        .browser-dot.red { background: #ef4444; }
        .browser-dot.yellow { background: #f59e0b; }
        .browser-dot.green { background: #22c55e; }
        .browser-url {
            background: #e2e8f0;
            border-radius: 6px;
            padding: 4px 12px;
            font-size: 11px;
            font-family: 'JetBrains Mono', monospace;
            color: #64748b;
            flex: 1;
            text-align: center;
        }

        .gradient-text {
            background: linear-gradient(135deg, #2563eb 0%, #3b82f6 60%, #1d4ed8 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .pricing-popular { position: relative; }
        .pricing-popular::before {
            content: 'POPULER';
            position: absolute;
            top: -13px;
            left: 50%;
            transform: translateX(-50%);
            background: linear-gradient(135deg, #4f46e5, #7c3aed);
            color: white;
            font-size: 10px;
            font-weight: 700;
            padding: 4px 16px;
            border-radius: 20px;
            letter-spacing: 0.08em;
            box-shadow: 0 4px 12px rgba(79,70,229,0.4);
        }

        .btn-primary {
            background: #2563eb;
            box-shadow: 0 8px 20px rgba(37,99,235,0.35);
            transition: all 0.3s ease;
        }
        .btn-primary:hover {
            background: #1d4ed8;
            transform: translateY(-2px);
            box-shadow: 0 12px 28px rgba(37,99,235,0.4);
        }
        .btn-outline {
            border: 2px solid #bfdbfe;
            color: #1d4ed8;
            transition: all 0.3s ease;
        }
        .btn-outline:hover {
            background: #eff6ff;
            border-color: #93c5fd;
        }

        .faq-answer { max-height: 0; overflow: hidden; transition: max-height 0.4s ease, padding 0.4s ease; }
        .faq-answer.open { max-height: 300px; }

        @keyframes particle {
            0% { transform: translateY(0) rotate(0deg); opacity: 0; }
            10% { opacity: 1; }
            90% { opacity: 1; }
            100% { transform: translateY(-100vh) rotate(720deg); opacity: 0; }
        }
        .particle {
            position: absolute;
            border-radius: 50%;
            animation: particle linear infinite;
            pointer-events: none;
        }

        @media (max-width: 768px) {
            .gradient-hero { padding-top: 6rem; padding-bottom: 6rem; }
            h1 { font-size: 2.25rem !important; }
        }
    </style>
</head>
<body class="font-sans antialiased text-gray-900 bg-white">

{{-- NAV — terang gaya poster --}}
<nav class="sticky top-0 z-50 border-b border-slate-100 bg-white/90 text-slate-800" style="backdrop-filter: blur(16px) saturate(180%); -webkit-backdrop-filter: blur(16px) saturate(180%);" x-data="{ open: false }">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-16">
            <a href="/" class="flex items-center gap-2">
                <span class="inline-flex items-center justify-center w-9 h-9 rounded-xl bg-[#2563eb] text-white">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M7 2v20"/><path d="M4 2v6a3 3 0 0 0 3 3V2"/><path d="M4 2h3"/><path d="M17 2c-1.5 2-2 4-2 6 0 2.5 1 4 2 4v10"/><path d="M17 12h3a3 3 0 0 1 0 6h-3z"/><path d="M17 2v20"/></svg>
                </span>
                <span class="text-xl font-extrabold tracking-tight text-slate-900">POS <span class="text-[#2563eb]">Resto</span></span>
            </a>
            <div class="hidden md:flex items-center gap-7 text-sm font-semibold text-slate-700">
                <a href="/" class="text-[#2563eb] border-b-2 border-[#2563eb] pb-0.5">Beranda</a>
                <div class="relative group">
                    <button type="button" class="inline-flex items-center gap-1 hover:text-[#2563eb]">Fitur <x-ti name="chevron-down" class="w-3.5 h-3.5" /></button>
                    <div class="absolute left-0 top-full pt-2 hidden group-hover:block">
                        <div class="bg-white border border-slate-100 rounded-xl shadow-xl py-2 w-56 text-sm font-medium">
                            <a href="#fitur" class="block px-4 py-2 hover:bg-slate-50">Kasir POS</a>
                            <a href="#fitur" class="block px-4 py-2 hover:bg-slate-50">Manajemen Meja</a>
                            <a href="#fitur" class="block px-4 py-2 hover:bg-slate-50">Kitchen Display (KDS)</a>
                            <a href="#fitur" class="block px-4 py-2 hover:bg-slate-50">QR Ordering</a>
                            <a href="#fitur" class="block px-4 py-2 hover:bg-slate-50">Resep &amp; Food Cost</a>
                        </div>
                    </div>
                </div>
                <div class="relative group">
                    <button type="button" class="inline-flex items-center gap-1 hover:text-[#2563eb]">Solusi <x-ti name="chevron-down" class="w-3.5 h-3.5" /></button>
                    <div class="absolute left-0 top-full pt-2 hidden group-hover:block">
                        <div class="bg-white border border-slate-100 rounded-xl shadow-xl py-2 w-56 text-sm font-medium">
                            <a href="#solusi" class="block px-4 py-2 hover:bg-slate-50">Restoran</a>
                            <a href="#solusi" class="block px-4 py-2 hover:bg-slate-50">Cafe &amp; Coffee Shop</a>
                            <a href="#solusi" class="block px-4 py-2 hover:bg-slate-50">Resto Cepat Saji</a>
                            <a href="#solusi" class="block px-4 py-2 hover:bg-slate-50">Hotel &amp; Catering</a>
                            <a href="#solusi" class="block px-4 py-2 hover:bg-slate-50">Food Court</a>
                        </div>
                    </div>
                </div>
                <div class="relative group">
                    <button type="button" class="inline-flex items-center gap-1 hover:text-[#2563eb]">Panduan <x-ti name="chevron-down" class="w-3.5 h-3.5" /></button>
                    <div class="absolute left-0 top-full pt-2 hidden group-hover:block">
                        <div class="bg-white border border-slate-100 rounded-xl shadow-xl py-2 w-56 text-sm font-medium">
                            <a href="/docs" class="block px-4 py-2 hover:bg-slate-50">Dokumentasi</a>
                            @if($showFaq)<a href="#faq" class="block px-4 py-2 hover:bg-slate-50">Pertanyaan Umum</a>@endif
                            <a href="/contact" class="block px-4 py-2 hover:bg-slate-50">Hubungi Kami</a>
                        </div>
                    </div>
                </div>
                @if($showFaq)<a href="#faq" class="hover:text-[#2563eb]">FAQ</a>@endif
                <a href="/contact" class="hover:text-[#2563eb]">Kontak</a>
            </div>
            <div class="hidden md:flex items-center gap-3">
                <a href="/login" class="px-5 py-2 rounded-full border border-slate-300 text-sm font-bold text-slate-700 hover:border-[#2563eb] hover:text-[#2563eb] transition">Login</a>
                <a href="{{ $showPricing ? '#harga' : '/login' }}" class="px-5 py-2 rounded-full bg-[#2563eb] text-white text-sm font-bold hover:bg-[#1d4ed8] transition inline-flex items-center gap-1.5">Mulai Sekarang <span aria-hidden="true">→</span></a>
            </div>
            <button type="button" @click="open = !open" class="md:hidden inline-flex items-center justify-center w-10 h-10 rounded-xl text-slate-700 hover:bg-slate-100 transition" aria-label="Menu navigasi" :aria-expanded="open">
                <svg x-show="!open" xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M4 12h16M4 17h16"/></svg>
                <svg x-show="open" xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" style="display:none"><path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
        </div>
        <div x-show="open" x-cloak class="md:hidden pb-4 flex flex-col gap-1 text-sm font-semibold text-slate-700" style="display:none">
            <a href="/" @click="open = false" class="px-3 py-2 rounded-lg text-[#2563eb]">Beranda</a>
            <a href="#fitur" @click="open = false" class="px-3 py-2 rounded-lg hover:bg-slate-100">Fitur</a>
            <a href="#solusi" @click="open = false" class="px-3 py-2 rounded-lg hover:bg-slate-100">Solusi</a>
            <a href="/docs" class="px-3 py-2 rounded-lg hover:bg-slate-100">Panduan</a>
            @if($showFaq)<a href="#faq" @click="open = false" class="px-3 py-2 rounded-lg hover:bg-slate-100">FAQ</a>@endif
            <a href="/contact" class="px-3 py-2 rounded-lg hover:bg-slate-100">Kontak</a>
            <div class="flex gap-2 mt-2">
                <a href="/login" class="flex-1 text-center px-4 py-2.5 rounded-full border border-slate-300 font-bold">Login</a>
                <a href="{{ $showPricing ? '#harga' : '/login' }}" class="flex-1 text-center px-4 py-2.5 rounded-full bg-[#2563eb] text-white font-bold">Mulai Sekarang</a>
            </div>
        </div>
    </div>
</nav>

{{-- TODO [Image 1]: selaraskan landing dengan mockup "Landing Page POS Resto Modern.png".
    Status: nav/hero/strip-6-modul/fitur-unggulan selesai; sisa di bawah ditandai TODO [Image 1].
    - [Image 1]-1: section #solusi (kartu Restoran/Cafe/Cepat Saji/Hotel/Food Court) — DONE di file ini.
    - [Image 1]-2: screenshot marketing/* diganti foto resto asli (saat ini masih screenshot aplikasi).
    - [Image 1]-3: pricing final: badge "Paling Populer" + tombol pill biru — DONE di file ini. --}}
{{-- HERO sesuai mockup --}}
<section class="relative overflow-hidden bg-white">
    <div class="absolute inset-y-0 right-0 w-1/3 bg-gradient-to-bl from-blue-100 via-blue-50 to-transparent rounded-l-[4rem] pointer-events-none"></div>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-10 pb-14 grid lg:grid-cols-2 gap-10 items-center relative">
        <div>
            <div class="inline-flex items-center gap-2 bg-blue-50 border border-blue-100 rounded-full px-4 py-1.5 text-xs font-bold text-slate-700 mb-5">
                <span class="text-[#2563eb]">✦</span> {{ $landingBadge }}
            </div>
            <h1 class="text-4xl md:text-5xl font-extrabold tracking-tight text-slate-900 leading-tight">
                {!! $landingTitle !!}
            </h1>
            <p class="mt-4 text-base md:text-lg text-slate-600 max-w-xl leading-relaxed">{{ $landingSubtitle }}</p>
            <div class="mt-4 flex flex-wrap gap-x-5 gap-y-2 text-sm font-semibold text-slate-700">
                <span class="inline-flex items-center gap-1.5"><span class="w-5 h-5 rounded-full bg-green-100 text-green-600 inline-flex items-center justify-center text-xs">✓</span> Mudah Digunakan</span>
                <span class="inline-flex items-center gap-1.5"><span class="w-5 h-5 rounded-full bg-green-100 text-green-600 inline-flex items-center justify-center text-xs">✓</span> Fitur Lengkap</span>
                <span class="inline-flex items-center gap-1.5"><span class="w-5 h-5 rounded-full bg-green-100 text-green-600 inline-flex items-center justify-center text-xs">✓</span> Support Profesional</span>
            </div>
            <div class="mt-7 flex flex-col sm:flex-row gap-3">
                <a href="{{ $landingCta1Url === '#harga' && ! $showPricing ? '/login' : $landingCta1Url }}" class="px-7 py-3 rounded-full bg-[#2563eb] text-white font-bold text-sm inline-flex items-center justify-center gap-2 hover:bg-[#1d4ed8] transition shadow-lg shadow-blue-600/30"><span aria-hidden="true">🚀</span> {{ $landingCta1Label }} <span aria-hidden="true">→</span></a>
                <a href="{{ $landingCta2Url }}" class="px-7 py-3 rounded-full border-2 border-slate-200 text-slate-700 font-bold text-sm inline-flex items-center justify-center gap-2 hover:border-[#2563eb] hover:text-[#2563eb] transition"><span aria-hidden="true">▶</span> {{ $landingCta2Label }}</a>
            </div>
            <p class="mt-4 text-xs text-slate-400 italic">{{ $landingTagline }}</p>
        </div>
        <div class="relative">
            {{-- Visual hero murni CSS (tanpa foto produk lama) --}}
            <div class="rounded-3xl bg-gradient-to-br from-[#1d4ed8] via-[#2563eb] to-[#60a5fa] p-6 md:p-8 shadow-2xl shadow-blue-600/30 relative overflow-hidden">
                <div class="absolute -top-16 -right-16 w-64 h-64 bg-white/10 rounded-full"></div>
                <div class="absolute -bottom-20 -left-10 w-56 h-56 bg-white/10 rounded-full"></div>
                @if($landingHeroImage)
                <img src="{{ \Illuminate\Support\Facades\Storage::url($landingHeroImage) }}" alt="Hero {{ $appName }}" class="w-full rounded-2xl relative" loading="eager">
                @else
                <div class="relative bg-white rounded-2xl shadow-xl overflow-hidden">
                    <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100">
                        <div><div class="text-sm font-extrabold text-slate-900">Pesanan Baru</div><div class="text-xs text-slate-500">Meja 12 • Dine-in</div></div>
                        <span class="px-3 py-1 rounded-full bg-amber-100 text-amber-700 text-xs font-bold">Dimasak</span>
                    </div>
                    <div class="px-5 py-4 space-y-2.5 text-sm">
                        <div class="flex justify-between text-slate-700"><span>2× Nasi Goreng Spesial</span><span class="font-bold">Rp 50.000</span></div>
                        <div class="flex justify-between text-slate-700"><span>1× Ayam Bakar Madu</span><span class="font-bold">Rp 32.000</span></div>
                        <div class="flex justify-between text-slate-700"><span>3× Es Teh Manis</span><span class="font-bold">Rp 15.000</span></div>
                        <div class="flex justify-between text-slate-700"><span>Service charge 5%</span><span class="font-bold">Rp 4.850</span></div>
                    </div>
                    <div class="px-5 py-3.5 bg-slate-50 border-t border-slate-100 flex items-center justify-between">
                        <span class="text-sm font-bold text-slate-700">Total</span>
                        <span class="text-lg font-extrabold text-[#2563eb]">Rp 101.850</span>
                    </div>
                </div>
                @endif
            </div>
            <div class="hidden md:flex absolute -left-3 lg:-left-6 top-8 bg-white rounded-2xl shadow-xl border border-slate-100 px-4 py-3 items-center gap-3">
                <span class="w-10 h-10 rounded-xl bg-green-100 text-green-600 flex items-center justify-center"><x-ti name="receipt" class="w-5 h-5" /></span>
                <span><span class="block text-sm font-extrabold text-slate-900">Pesanan Baru</span><span class="block text-xs text-slate-500">Meja 12 • 4 item</span></span>
            </div>
            <div class="hidden md:flex absolute -right-3 lg:-right-6 bottom-8 bg-white rounded-2xl shadow-xl border border-slate-100 px-4 py-3 items-center gap-3">
                <span class="w-10 h-10 rounded-xl bg-blue-100 text-[#2563eb] flex items-center justify-center"><x-ti name="chart-bar" class="w-5 h-5" /></span>
                <span><span class="block text-sm font-extrabold text-slate-900">Omzet Hari Ini</span><span class="block text-xs text-green-600 font-bold">▲ Rp 8,4 jt</span></span>
            </div>
        </div>
    </div>
</section>

{{-- STRIP FITUR: 6 modul utama resto --}}
<section class="relative z-10 -mt-2 pb-4">
    <div class="max-w-6xl mx-auto px-4">
        <div class="bg-white rounded-2xl shadow-xl border border-slate-100 px-2 py-6 grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-6">
            <div class="text-center px-2 lg:border-r lg:border-slate-100">
                <div class="w-12 h-12 mx-auto mb-2 rounded-2xl bg-blue-50 text-[#2563eb] flex items-center justify-center"><x-ti name="cash" class="w-6 h-6" /></div>
                <div class="font-bold text-slate-900 text-sm">Kasir POS</div>
                <div class="text-xs text-slate-500 mt-0.5">Transaksi cepat dan akurat</div>
            </div>
            <div class="text-center px-2 lg:border-r lg:border-slate-100">
                <div class="w-12 h-12 mx-auto mb-2 rounded-2xl bg-blue-50 text-[#2563eb] flex items-center justify-center"><x-ti name="layout-grid" class="w-6 h-6" /></div>
                <div class="font-bold text-slate-900 text-sm">Manajemen Meja</div>
                <div class="text-xs text-slate-500 mt-0.5">Floor plan &amp; reservasi meja</div>
            </div>
            <div class="text-center px-2 lg:border-r lg:border-slate-100">
                <div class="w-12 h-12 mx-auto mb-2 rounded-2xl bg-blue-50 text-[#2563eb] flex items-center justify-center"><x-ti name="flame" class="w-6 h-6" /></div>
                <div class="font-bold text-slate-900 text-sm">Kitchen Display System (KDS)</div>
                <div class="text-xs text-slate-500 mt-0.5">Pesanan langsung ke dapur</div>
            </div>
            <div class="text-center px-2 lg:border-r lg:border-slate-100">
                <div class="w-12 h-12 mx-auto mb-2 rounded-2xl bg-blue-50 text-[#2563eb] flex items-center justify-center"><x-ti name="qrcode" class="w-6 h-6" /></div>
                <div class="font-bold text-slate-900 text-sm">QR Ordering</div>
                <div class="text-xs text-slate-500 mt-0.5">Pelanggan pesan mandiri</div>
            </div>
            <div class="text-center px-2 lg:border-r lg:border-slate-100">
                <div class="w-12 h-12 mx-auto mb-2 rounded-2xl bg-blue-50 text-[#2563eb] flex items-center justify-center"><x-ti name="book" class="w-6 h-6" /></div>
                <div class="font-bold text-slate-900 text-sm">Resep &amp; Food Cost</div>
                <div class="text-xs text-slate-500 mt-0.5">Kelola resep dan hitung biaya</div>
            </div>
            <div class="text-center px-2">
                <div class="w-12 h-12 mx-auto mb-2 rounded-2xl bg-blue-50 text-[#2563eb] flex items-center justify-center"><x-ti name="chart-bar" class="w-6 h-6" /></div>
                <div class="font-bold text-slate-900 text-sm">Laporan Lengkap</div>
                <div class="text-xs text-slate-500 mt-0.5">Analisis bisnis lebih mudah</div>
            </div>
        </div>
    </div>
</section>

{{-- FITUR UNGGULAN (mockup) --}}
<section class="py-24 bg-white relative overflow-hidden">
    <div class="max-w-6xl mx-auto px-4 grid lg:grid-cols-2 gap-12 items-center relative">
        <div>
            <span class="inline-block px-4 py-1.5 bg-blue-50 text-[#2563eb] text-xs font-bold rounded-full mb-4">Fitur Unggulan</span>
            <h2 class="text-3xl md:text-4xl font-extrabold text-slate-900 leading-tight mb-4">Kelola Restoran dalam<br>Satu Sistem Terintegrasi</h2>
            <p class="text-slate-500 mb-6 leading-relaxed">Dari kasir hingga laporan, semua kebutuhan restoran Anda dalam satu aplikasi yang mudah digunakan.</p>
            <ul class="space-y-2.5 text-sm font-semibold text-slate-800 mb-8">
                <li class="flex items-center gap-2.5"><span class="w-5 h-5 rounded-full bg-[#2563eb] text-white inline-flex items-center justify-center text-xs">✓</span> Floor Plan &amp; Manajemen Meja</li>
                <li class="flex items-center gap-2.5"><span class="w-5 h-5 rounded-full bg-[#2563eb] text-white inline-flex items-center justify-center text-xs">✓</span> Kitchen Display System (KDS)</li>
                <li class="flex items-center gap-2.5"><span class="w-5 h-5 rounded-full bg-[#2563eb] text-white inline-flex items-center justify-center text-xs">✓</span> QR Code Ordering &amp; Self Service</li>
                <li class="flex items-center gap-2.5"><span class="w-5 h-5 rounded-full bg-[#2563eb] text-white inline-flex items-center justify-center text-xs">✓</span> Resep, Stok &amp; Food Cost</li>
                <li class="flex items-center gap-2.5"><span class="w-5 h-5 rounded-full bg-[#2563eb] text-white inline-flex items-center justify-center text-xs">✓</span> Laporan Penjualan Real-Time</li>
            </ul>
            <a href="#fitur" class="inline-flex items-center gap-2 px-6 py-3 rounded-full bg-[#2563eb] text-white font-bold text-sm hover:bg-[#1d4ed8] transition shadow-lg shadow-blue-600/30">Pelajari Semua Fitur <span aria-hidden="true">→</span></a>
        </div>
        <div class="relative">
            {{-- Denah meja murni CSS (tanpa foto produk lama) --}}
            <div class="rounded-3xl bg-slate-50 border border-slate-100 shadow-xl p-6 md:p-8">
                <div class="flex items-center justify-between mb-5">
                    <div class="text-sm font-extrabold text-slate-900">Denah Meja — Lantai 1</div>
                    <span class="px-3 py-1 rounded-full bg-green-100 text-green-700 text-xs font-bold">Live</span>
                </div>
                <div class="grid grid-cols-4 gap-3">
                    <div class="aspect-square rounded-xl bg-emerald-500 text-white text-xs font-extrabold flex items-center justify-center shadow">1</div>
                    <div class="aspect-square rounded-xl bg-emerald-500 text-white text-xs font-extrabold flex items-center justify-center shadow">2</div>
                    <div class="aspect-square rounded-xl bg-amber-400 text-white text-xs font-extrabold flex items-center justify-center shadow">3</div>
                    <div class="aspect-square rounded-xl bg-emerald-500 text-white text-xs font-extrabold flex items-center justify-center shadow">4</div>
                    <div class="aspect-square rounded-xl bg-amber-400 text-white text-xs font-extrabold flex items-center justify-center shadow">5</div>
                    <div class="aspect-square rounded-xl bg-emerald-500 text-white text-xs font-extrabold flex items-center justify-center shadow">6</div>
                    <div class="aspect-square rounded-xl bg-violet-500 text-white text-xs font-extrabold flex items-center justify-center shadow">7</div>
                    <div class="aspect-square rounded-xl bg-emerald-500 text-white text-xs font-extrabold flex items-center justify-center shadow">8</div>
                </div>
            </div>
            <div class="absolute -top-5 right-2 sm:right-6 bg-white rounded-2xl shadow-xl border border-slate-100 px-4 py-3 text-xs font-semibold text-slate-700">
                <div class="flex items-center gap-2 mb-1.5"><span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span> Meja Tersedia <span class="ml-auto pl-4 font-extrabold">12</span></div>
                <div class="flex items-center gap-2 mb-1.5"><span class="w-2.5 h-2.5 rounded-full bg-amber-400"></span> Meja Terisi <span class="ml-auto pl-4 font-extrabold">8</span></div>
                <div class="flex items-center gap-2"><span class="w-2.5 h-2.5 rounded-full bg-violet-500"></span> Reservasi <span class="ml-auto pl-4 font-extrabold">2</span></div>
            </div>
        </div>
    </div>
</section>

{{-- (Kartu lama Sebelum/Sesudah POS dihapus — digantikan section Fitur Unggulan di atas) --}}

{{-- SOLUSI LENGKAP (mockup): intro kiri + 2x2 kartu foto kanan --}}
<section class="py-24 bg-white">
    <div class="max-w-6xl mx-auto px-4 grid lg:grid-cols-5 gap-12 items-start">
        <div class="lg:col-span-2 lg:sticky lg:top-24">
            <span class="inline-block px-4 py-1.5 bg-blue-50 text-[#2563eb] text-xs font-bold rounded-full mb-4">Solusi Lengkap</span>
            <h2 class="text-3xl md:text-4xl font-extrabold text-slate-900 leading-tight mb-4">Fitur Lengkap untuk Operasional Restoran</h2>
            <p class="text-slate-500 leading-relaxed mb-8">Dari pengelolaan meja, dapur, hingga laporan keuangan, semuanya dalam satu dashboard.</p>
            <a href="#fitur" class="inline-flex items-center gap-2 px-6 py-3 rounded-full bg-[#2563eb] text-white font-bold text-sm hover:bg-[#1d4ed8] transition shadow-lg shadow-blue-600/30">Lihat Detail Fitur <span aria-hidden="true">→</span></a>
        </div>
        <div class="lg:col-span-3 grid sm:grid-cols-2 gap-6">
            <div class="bg-white rounded-2xl border border-slate-100 shadow-sm card-hover overflow-hidden">
                <div class="h-28 bg-gradient-to-br from-orange-100 to-amber-200 flex items-center justify-center"><x-ti name="flame" class="w-10 h-10 text-orange-500" /></div>
                <div class="p-5"><h3 class="font-bold text-slate-900 mb-1">Kitchen Display System (KDS)</h3><p class="text-sm text-slate-500">Pantau pesanan dapur secara real-time.</p></div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-100 shadow-sm card-hover overflow-hidden">
                <div class="h-28 bg-gradient-to-br from-green-100 to-emerald-200 flex items-center justify-center"><x-ti name="book" class="w-10 h-10 text-green-600" /></div>
                <div class="p-5"><h3 class="font-bold text-slate-900 mb-1">Resep &amp; Food Cost</h3><p class="text-sm text-slate-500">Kelola resep dan hitung biaya menu.</p></div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-100 shadow-sm card-hover overflow-hidden">
                <div class="h-28 bg-gradient-to-br from-blue-100 to-indigo-200 flex items-center justify-center"><x-ti name="qrcode" class="w-10 h-10 text-[#2563eb]" /></div>
                <div class="p-5"><h3 class="font-bold text-slate-900 mb-1">QR Ordering</h3><p class="text-sm text-slate-500">Pemesanan mandiri lebih praktis.</p></div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-100 shadow-sm card-hover overflow-hidden">
                <div class="h-28 bg-gradient-to-br from-violet-100 to-purple-200 flex items-center justify-center"><x-ti name="chart-bar" class="w-10 h-10 text-violet-600" /></div>
                <div class="p-5"><h3 class="font-bold text-slate-900 mb-1">Laporan &amp; Analisis</h3><p class="text-sm text-slate-500">Pantau performa bisnis secara mendetail.</p></div>
            </div>
        </div>
    </div>
</section>

{{-- SOLUSI BISNIS KULINER (mockup) — TODO [Image 1]: ganti panel ikon dengan foto resto asli --}}
<section id="solusi" class="py-24 bg-gray-50">
    <div class="max-w-6xl mx-auto px-4">
        <div class="text-center mb-12">
            <span class="inline-block px-4 py-1.5 bg-blue-50 text-[#2563eb] text-xs font-bold rounded-full mb-4">Cocok untuk Berbagai Jenis Usaha</span>
            <h2 class="text-3xl md:text-4xl font-extrabold text-slate-900">Solusi POS Resto untuk Semua Bisnis Kuliner</h2>
        </div>
        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-5">
            <div class="relative rounded-2xl overflow-hidden bg-gradient-to-b from-slate-700 to-slate-900 aspect-[3/4] card-hover flex items-end">
                <div class="absolute inset-0 flex items-start justify-center pt-10"><x-ti name="building-store" class="w-12 h-12 text-white/30" /></div>
                <div class="relative w-full p-4 bg-gradient-to-t from-black/70 to-transparent"><div class="text-white font-bold text-sm">Restoran</div></div>
            </div>
            <div class="relative rounded-2xl overflow-hidden bg-gradient-to-b from-amber-700 to-amber-900 aspect-[3/4] card-hover flex items-end">
                <div class="absolute inset-0 flex items-start justify-center pt-10"><x-ti name="store" class="w-12 h-12 text-white/30" /></div>
                <div class="relative w-full p-4 bg-gradient-to-t from-black/70 to-transparent"><div class="text-white font-bold text-sm">Cafe &amp; Coffee Shop</div></div>
            </div>
            <div class="relative rounded-2xl overflow-hidden bg-gradient-to-b from-orange-600 to-red-800 aspect-[3/4] card-hover flex items-end">
                <div class="absolute inset-0 flex items-start justify-center pt-10"><x-ti name="bolt" class="w-12 h-12 text-white/30" /></div>
                <div class="relative w-full p-4 bg-gradient-to-t from-black/70 to-transparent"><div class="text-white font-bold text-sm">Resto Cepat Saji</div></div>
            </div>
            <div class="relative rounded-2xl overflow-hidden bg-gradient-to-b from-indigo-700 to-slate-900 aspect-[3/4] card-hover flex items-end">
                <div class="absolute inset-0 flex items-start justify-center pt-10"><x-ti name="building" class="w-12 h-12 text-white/30" /></div>
                <div class="relative w-full p-4 bg-gradient-to-t from-black/70 to-transparent"><div class="text-white font-bold text-sm">Hotel &amp; Catering</div></div>
            </div>
            <div class="relative rounded-2xl overflow-hidden bg-gradient-to-b from-emerald-700 to-teal-900 aspect-[3/4] card-hover flex items-end col-span-2 md:col-span-1">
                <div class="absolute inset-0 flex items-start justify-center pt-10"><x-ti name="shopping-bag" class="w-12 h-12 text-white/30" /></div>
                <div class="relative w-full p-4 bg-gradient-to-t from-black/70 to-transparent"><div class="text-white font-bold text-sm">Food Court</div></div>
            </div>
        </div>
    </div>
</section>

{{-- FEATURES --}}
<section id="fitur" class="py-24 bg-white">
    <div class="max-w-6xl mx-auto px-4">
        <h2 class="text-center text-3xl md:text-4xl font-extrabold text-gray-900 mb-4">Fitur Lengkap untuk Resto Modern</h2>
        <p class="text-center text-gray-500 max-w-2xl mx-auto mb-16 text-lg">Semua yang Anda butuhkan untuk menjalankan restoran — dari kasir hingga laporan.</p>

        {{-- Feature 1: Master Data --}}
        <div class="flex flex-col md:flex-row items-center gap-12 mb-24">
            <div class="md:w-1/2">
                <div class="rounded-2xl bg-gradient-to-br from-indigo-50 to-indigo-100 border border-indigo-100 p-10 flex flex-col items-center justify-center gap-5 min-h-[300px]">
                    <span class="w-20 h-20 rounded-3xl bg-white shadow-lg flex items-center justify-center"><x-ti name="package" class="w-10 h-10 text-[#4f46e5]" /></span>
                    <div class="flex flex-wrap justify-center gap-2 text-xs font-bold">
                        <span class="px-3 py-1.5 rounded-full bg-white text-indigo-700 shadow-sm">120 Menu</span>
                        <span class="px-3 py-1.5 rounded-full bg-white text-indigo-700 shadow-sm">8 Kategori</span>
                        <span class="px-3 py-1.5 rounded-full bg-white text-indigo-700 shadow-sm">Food cost 32%</span>
                    </div>
                </div>
            </div>
            <div class="md:w-1/2">
                <div class="inline-flex items-center gap-2 px-3 py-1.5 bg-indigo-50 rounded-lg mb-4">
                    <x-ti name="package" class="w-3.5 h-3.5 text-[#4f46e5]" />
                    <span class="text-xs font-bold uppercase tracking-widest text-indigo-600">Master Data</span>
                </div>
                <h3 class="text-2xl md:text-3xl font-bold text-gray-900 mb-4">Kelola Semua Menu & Resep</h3>
                <p class="text-gray-600 mb-5 leading-relaxed text-base">Outlet, kategori menu, varian porsi, modifier, kombo, dan resep dengan food cost — semua terorganisir rapi dalam satu tempat.</p>
                <ul class="space-y-3 text-sm text-gray-600">
                    <li class="flex items-start gap-2.5"><span class="w-5 h-5 bg-indigo-100 rounded-full flex items-center justify-center flex-shrink-0 mt-0.5"><x-ti name="check" class="w-3 h-3 text-[#4f46e5]" /></span> Multi-outlet — satu dashboard untuk semua cabang</li>
                    <li class="flex items-start gap-2.5"><span class="w-5 h-5 bg-indigo-100 rounded-full flex items-center justify-center flex-shrink-0 mt-0.5"><x-ti name="check" class="w-3 h-3 text-[#4f46e5]" /></span> Menu dengan varian (kecil, sedang, besar, panas/dingin)</li>
                    <li class="flex items-start gap-2.5"><span class="w-5 h-5 bg-indigo-100 rounded-full flex items-center justify-center flex-shrink-0 mt-0.5"><x-ti name="check" class="w-3 h-3 text-[#4f46e5]" /></span> Modifier, topping, dan paket kombo</li>
                    <li class="flex items-start gap-2.5"><span class="w-5 h-5 bg-indigo-100 rounded-full flex items-center justify-center flex-shrink-0 mt-0.5"><x-ti name="check" class="w-3 h-3 text-[#4f46e5]" /></span> Harga per channel: dine-in, takeaway, delivery, QR</li>
                    <li class="flex items-start gap-2.5"><span class="w-5 h-5 bg-indigo-100 rounded-full flex items-center justify-center flex-shrink-0 mt-0.5"><x-ti name="check" class="w-3 h-3 text-[#4f46e5]" /></span> Resep dengan kalkulasi food cost otomatis</li>
                </ul>
            </div>
        </div>

        {{-- Feature 2: Transaksi --}}
        <div class="flex flex-col md:flex-row-reverse items-center gap-12 mb-24">
            <div class="md:w-1/2">
                <div class="rounded-2xl bg-gradient-to-br from-green-50 to-emerald-100 border border-green-100 p-10 flex flex-col items-center justify-center gap-5 min-h-[300px]">
                    <span class="w-20 h-20 rounded-3xl bg-white shadow-lg flex items-center justify-center"><x-ti name="cash" class="w-10 h-10 text-[#16a34a]" /></span>
                    <div class="flex flex-wrap justify-center gap-2 text-xs font-bold">
                        <span class="px-3 py-1.5 rounded-full bg-white text-green-700 shadow-sm">Split bill</span>
                        <span class="px-3 py-1.5 rounded-full bg-white text-green-700 shadow-sm">QRIS • Tunai • Transfer</span>
                        <span class="px-3 py-1.5 rounded-full bg-white text-green-700 shadow-sm">Service 5%</span>
                    </div>
                </div>
            </div>
            <div class="md:w-1/2">
                <div class="inline-flex items-center gap-2 px-3 py-1.5 bg-green-50 rounded-lg mb-4">
                    <x-ti name="cash" class="w-3.5 h-3.5 text-[#16a34a]" />
                    <span class="text-xs font-bold uppercase tracking-widest text-green-700">Transaksi</span>
                </div>
                <h3 class="text-2xl md:text-3xl font-bold text-gray-900 mb-4">POS Cepat & Akurat</h3>
                <p class="text-gray-600 mb-5 leading-relaxed text-base">Antarmuka kasir dan waiter yang intuitif untuk dine-in, takeaway, delivery, dan QR ordering. Split bill, service charge, dan multi-pembayaran dihitung otomatis.</p>
                <ul class="space-y-3 text-sm text-gray-600">
                    <li class="flex items-start gap-2.5"><span class="w-5 h-5 bg-green-100 rounded-full flex items-center justify-center flex-shrink-0 mt-0.5"><x-ti name="check" class="w-3 h-3 text-[#16a34a]" /></span> Pilih meja di floor plan, tambah item + modifier, kirim ke dapur</li>
                    <li class="flex items-start gap-2.5"><span class="w-5 h-5 bg-green-100 rounded-full flex items-center justify-center flex-shrink-0 mt-0.5"><x-ti name="check" class="w-3 h-3 text-[#16a34a]" /></span> Tamu bisa pesan sendiri via QR + panggil pelayan & minta bill dari HP</li>
                    <li class="flex items-start gap-2.5"><span class="w-5 h-5 bg-green-100 rounded-full flex items-center justify-center flex-shrink-0 mt-0.5"><x-ti name="check" class="w-3 h-3 text-[#16a34a]" /></span> Split bill per item, service charge, dan tip tercatat otomatis</li>
                    <li class="flex items-start gap-2.5"><span class="w-5 h-5 bg-green-100 rounded-full flex items-center justify-center flex-shrink-0 mt-0.5"><x-ti name="check" class="w-3 h-3 text-[#16a34a]" /></span> Status order: Baru → Dimasak → Siap → Disajikan</li>
                    <li class="flex items-start gap-2.5"><span class="w-5 h-5 bg-green-100 rounded-full flex items-center justify-center flex-shrink-0 mt-0.5"><x-ti name="check" class="w-3 h-3 text-[#16a34a]" /></span> Cetak struk dapur (KDS) &amp; struk kasir</li>
                </ul>
            </div>
        </div>

        {{-- Feature 3: Inventori --}}
        <div class="flex flex-col md:flex-row items-center gap-12 mb-24">
            <div class="md:w-1/2">
                <div class="rounded-2xl bg-gradient-to-br from-amber-50 to-orange-100 border border-amber-100 p-10 flex flex-col items-center justify-center gap-5 min-h-[300px]">
                    <span class="w-20 h-20 rounded-3xl bg-white shadow-lg flex items-center justify-center"><x-ti name="bell" class="w-10 h-10 text-[#d97706]" /></span>
                    <div class="flex flex-wrap justify-center gap-2 text-xs font-bold">
                        <span class="px-3 py-1.5 rounded-full bg-white text-amber-700 shadow-sm">Ayam: 12 kg</span>
                        <span class="px-3 py-1.5 rounded-full bg-white text-red-600 shadow-sm">Kentang: menipis!</span>
                        <span class="px-3 py-1.5 rounded-full bg-white text-amber-700 shadow-sm">FIFO • Expired</span>
                    </div>
                </div>
            </div>
            <div class="md:w-1/2">
                <div class="inline-flex items-center gap-2 px-3 py-1.5 bg-amber-50 rounded-lg mb-4">
                    <x-ti name="bell" class="w-3.5 h-3.5 text-[#d97706]" />
                    <span class="text-xs font-bold uppercase tracking-widest text-amber-700">Inventori</span>
                </div>
                <h3 class="text-2xl md:text-3xl font-bold text-gray-900 mb-4">Kontrol Stok Bahan Real-Time</h3>
                <p class="text-gray-600 mb-5 leading-relaxed text-base">Stok bahan selalu akurat: berkurang otomatis setiap masakan terjual, dengan batch FIFO/FEFO dan pelacakan kedaluwarsa. Food waste tercatat lengkap dengan biayanya.</p>
                <ul class="space-y-3 text-sm text-gray-600">
                    <li class="flex items-start gap-2.5"><span class="w-5 h-5 bg-amber-100 rounded-full flex items-center justify-center flex-shrink-0 mt-0.5"><x-ti name="check" class="w-3 h-3 text-[#d97706]" /></span> Stock opname bahan dengan approval workflow</li>
                    <li class="flex items-start gap-2.5"><span class="w-5 h-5 bg-amber-100 rounded-full flex items-center justify-center flex-shrink-0 mt-0.5"><x-ti name="check" class="w-3 h-3 text-[#d97706]" /></span> Batch tracking + FIFO/FEFO dan alert kedaluwarsa</li>
                    <li class="flex items-start gap-2.5"><span class="w-5 h-5 bg-amber-100 rounded-full flex items-center justify-center flex-shrink-0 mt-0.5"><x-ti name="check" class="w-3 h-3 text-[#d97706]" /></span> Transfer stok antar outlet</li>
                    <li class="flex items-start gap-2.5"><span class="w-5 h-5 bg-amber-100 rounded-full flex items-center justify-center flex-shrink-0 mt-0.5"><x-ti name="check" class="w-3 h-3 text-[#d97706]" /></span> Alert stok minimum, overstock, dan food waste</li>
                </ul>
            </div>
        </div>

        {{-- Feature 4: Purchase Orders --}}
        <div class="flex flex-col md:flex-row-reverse items-center gap-12 mb-24">
            <div class="md:w-1/2">
                <div class="rounded-2xl bg-gradient-to-br from-purple-50 to-violet-100 border border-purple-100 p-10 flex flex-col items-center justify-center gap-5 min-h-[300px]">
                    <span class="w-20 h-20 rounded-3xl bg-white shadow-lg flex items-center justify-center"><x-ti name="package" class="w-10 h-10 text-[#7c3aed]" /></span>
                    <div class="flex flex-wrap justify-center gap-2 text-xs font-bold">
                        <span class="px-3 py-1.5 rounded-full bg-white text-purple-700 shadow-sm">PO-2026-0142</span>
                        <span class="px-3 py-1.5 rounded-full bg-white text-purple-700 shadow-sm">Draft → Diterima</span>
                        <span class="px-3 py-1.5 rounded-full bg-white text-purple-700 shadow-sm">Stok +otomatis</span>
                    </div>
                </div>
            </div>
            <div class="md:w-1/2">
                <div class="inline-flex items-center gap-2 px-3 py-1.5 bg-purple-50 rounded-lg mb-4">
                    <x-ti name="package" class="w-3.5 h-3.5 text-[#7c3aed]" />
                    <span class="text-xs font-bold uppercase tracking-widest text-purple-700">Pembelian</span>
                </div>
                <h3 class="text-2xl md:text-3xl font-bold text-gray-900 mb-4">Belanja Bahan Terintegrasi</h3>
                <p class="text-gray-600 mb-5 leading-relaxed text-base">Buat PO ke supplier bahan baku, lacak status dari Draft → Dipesan → Diterima. Stok bahan otomatis bertambah saat PO diterima. Riwayat harga beli per bahan tercatat.</p>
                <ul class="space-y-3 text-sm text-gray-600">
                    <li class="flex items-start gap-2.5"><span class="w-5 h-5 bg-purple-100 rounded-full flex items-center justify-center flex-shrink-0 mt-0.5"><x-ti name="check" class="w-3 h-3 text-[#7c3aed]" /></span> Workflow PO: Draft → Dipesan → Dikirim → Diterima</li>
                    <li class="flex items-start gap-2.5"><span class="w-5 h-5 bg-purple-100 rounded-full flex items-center justify-center flex-shrink-0 mt-0.5"><x-ti name="check" class="w-3 h-3 text-[#7c3aed]" /></span> Stok bahan otomatis bertambah + batch &amp; kedaluwarsa tercatat</li>
                    <li class="flex items-start gap-2.5"><span class="w-5 h-5 bg-purple-100 rounded-full flex items-center justify-center flex-shrink-0 mt-0.5"><x-ti name="check" class="w-3 h-3 text-[#7c3aed]" /></span> Riwayat harga beli per bahan &amp; supplier</li>
                </ul>
            </div>
        </div>

        {{-- Feature 5: Loyalitas --}}
        <div class="flex flex-col md:flex-row items-center gap-12 mb-24">
            <div class="md:w-1/2">
                <div class="rounded-2xl bg-gradient-to-br from-rose-50 to-pink-100 border border-rose-100 p-10 flex flex-col items-center justify-center gap-5 min-h-[300px]">
                    <span class="w-20 h-20 rounded-3xl bg-white shadow-lg flex items-center justify-center"><x-ti name="heart-filled" class="w-10 h-10 text-[#e11d48]" /></span>
                    <div class="flex flex-wrap justify-center gap-2 text-xs font-bold">
                        <span class="px-3 py-1.5 rounded-full bg-white text-rose-700 shadow-sm">+120 poin</span>
                        <span class="px-3 py-1.5 rounded-full bg-white text-rose-700 shadow-sm">Member → VIP</span>
                        <span class="px-3 py-1.5 rounded-full bg-white text-rose-700 shadow-sm">Reward: Es Teh</span>
                    </div>
                </div>
            </div>
            <div class="md:w-1/2">
                <div class="inline-flex items-center gap-2 px-3 py-1.5 bg-rose-50 rounded-lg mb-4">
                    <x-ti name="heart-filled" class="w-3.5 h-3.5 text-[#e11d48]" />
                    <span class="text-xs font-bold uppercase tracking-widest text-rose-700">Loyalitas</span>
                </div>
                <h3 class="text-2xl md:text-3xl font-bold text-gray-900 mb-4">Retensi Pelanggan Otomatis</h3>
                <p class="text-gray-600 mb-5 leading-relaxed text-base">Setiap transaksi menghasilkan poin loyalitas. Pelanggan bisa menukar poin dengan reward. Grup pelanggan auto-upgrade berdasarkan total belanja.</p>
                <ul class="space-y-3 text-sm text-gray-600">
                    <li class="flex items-start gap-2.5"><span class="w-5 h-5 bg-rose-100 rounded-full flex items-center justify-center flex-shrink-0 mt-0.5"><x-ti name="check" class="w-3 h-3 text-[#e11d48]" /></span> Poin otomatis per transaksi</li>
                    <li class="flex items-start gap-2.5"><span class="w-5 h-5 bg-rose-100 rounded-full flex items-center justify-center flex-shrink-0 mt-0.5"><x-ti name="check" class="w-3 h-3 text-[#e11d48]" /></span> Katalog reward dengan harga poin</li>
                    <li class="flex items-start gap-2.5"><span class="w-5 h-5 bg-rose-100 rounded-full flex items-center justify-center flex-shrink-0 mt-0.5"><x-ti name="check" class="w-3 h-3 text-[#e11d48]" /></span> Auto-upgrade: Reguler → Member → VIP</li>
                    <li class="flex items-start gap-2.5"><span class="w-5 h-5 bg-rose-100 rounded-full flex items-center justify-center flex-shrink-0 mt-0.5"><x-ti name="check" class="w-3 h-3 text-[#e11d48]" /></span> Riwayat poin earned & redeemed</li>
                </ul>
            </div>
        </div>

        {{-- Feature 6: Laporan --}}
        <div class="flex flex-col md:flex-row-reverse items-center gap-12">
            <div class="md:w-1/2">
                <div class="rounded-2xl bg-gradient-to-br from-sky-50 to-blue-100 border border-sky-100 p-10 flex flex-col items-center justify-center gap-5 min-h-[300px]">
                    <span class="w-20 h-20 rounded-3xl bg-white shadow-lg flex items-center justify-center"><x-ti name="send" class="w-10 h-10 text-[#0284c7]" /></span>
                    <div class="flex flex-wrap justify-center gap-2 text-xs font-bold">
                        <span class="px-3 py-1.5 rounded-full bg-white text-sky-700 shadow-sm">Omzet Rp 8,4 jt</span>
                        <span class="px-3 py-1.5 rounded-full bg-white text-sky-700 shadow-sm">Top: Nasi Goreng</span>
                        <span class="px-3 py-1.5 rounded-full bg-white text-sky-700 shadow-sm">Export PDF</span>
                    </div>
                </div>
            </div>
            <div class="md:w-1/2">
                <div class="inline-flex items-center gap-2 px-3 py-1.5 bg-sky-50 rounded-lg mb-4">
                    <x-ti name="send" class="w-3.5 h-3.5 text-[#0284c7]" />
                    <span class="text-xs font-bold uppercase tracking-widest text-sky-700">Laporan</span>
                </div>
                <h3 class="text-2xl md:text-3xl font-bold text-gray-900 mb-4">Laporan Resto & Food Cost</h3>
                <p class="text-gray-600 mb-5 leading-relaxed text-base">Penjualan per channel (dine-in, takeaway, delivery, QR), menu terlaris, jam tersibuk, dan food cost. Export PDF & Excel. Filter per outlet dan rentang tanggal.</p>
                <ul class="space-y-3 text-sm text-gray-600">
                    <li class="flex items-start gap-2.5"><span class="w-5 h-5 bg-sky-100 rounded-full flex items-center justify-center flex-shrink-0 mt-0.5"><x-ti name="check" class="w-3 h-3 text-[#0284c7]" /></span> Chart penjualan harian/mingguan/bulanan per channel</li>
                    <li class="flex items-start gap-2.5"><span class="w-5 h-5 bg-sky-100 rounded-full flex items-center justify-center flex-shrink-0 mt-0.5"><x-ti name="check" class="w-3 h-3 text-[#0284c7]" /></span> Top menu by quantity & revenue + food cost</li>
                    <li class="flex items-start gap-2.5"><span class="w-5 h-5 bg-sky-100 rounded-full flex items-center justify-center flex-shrink-0 mt-0.5"><x-ti name="check" class="w-3 h-3 text-[#0284c7]" /></span> Laporan stok bahan: menipis, kedaluwarsa, akurasi opname</li>
                    <li class="flex items-start gap-2.5"><span class="w-5 h-5 bg-sky-100 rounded-full flex items-center justify-center flex-shrink-0 mt-0.5"><x-ti name="check" class="w-3 h-3 text-[#0284c7]" /></span> Export PDF & Excel</li>
                </ul>
            </div>
        </div>
    </div>
</section>

{{-- PERCAYA KAMI — Stats Counter --}}
@if($showStats)
<section class="py-20 text-white relative overflow-hidden" style="background: linear-gradient(135deg, #1d4ed8 0%, #2563eb 55%, #3b82f6 100%);">
    <div class="absolute inset-0 opacity-10">
        <div class="absolute top-1/4 left-1/4 w-96 h-96 bg-white rounded-full blur-3xl"></div>
        <div class="absolute bottom-1/4 right-1/4 w-96 h-96 bg-purple-400 rounded-full blur-3xl"></div>
    </div>
    <div class="max-w-6xl mx-auto px-4 relative">
        <h2 class="text-center text-3xl md:text-4xl font-extrabold mb-4">Percaya Kami</h2>
        <p class="text-center text-indigo-200 max-w-xl mx-auto mb-14 text-lg">Dibangun untuk skala resto — ribuan transaksi, real-time, tanpa hambatan.</p>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-8 text-center">
            <div class="glass rounded-2xl p-8 backdrop-blur-xl card-hover">
                <div class="text-4xl md:text-5xl font-extrabold text-white mb-2"><span class="counter" data-target="{{ $stat1 }}">0</span>+</div>
                <div class="text-indigo-200 text-sm font-medium">Transaksi per Hari</div>
            </div>
            <div class="glass rounded-2xl p-8 backdrop-blur-xl card-hover">
                <div class="text-4xl md:text-5xl font-extrabold text-white mb-2"><span class="counter" data-target="{{ $stat2 }}">0</span>+</div>
                <div class="text-indigo-200 text-sm font-medium">Outlet Terhubung</div>
            </div>
            <div class="glass rounded-2xl p-8 backdrop-blur-xl card-hover">
                <div class="text-4xl md:text-5xl font-extrabold text-white mb-2"><span class="counter" data-target="{{ $stat3 }}" data-suffix="k">0</span>+</div>
                <div class="text-indigo-200 text-sm font-medium">Menu Terkelola</div>
            </div>
            <div class="glass rounded-2xl p-8 backdrop-blur-xl card-hover">
                <div class="text-4xl md:text-5xl font-extrabold text-white mb-2"><span class="counter" data-target="{{ $stat4 }}">0</span>.<span class="text-2xl">9</span>%</div>
                <div class="text-indigo-200 text-sm font-medium">Server Uptime</div>
            </div>
        </div>
    </div>
</section>
@endif

{{-- APA KATA MEREKA — Testimonials (mockup) --}}
@if($showTestimonials)
<section class="py-24 bg-white">
    <div class="max-w-6xl mx-auto px-4">
        <div class="text-center mb-12">
            <span class="inline-block px-4 py-1.5 bg-blue-50 text-[#2563eb] text-xs font-bold rounded-full mb-4">Apa Kata Mereka</span>
        </div>
        <div class="grid lg:grid-cols-2 gap-6 items-stretch">
            <div class="bg-slate-50 rounded-3xl p-8 md:p-10 border border-slate-100 relative card-hover">
                <div class="text-6xl text-[#2563eb] font-serif leading-none mb-2">&ldquo;</div>
                <p class="text-lg md:text-xl text-slate-800 leading-relaxed mb-8">POS Resto sangat membantu operasional restoran kami. Fitur lengkap, mudah digunakan dan support-nya responsif.</p>
                <div class="flex items-center gap-3">
                    <div class="w-12 h-12 bg-indigo-100 rounded-full flex items-center justify-center font-bold text-indigo-600">BS</div>
                    <div>
                        <div class="font-bold text-slate-900 text-sm">Budi Santoso</div>
                        <div class="text-xs text-slate-500">Pemilik Restoran Sari Rasa</div>
                    </div>
                </div>
                <div class="flex gap-1.5 mt-6">
                    <span class="w-6 h-2 rounded-full bg-[#2563eb]"></span>
                    <span class="w-2 h-2 rounded-full bg-slate-300"></span>
                    <span class="w-2 h-2 rounded-full bg-slate-300"></span>
                </div>
            </div>
            <div class="grid grid-cols-3 gap-4">
                <div class="bg-white rounded-3xl p-6 border border-slate-100 shadow-sm card-hover text-center flex flex-col items-center justify-center gap-2">
                    <x-ti name="bolt" class="w-8 h-8 text-[#2563eb]" />
                    <div class="font-bold text-slate-900 text-sm leading-snug">Implementasi Super Cepat</div>
                </div>
                <div class="bg-white rounded-3xl p-6 border border-slate-100 shadow-sm card-hover text-center flex flex-col items-center justify-center gap-2">
                    <x-ti name="lifebuoy" class="w-8 h-8 text-[#2563eb]" />
                    <div class="font-bold text-slate-900 text-sm leading-snug">Dukungan Profesional</div>
                </div>
                <div class="bg-white rounded-3xl p-6 border border-slate-100 shadow-sm card-hover text-center flex flex-col items-center justify-center gap-2">
                    <x-ti name="refresh" class="w-8 h-8 text-[#2563eb]" />
                    <div class="font-bold text-slate-900 text-sm leading-snug">Update Berkala</div>
                </div>
            </div>
        </div>
    </div>
</section>
@endif

{{-- DILIPUT OLEH -- Press Coverage --}}
@if($showPress)
<section class="py-20 bg-gray-50">
    <div class="max-w-6xl mx-auto px-4">
        <h2 class="text-center text-3xl md:text-4xl font-extrabold text-gray-900 mb-4">Diliput Oleh</h2>
        <p class="text-center text-gray-500 max-w-xl mx-auto mb-14 text-lg">Kami bangga POS Resto diliput oleh media teknologi terkemuka di Indonesia.</p>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-6">
            <div class="bg-white rounded-2xl p-8 text-center card-hover border border-gray-100 flex flex-col items-center justify-center gap-3">
                <div class="text-2xl font-extrabold text-red-600 tracking-tight">Daily<span class="text-gray-900">Social</span>.id</div>
                <p class="text-xs text-gray-500">"Sistem POS buatan lokal yang layak diperhitungkan"</p>
                <span class="text-xs text-gray-400 italic">&mdash; 12 Maret 2025</span>
            </div>
            <div class="bg-white rounded-2xl p-8 text-center card-hover border border-gray-100 flex flex-col items-center justify-center gap-3">
                <div class="text-2xl font-extrabold text-gray-900 tracking-tight">Tech<span class="text-blue-600">In</span>Asia</div>
                <p class="text-xs text-gray-500">"Startup POS lokal yang membawa revolusi resto UMKM"</p>
                <span class="text-xs text-gray-400 italic">&mdash; 28 Januari 2025</span>
            </div>
            <div class="bg-white rounded-2xl p-8 text-center card-hover border border-gray-100 flex flex-col items-center justify-center gap-3">
                <div class="text-2xl font-extrabold text-red-700 tracking-tight">Deal<span class="text-gray-900">Street</span>Asia</div>
                <p class="text-xs text-gray-500">"Solusi digital untuk warung makan dan restoran di seluruh Indonesia"</p>
                <span class="text-xs text-gray-400 italic">&mdash; 5 November 2024</span>
            </div>
            <div class="bg-white rounded-2xl p-8 text-center card-hover border border-gray-100 flex flex-col items-center justify-center gap-3">
                <div class="text-2xl font-extrabold text-yellow-600 tracking-tight">Hybrid<span class="text-gray-900">.co.id</span></div>
                <p class="text-xs text-gray-500">"POS gratis dengan fitur premium &mdash; apakah mungkin?"</p>
                <span class="text-xs text-gray-400 italic">&mdash; 19 September 2024</span>
            </div>
        </div>
    </div>
</section>
@endif

{{-- PERTANYAAN UMUM -- FAQ --}}
@if($showFaq)
<section id="faq" class="py-24 bg-white">
    <div class="max-w-3xl mx-auto px-4">
        <h2 class="text-center text-3xl md:text-4xl font-extrabold text-gray-900 mb-4">Pertanyaan Umum</h2>
        <p class="text-center text-gray-500 max-w-xl mx-auto mb-14 text-lg">Hal-hal yang sering ditanyakan tentang POS Resto.</p>
        <div class="space-y-4">
            <div class="border border-gray-200 rounded-2xl overflow-hidden card-hover">
                <button class="faq-toggle w-full flex items-center justify-between p-6 text-left font-semibold text-gray-900 hover:bg-gray-50 transition-colors" onclick="var a=this.nextElementSibling;var open=a.classList.contains('open');a.classList.toggle('open');a.style.maxHeight=open?'0px':a.scrollHeight+'px';this.querySelector('svg').style.transform=open?'rotate(0deg)':'rotate(180deg)'">
                    <span>Apa bedanya POS Resto dengan aplikasi kasir lainnya?</span>
                    <x-ti name="chevron-down" class="w-5 h-5 transition-transform duration-300 flex-shrink-0" />
                </button>
                <div class="faq-answer px-6"><p class="text-gray-600 text-sm pb-6 leading-relaxed">POS Resto adalah sistem yang dibangun khusus untuk restoran Indonesia dengan fokus pada manajemen meja, dapur (KDS), QR ordering, resep dan food cost, serta laporan resto. Berbeda dengan aplikasi kasir pada umumnya yang hanya mencatat transaksi, POS Resto mengelola seluruh operasional resto &mdash; dari order meja, tiket dapur, stok bahan baku, pembelian ke supplier, hingga analisis menu dan laporan keuangan.</p></div>
            </div>
            <div class="border border-gray-200 rounded-2xl overflow-hidden card-hover">
                <button class="faq-toggle w-full flex items-center justify-between p-6 text-left font-semibold text-gray-900 hover:bg-gray-50 transition-colors" onclick="var a=this.nextElementSibling;var open=a.classList.contains('open');a.classList.toggle('open');a.style.maxHeight=open?'0px':a.scrollHeight+'px';this.querySelector('svg').style.transform=open?'rotate(0deg)':'rotate(180deg)'">
                    <span>Apakah POS Resto bisa digunakan untuk banyak outlet?</span>
                    <x-ti name="chevron-down" class="w-5 h-5 transition-transform duration-300 flex-shrink-0" />
                </button>
                <div class="faq-answer px-6"><p class="text-gray-600 text-sm pb-6 leading-relaxed">Ya, POS Resto dirancang untuk multi-outlet. Setiap outlet memiliki data meja, stok bahan, transaksi, dan laporan yang terpisah namun bisa dipantau dari satu dashboard pusat. Transfer stok bahan antar outlet juga didukung. Paket Growth mendukung hingga 5 outlet, dan paket Enterprise unlimited.</p></div>
            </div>
            <div class="border border-gray-200 rounded-2xl overflow-hidden card-hover">
                <button class="faq-toggle w-full flex items-center justify-between p-6 text-left font-semibold text-gray-900 hover:bg-gray-50 transition-colors" onclick="var a=this.nextElementSibling;var open=a.classList.contains('open');a.classList.toggle('open');a.style.maxHeight=open?'0px':a.scrollHeight+'px';this.querySelector('svg').style.transform=open?'rotate(0deg)':'rotate(180deg)'">
                    <span>Metode pembayaran apa saja yang didukung?</span>
                    <x-ti name="chevron-down" class="w-5 h-5 transition-transform duration-300 flex-shrink-0" />
                </button>
                <div class="faq-answer px-6"><p class="text-gray-600 text-sm pb-6 leading-relaxed">POS Resto mendukung multi-pembayaran dalam satu transaksi: Tunai, Debit/Kartu, QR, dan Transfer Bank, plus split bill dan service charge otomatis. Anda juga bisa menambah metode pembayaran kustom seperti voucher atau kredit toko. Sistem akan otomatis menghitung total, diskon, pajak, service charge, dan kembalian.</p></div>
            </div>
            <div class="border border-gray-200 rounded-2xl overflow-hidden card-hover">
                <button class="faq-toggle w-full flex items-center justify-between p-6 text-left font-semibold text-gray-900 hover:bg-gray-50 transition-colors" onclick="var a=this.nextElementSibling;var open=a.classList.contains('open');a.classList.toggle('open');a.style.maxHeight=open?'0px':a.scrollHeight+'px';this.querySelector('svg').style.transform=open?'rotate(0deg)':'rotate(180deg)'">
                    <span>Apakah data saya aman? Bagaimana backup datanya?</span>
                    <x-ti name="chevron-down" class="w-5 h-5 transition-transform duration-300 flex-shrink-0" />
                </button>
                <div class="faq-answer px-6"><p class="text-gray-600 text-sm pb-6 leading-relaxed">Keamanan data adalah prioritas kami. POS Resto menggunakan Laravel dengan enkripsi data, audit trail untuk setiap perubahan, dan role-based access control. Backup database bisa dijadwalkan harian otomatis. Untuk deployment on-premise, data 100% di server Anda sendiri.</p></div>
            </div>
            <div class="border border-gray-200 rounded-2xl overflow-hidden card-hover">
                <button class="faq-toggle w-full flex items-center justify-between p-6 text-left font-semibold text-gray-900 hover:bg-gray-50 transition-colors" onclick="var a=this.nextElementSibling;var open=a.classList.contains('open');a.classList.toggle('open');a.style.maxHeight=open?'0px':a.scrollHeight+'px';this.querySelector('svg').style.transform=open?'rotate(0deg)':'rotate(180deg)'">
                    <span>Apakah ada aplikasi mobile untuk kasir?</span>
                    <x-ti name="chevron-down" class="w-5 h-5 transition-transform duration-300 flex-shrink-0" />
                </button>
                <div class="faq-answer px-6"><p class="text-gray-600 text-sm pb-6 leading-relaxed">Ya, POS Resto memiliki aplikasi mobile Android (APK) yang dibangun dengan Flutter. Aplikasi ini bisa digunakan untuk order waiter dari HP/tablet, pantau tiket dapur (KDS), cek stok bahan cepat, dan kelola meja. Cocok untuk resto yang ingin operasional tanpa banyak perangkat kasir.</p></div>
            </div>
        </div>
    </div>
</section>
@endif

{{-- DEMO ACCOUNTS --}}
@if(\App\Support\DemoMode::enabled())
<section id="demo" class="py-24 bg-white">
    <div class="max-w-4xl mx-auto px-4">
        <h2 class="text-center text-3xl md:text-4xl font-extrabold text-gray-900 mb-4">Coba Langsung &mdash; Akun Demo</h2>
        <p class="text-center text-gray-500 max-w-2xl mx-auto mb-12 text-lg">Login ke panel admin dan eksplor semua fitur. Data demo siap untuk dicoba.</p>
        <div class="overflow-x-auto rounded-2xl border border-gray-100 shadow-lg">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-indigo-50">
                        <th class="py-4 px-5 text-xs font-bold uppercase tracking-wider text-indigo-700">Role</th>
                        <th class="py-4 px-5 text-xs font-bold uppercase tracking-wider text-indigo-700">Email</th>
                        <th class="py-4 px-5 text-xs font-bold uppercase tracking-wider text-indigo-700">Password</th>
                        <th class="py-4 px-5 text-xs font-bold uppercase tracking-wider text-indigo-700">Cakupan</th>
                    </tr>
                </thead>
                <tbody class="text-sm">
                    <tr class="border-b border-gray-100 hover:bg-indigo-50/50 transition-colors">
                        <td class="py-4 px-5 font-semibold"><span class="bg-indigo-100 text-indigo-700 px-3 py-1 rounded-lg text-xs font-bold">Owner</span></td>
                        <td class="py-4 px-5 font-mono text-gray-700">owner@pos-retail.test</td>
                        <td class="py-4 px-5 font-mono text-gray-700">password</td>
                        <td class="py-4 px-5 text-gray-500">Akses penuh &mdash; semua outlet, laporan, pengaturan sistem</td>
                    </tr>
                    <tr class="hover:bg-indigo-50/50 transition-colors">
                        <td class="py-4 px-5 font-semibold"><span class="bg-green-100 text-green-700 px-3 py-1 rounded-lg text-xs font-bold">Admin</span></td>
                        <td class="py-4 px-5 font-mono text-gray-700">admin@pos-retail.test</td>
                        <td class="py-4 px-5 font-mono text-gray-700">password</td>
                        <td class="py-4 px-5 text-gray-500">Kelola data master, transaksi, inventori, laporan</td>
                    </tr>
                    <tr class="border-b border-gray-100 hover:bg-indigo-50/50 transition-colors">
                        <td class="py-4 px-5 font-semibold"><span class="bg-blue-100 text-blue-700 px-3 py-1 rounded-lg text-xs font-bold">Manager</span></td>
                        <td class="py-4 px-5 font-mono text-gray-700">manager@pos-retail.test</td>
                        <td class="py-4 px-5 font-mono text-gray-700">password</td>
                        <td class="py-4 px-5 text-gray-500">Kelola data master, laporan, approval transaksi, tim</td>
                    </tr>
                    <tr class="border-b border-gray-100 hover:bg-indigo-50/50 transition-colors">
                        <td class="py-4 px-5 font-semibold"><span class="bg-orange-100 text-orange-700 px-3 py-1 rounded-lg text-xs font-bold">Kasir</span></td>
                        <td class="py-4 px-5 font-mono text-gray-700">kasir@pos-retail.test</td>
                        <td class="py-4 px-5 font-mono text-gray-700">password</td>
                        <td class="py-4 px-5 text-gray-500">Transaksi penjualan dine-in/takeaway/delivery, cetak struk</td>
                    </tr>
                    <tr class="hover:bg-indigo-50/50 transition-colors">
                        <td class="py-4 px-5 font-semibold"><span class="bg-purple-100 text-purple-700 px-3 py-1 rounded-lg text-xs font-bold">Gudang</span></td>
                        <td class="py-4 px-5 font-mono text-gray-700">gudang@pos-retail.test</td>
                        <td class="py-4 px-5 font-mono text-gray-700">password</td>
                        <td class="py-4 px-5 text-gray-500">Kelola stok bahan, stock opname, PO, transfer stok</td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div class="text-center mt-10">
            <a href="/login" class="inline-flex items-center gap-2 px-8 py-3.5 btn-primary text-white rounded-xl font-bold text-lg">
                Login ke Admin Panel
                <x-ti name="arrow-right" class="w-5 h-5" />
            </a>
        </div>
    </div>
</section>
@endif

{{-- PRICING --}}
@if($showPricing)
<section id="harga" class="py-24 bg-gray-50">
    <div class="max-w-5xl mx-auto px-4">
        <h2 class="text-center text-3xl md:text-4xl font-extrabold text-gray-900 mb-4">Harga yang Transparan</h2>
        <p class="text-center text-gray-500 max-w-2xl mx-auto mb-16 text-lg">Pilih paket yang sesuai dengan skala bisnis Anda. Upgrade kapan saja.</p>
        <div class="grid md:grid-cols-3 gap-8">
            <div class="bg-white rounded-2xl p-8 shadow-sm border border-gray-100 card-hover flex flex-col">
                <h3 class="font-bold text-xl text-gray-900 mb-2">Starter</h3>
                <p class="text-gray-500 text-sm mb-6">Untuk warung makan kecil dengan 1 outlet</p>
                <div class="mb-6"><span class="text-4xl font-extrabold text-gray-900">Rp 0</span><span class="text-gray-500 text-sm">/bulan</span></div>
                <ul class="space-y-3 text-sm text-gray-600 mb-8 flex-1">
                    <li class="flex items-start gap-2"><span class="text-green-500 mt-1 flex-shrink-0"><x-ti name="check" class="w-3.5 h-3.5" /></span> 1 Outlet</li>
                    <li class="flex items-start gap-2"><span class="text-green-500 mt-1 flex-shrink-0"><x-ti name="check" class="w-3.5 h-3.5" /></span> 3 User</li>
                    <li class="flex items-start gap-2"><span class="text-green-500 mt-1 flex-shrink-0"><x-ti name="check" class="w-3.5 h-3.5" /></span> 500 Menu</li>
                    <li class="flex items-start gap-2"><span class="text-green-500 mt-1 flex-shrink-0"><x-ti name="check" class="w-3.5 h-3.5" /></span> Transaksi Unlimited</li>
                    <li class="flex items-start gap-2"><span class="text-green-500 mt-1 flex-shrink-0"><x-ti name="check" class="w-3.5 h-3.5" /></span> Laporan Dasar</li>
                    <li class="flex items-start gap-2 text-gray-300"><span class="mt-1 flex-shrink-0"><x-ti name="check" class="w-3.5 h-3.5" /></span> Loyalitas Poin + QR Ordering</li>
                    <li class="flex items-start gap-2 text-gray-300"><span class="mt-1 flex-shrink-0"><x-ti name="check" class="w-3.5 h-3.5" /></span> Multi-outlet</li>
                </ul>
                <a href="/docs" class="block text-center px-6 py-3 border-2 border-gray-200 text-gray-700 rounded-xl font-semibold hover:border-indigo-300 hover:text-indigo-600 transition-all">Mulai Gratis</a>
            </div>
            <div class="bg-white rounded-2xl p-8 shadow-xl border-2 border-indigo-500 card-hover pricing-popular flex flex-col" style="transform: scale(1.03);">
                <h3 class="font-bold text-xl text-gray-900 mb-2">Growth</h3>
                <p class="text-gray-500 text-sm mb-6">Untuk restoran & kafe berkembang dengan multi-outlet</p>
                <div class="mb-6"><span class="text-4xl font-extrabold text-gray-900">Rp 299K</span><span class="text-gray-500 text-sm">/bulan</span></div>
                <ul class="space-y-3 text-sm text-gray-600 mb-8 flex-1">
                    <li class="flex items-start gap-2"><span class="text-green-500 mt-1 flex-shrink-0"><x-ti name="check" class="w-3.5 h-3.5" /></span> 5 Outlet</li>
                    <li class="flex items-start gap-2"><span class="text-green-500 mt-1 flex-shrink-0"><x-ti name="check" class="w-3.5 h-3.5" /></span> 10 User</li>
                    <li class="flex items-start gap-2"><span class="text-green-500 mt-1 flex-shrink-0"><x-ti name="check" class="w-3.5 h-3.5" /></span> 5.000 Menu & Bahan Baku</li>
                    <li class="flex items-start gap-2"><span class="text-green-500 mt-1 flex-shrink-0"><x-ti name="check" class="w-3.5 h-3.5" /></span> Laporan & Chart Interaktif</li>
                    <li class="flex items-start gap-2"><span class="text-green-500 mt-1 flex-shrink-0"><x-ti name="check" class="w-3.5 h-3.5" /></span> Loyalitas Poin + QR Ordering</li>
                    <li class="flex items-start gap-2"><span class="text-green-500 mt-1 flex-shrink-0"><x-ti name="check" class="w-3.5 h-3.5" /></span> Multi-outlet</li>
                    <li class="flex items-start gap-2"><span class="text-green-500 mt-1 flex-shrink-0"><x-ti name="check" class="w-3.5 h-3.5" /></span> Export PDF & Excel</li>
                </ul>
                <a href="/docs" class="block text-center px-6 py-3 btn-primary text-white rounded-full font-semibold">Coba 14 Hari Gratis</a>
            </div>
            <div class="bg-white rounded-2xl p-8 shadow-sm border border-gray-100 card-hover flex flex-col">
                <h3 class="font-bold text-xl text-gray-900 mb-2">Enterprise</h3>
                <p class="text-gray-500 text-sm mb-6">Untuk jaringan restoran besar</p>
                <div class="mb-6"><span class="text-4xl font-extrabold text-gray-900">Custom</span></div>
                <ul class="space-y-3 text-sm text-gray-600 mb-8 flex-1">
                    <li class="flex items-start gap-2"><span class="text-green-500 mt-1 flex-shrink-0"><x-ti name="check" class="w-3.5 h-3.5" /></span> Outlet Unlimited</li>
                    <li class="flex items-start gap-2"><span class="text-green-500 mt-1 flex-shrink-0"><x-ti name="check" class="w-3.5 h-3.5" /></span> User Unlimited</li>
                    <li class="flex items-start gap-2"><span class="text-green-500 mt-1 flex-shrink-0"><x-ti name="check" class="w-3.5 h-3.5" /></span> Semua Fitur Growth</li>
                    <li class="flex items-start gap-2"><span class="text-green-500 mt-1 flex-shrink-0"><x-ti name="check" class="w-3.5 h-3.5" /></span> API Access</li>
                    <li class="flex items-start gap-2"><span class="text-green-500 mt-1 flex-shrink-0"><x-ti name="check" class="w-3.5 h-3.5" /></span> Whitelabel / Rebrand</li>
                    <li class="flex items-start gap-2"><span class="text-green-500 mt-1 flex-shrink-0"><x-ti name="check" class="w-3.5 h-3.5" /></span> Priority Support</li>
                    <li class="flex items-start gap-2"><span class="text-green-500 mt-1 flex-shrink-0"><x-ti name="check" class="w-3.5 h-3.5" /></span> Custom Development</li>
                </ul>
                <a href="/docs" class="block text-center px-6 py-3 border-2 border-gray-200 text-gray-700 rounded-xl font-semibold hover:border-indigo-300 hover:text-indigo-600 transition-all">Hubungi Kami</a>
            </div>
        </div>
    </div>
</section>
@endif

{{-- FINAL CTA (mockup): banner biru --}}
<section class="py-16 bg-white">
    <div class="max-w-6xl mx-auto px-4">
        <div class="rounded-3xl bg-gradient-to-r from-[#1d4ed8] to-[#3b82f6] px-8 py-10 md:px-12 md:py-12 flex flex-col md:flex-row items-center gap-6 shadow-xl shadow-blue-600/25">
            <span class="w-14 h-14 shrink-0 rounded-2xl bg-white/15 text-white flex items-center justify-center"><x-ti name="rocket" class="w-7 h-7" /></span>
            <div class="flex-1 text-center md:text-left">
                <h2 class="text-xl md:text-2xl font-extrabold text-white leading-snug">Mulai Transformasi Bisnis Restoran Anda Sekarang!</h2>
                <p class="text-blue-100 text-sm mt-1">Tingkatkan efisiensi, berikan pelayanan terbaik, dan tingkatkan keuntungan bisnis Anda.</p>
            </div>
            <a href="{{ $showPricing ? '#harga' : '/login' }}" class="shrink-0 px-8 py-3.5 rounded-full bg-white text-[#1d4ed8] font-bold text-sm hover:bg-blue-50 transition shadow-lg inline-flex items-center gap-2">Mulai Sekarang <span aria-hidden="true">→</span></a>
        </div>
    </div>
</section>

{{-- FOOTER (mockup): satu baris --}}
<footer class="bg-white border-t border-slate-100 py-6">
    <div class="max-w-6xl mx-auto px-4 flex flex-col lg:flex-row items-center gap-4">
        <a href="/" class="flex items-center gap-2 shrink-0">
            <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-[#2563eb] text-white">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M7 2v20"/><path d="M4 2v6a3 3 0 0 0 3 3V2"/><path d="M4 2h3"/><path d="M17 2c-1.5 2-2 4-2 6 0 2.5 1 4 2 4v10"/><path d="M17 12h3a3 3 0 0 1 0 6h-3z"/><path d="M17 2v20"/></svg>
            </span>
            <span class="text-lg font-extrabold tracking-tight text-slate-900">POS <span class="text-[#2563eb]">Resto</span></span>
        </a>
        <nav class="flex flex-wrap items-center justify-center gap-x-6 gap-y-2 text-sm font-semibold text-slate-600">
            <a href="/" class="hover:text-[#2563eb]">Beranda</a>
            <a href="#fitur" class="hover:text-[#2563eb]">Fitur</a>
            <a href="#solusi" class="hover:text-[#2563eb]">Solusi</a>
            <a href="/docs" class="hover:text-[#2563eb]">Panduan</a>
            @if($showFaq)<a href="#faq" class="hover:text-[#2563eb]">FAQ</a>@endif
            <a href="/contact" class="hover:text-[#2563eb]">Kontak</a>
        </nav>
        <div class="flex items-center gap-2 lg:ml-auto">
            @foreach($socialLinks as $soc)
                <a href="{{ $soc['url'] }}" target="_blank" rel="noopener" class="w-8 h-8 rounded-full border border-slate-200 flex items-center justify-center text-slate-500 hover:border-[#2563eb] hover:text-[#2563eb] transition" title="{{ $soc['label'] }}">
                    <x-ti :name="$socialIcon($soc['label'] ?? '')" class="w-4 h-4" />
                </a>
            @endforeach
        </div>
        <p class="text-xs text-slate-400 lg:border-l lg:border-slate-200 lg:pl-4">&copy; {{ date('Y') }} {{ $appName }}. All rights reserved.</p>
    </div>
</footer>

@include('components.purchase-cta')

{{-- SCRIPTS --}}
<script>
(function() {
    // Particle effect in hero
    var container = document.getElementById('particles');
    if (container) {
        var colors = ['#6366f1', '#818cf8', '#a5b4fc', '#c7d2fe', '#e0e7ff', '#a78bfa'];
        for (var i = 0; i < 30; i++) {
            var p = document.createElement('div');
            p.className = 'particle';
            var size = Math.random() * 4 + 1;
            p.style.width = size + 'px';
            p.style.height = size + 'px';
            p.style.left = Math.random() * 100 + '%';
            p.style.top = Math.random() * 100 + '%';
            p.style.backgroundColor = colors[Math.floor(Math.random() * colors.length)];
            p.style.animationDuration = (Math.random() * 10 + 8) + 's';
            p.style.animationDelay = (Math.random() * 5) + 's';
            container.appendChild(p);
        }
    }

    // Counter animation on scroll
    var counters = document.querySelectorAll('.counter');
    var counted = {};
    var observer = new IntersectionObserver(function(entries) {
        entries.forEach(function(entry) {
            if (entry.isIntersecting && !counted[entry.target.dataset.target]) {
                counted[entry.target.dataset.target] = true;
                var el = entry.target;
                var target = parseInt(el.dataset.target);
                var duration = 1500;
                var step = target / (duration / 16);
                var current = 0;
                var timer = setInterval(function() {
                    current += step;
                    if (current >= target) {
                        current = target;
                        clearInterval(timer);
                    }
                    el.textContent = Math.floor(current) + (el.dataset.suffix || '');
                }, 16);
            }
        });
    }, { threshold: 0.5 });

    counters.forEach(function(c) { observer.observe(c); });

    // Initial trigger for visible counters
    setTimeout(function() {
        counters.forEach(function(c) {
            var rect = c.getBoundingClientRect();
            if (rect.top < window.innerHeight && rect.bottom > 0 && !counted[c.dataset.target]) {
                counted[c.dataset.target] = true;
                var target = parseInt(c.dataset.target);
                var duration = 1500;
                var step = target / (duration / 16);
                var current = 0;
                var timer = setInterval(function() {
                    current += step;
                    if (current >= target) {
                        current = target;
                        clearInterval(timer);
                    }
                    c.textContent = Math.floor(current) + (c.dataset.suffix || '');
                }, 16);
            }
        });
    }, 500);
})();
</script>
<script>
    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.register('/sw.js').catch(function(err) {
            console.log('PWA Service Worker failed:', err);
        });
    }
</script>

</body>
</html>
