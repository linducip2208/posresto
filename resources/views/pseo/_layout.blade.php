<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light">
    <meta name="theme-color" content="#0B1220">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <title>{{ $seoMeta['title'] }}</title>
    <meta name="description" content="{{ $seoMeta['description'] }}">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="{{ $seoMeta['canonical'] }}">
    <meta property="og:title" content="{{ $seoMeta['title'] }}">
    <meta property="og:description" content="{{ $seoMeta['description'] }}">
    <meta property="og:url" content="{{ $seoMeta['canonical'] }}">
    <meta property="og:type" content="website">
    <meta property="og:image" content="{{ config('app.url') }}/brand/logo-posresto.png">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $seoMeta['title'] }}">
    <meta name="twitter:description" content="{{ $seoMeta['description'] }}">
    <meta name="twitter:image" content="{{ config('app.url') }}/brand/logo-posresto.png">
    @fonts
    @vite('resources/css/portal.css')
</head>
<body class="font-sans bg-ink-50 text-ink-600 antialiased">
    <nav class="pf-nav">
        <div class="pf-shell">
            <div class="pf-nav-inner !min-h-[64px]">
                <a href="/" class="pf-brand">
                    <span class="pf-brand-mark"><x-ti name="building-store" class="w-[18px] h-[18px]" /></span>
                    <span>{{ \App\Services\BrandService::name() }}</span>
                </a>
                <div class="pf-nav-links hidden sm:flex">
                    <a href="/">Beranda</a>
                    <a href="/blog">Blog</a>
                    <a href="/docs">Dokumentasi</a>
                    <a href="/sitemap">Sitemap</a>
                </div>
                <a href="/login" class="pf-btn pf-btn-primary pf-btn-sm">Masuk</a>
            </div>
        </div>
    </nav>
    <main class="pf-shell py-10 sm:py-14">
        @yield('content')
    </main>
    <footer class="pf-footer mt-8">
        <div class="pf-shell py-8 flex flex-col sm:flex-row items-center justify-between gap-3 text-sm">
            <span>&copy; {{ date('Y') }} {{ \App\Services\BrandService::name() }}. Semua harga dapat berubah sewaktu-waktu.</span>
            <span class="flex items-center gap-5 text-ink-500">
                <a href="/privacy" class="hover:text-brand-600">Privasi</a>
                <a href="/terms" class="hover:text-brand-600">Ketentuan</a>
                <a href="/contact" class="hover:text-brand-600">Kontak</a>
            </span>
        </div>
    </footer>
</body>
</html>
