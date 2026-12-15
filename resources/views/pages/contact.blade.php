<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light">
    <meta name="theme-color" content="#0B1220">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <title>Kontak — {{ \App\Services\BrandService::name() }}</title>
    <meta name="description" content="Hubungi kami untuk informasi lebih lanjut tentang aplikasi POS Resto.">
    <link rel="canonical" href="{{ config('app.url') }}/contact">
    <meta property="og:title" content="Kontak — {{ \App\Services\BrandService::name() }}">
    <meta property="og:description" content="Hubungi kami untuk informasi lebih lanjut tentang aplikasi POS Resto.">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ config('app.url') }}/contact">
    <meta property="og:image" content="{{ config('app.url') }}/brand/logo-posresto.png">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="Kontak — {{ \App\Services\BrandService::name() }}">
    <meta name="twitter:description" content="Hubungi kami untuk informasi lebih lanjut tentang aplikasi POS Resto.">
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
                    <a href="{{ route('contact') }}" class="is-active">Kontak</a>
                </div>
                <a href="{{ route('login') }}" class="pf-btn pf-btn-primary pf-btn-sm">Masuk</a>
            </div>
        </div>
    </nav>

    <section class="pf-public-hero py-14 sm:py-20">
        <div class="pf-shell max-w-3xl text-center">
            <div class="text-[11px] font-bold uppercase tracking-[0.16em] text-white/50">Kontak</div>
            <h1 class="pf-title text-white text-4xl sm:text-5xl mt-3">Ada yang bisa kami bantu?</h1>
            <p class="text-white/60 text-base sm:text-lg mt-4 max-w-xl mx-auto">Pertanyaan fitur, demo, atau pembelian source code. Kami siap membantu.</p>
        </div>
    </section>

    <div class="pf-shell max-w-4xl py-12 sm:py-16">
        <div class="grid md:grid-cols-2 gap-5">
            <a href="https://wa.me/{{ \App\Services\BrandService::get('whatsapp') }}" target="_blank" rel="noopener" class="pf-card p-7 hover:border-brand-200 transition group">
                <span class="inline-flex items-center justify-center w-11 h-11 rounded-[13px] bg-emerald-50 text-emerald-600"><x-ti name="brand-whatsapp" class="w-6 h-6" /></span>
                <h2 class="pf-title text-xl mt-5">WhatsApp</h2>
                <p class="mt-2 text-sm text-ink-400 leading-relaxed">Respon cepat via WhatsApp. Cocok untuk pertanyaan singkat atau request demo.</p>
                <span class="mt-5 inline-flex items-center gap-1.5 text-sm font-semibold text-brand-600">Chat WhatsApp <span aria-hidden="true" class="transition group-hover:translate-x-0.5">&rarr;</span></span>
            </a>
            <a href="mailto:{{ \App\Services\BrandService::get('contact_email') }}" class="pf-card p-7 hover:border-brand-200 transition group">
                <span class="inline-flex items-center justify-center w-11 h-11 rounded-[13px] bg-brand-50 text-brand-600"><x-ti name="mail" class="w-6 h-6" /></span>
                <h2 class="pf-title text-xl mt-5">Email</h2>
                <p class="mt-2 text-sm text-ink-400 leading-relaxed">Untuk pertanyaan teknis, partnership, atau pembelian source code.</p>
                <span class="mt-5 inline-flex items-center gap-1.5 text-sm font-semibold text-brand-600 break-all">{{ \App\Services\BrandService::get('contact_email') }} <span aria-hidden="true" class="transition group-hover:translate-x-0.5">&rarr;</span></span>
            </a>
        </div>

        <div class="mt-5 pf-card p-7">
            <h2 class="pf-title text-xl">Halaman lainnya</h2>
            <div class="mt-5 grid grid-cols-2 md:grid-cols-4 gap-3">
                <a href="/docs" class="rounded-[12px] border border-ink-100 bg-ink-50 px-4 py-3 text-sm font-semibold text-ink-700 hover:border-brand-200 hover:bg-brand-50 hover:text-brand-700 transition text-center">Dokumentasi</a>
                <a href="{{ route('blog.index') }}" class="rounded-[12px] border border-ink-100 bg-ink-50 px-4 py-3 text-sm font-semibold text-ink-700 hover:border-brand-200 hover:bg-brand-50 hover:text-brand-700 transition text-center">Blog</a>
                <a href="{{ route('faq') }}" class="rounded-[12px] border border-ink-100 bg-ink-50 px-4 py-3 text-sm font-semibold text-ink-700 hover:border-brand-200 hover:bg-brand-50 hover:text-brand-700 transition text-center">FAQ</a>
                <a href="{{ route('login') }}" class="rounded-[12px] border border-ink-100 bg-ink-50 px-4 py-3 text-sm font-semibold text-ink-700 hover:border-brand-200 hover:bg-brand-50 hover:text-brand-700 transition text-center">Demo</a>
            </div>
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
