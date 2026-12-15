<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $page->seo_title ?: $page->title }} — {{ \App\Services\BrandService::get('business_name') }}</title>
    <meta name="description" content="{{ $page->seo_description ?: $page->excerpt ?: \App\Models\SystemSetting::getValue('site_description', '') }}">
    <link rel="canonical" href="{{ route('cms.page', $page->slug) }}">
    <meta property="og:title" content="{{ $page->seo_title ?: $page->title }}">
    <meta property="og:description" content="{{ $page->seo_description ?: $page->excerpt ?: '' }}">
    <meta property="og:type" content="article">
    <meta property="og:url" content="{{ route('cms.page', $page->slug) }}">
    @if($page->og_image)<meta property="og:image" content="{{ $page->og_image }}">@endif
    @fonts
    @vite('resources/css/portal.css')
    <style>:root { --brand: {{ \App\Services\BrandService::color('primary_color') }}; } .brand-link { color: var(--brand); }</style>
</head>
<body class="font-sans bg-ink-50 text-ink-600 antialiased">
    <nav class="pf-nav">
        <div class="pf-shell">
            <div class="pf-nav-inner !min-h-[64px]">
                <a href="{{ route('home') }}" class="pf-brand">
                    @if($logo = \App\Services\BrandService::logoUrl())
                        <img src="{{ $logo }}" alt="{{ \App\Services\BrandService::get('business_name') }}" class="h-8 w-auto rounded-[9px]">
                    @else
                        <span class="pf-brand-mark"><x-ti name="building-store" class="w-[18px] h-[18px]" /></span>
                    @endif
                    <span>{{ \App\Services\BrandService::get('business_name') }}</span>
                </a>
                <div class="pf-nav-links">
                    <x-cms-menu location="header" class="contents" link-class="hover:text-brand-600 brand-link">
                    <a href="{{ route('home') }}">Beranda</a>
                    <a href="/blog">Blog</a>
                    </x-cms-menu>
                </div>
            </div>
        </div>
    </nav>

    <div class="pf-shell max-w-3xl py-12 sm:py-16">
        <span class="pf-eyebrow">Halaman</span><h1 class="pf-title text-3xl sm:text-4xl mt-4 mb-6">{{ $page->title }}</h1>
        <div class="pf-card p-7 sm:p-10 pf-prose max-w-none">
            {!! $page->content !!}
        </div>
    </div>

    <footer class="pf-footer">
        <div class="pf-shell py-8 text-center text-xs text-ink-400">
            <x-cms-menu location="footer" class="flex items-center justify-center gap-5 mb-4 flex-wrap" link-class="hover:text-brand-600 transition">
            <a href="/privacy" class="hover:text-brand-600 transition">Kebijakan Privasi</a>
            <a href="/terms" class="hover:text-brand-600 transition">Syarat &amp; Ketentuan</a>
            <a href="/contact" class="hover:text-brand-600 transition">Kontak</a>
            </x-cms-menu>
            <p>&copy; {{ date('Y') }} {{ \App\Services\BrandService::get('business_name') }} &middot; {{ \App\Services\BrandService::get('legal_name') }}</p>
        </div>
    </footer>
</body>
</html>
