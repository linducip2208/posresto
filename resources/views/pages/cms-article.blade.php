<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $article->seo_title ?: $article->title }} — {{ \App\Services\BrandService::get('business_name') }}</title>
    <meta name="description" content="{{ $article->seo_description ?: $article->excerpt ?: \App\Models\SystemSetting::getValue('site_description', '') }}">
    <link rel="canonical" href="{{ route('cms.article', $article->slug) }}">
    <meta property="og:title" content="{{ $article->seo_title ?: $article->title }}">
    <meta property="og:description" content="{{ $article->seo_description ?: $article->excerpt ?: '' }}">
    <meta property="og:type" content="article">
    <meta property="og:url" content="{{ route('cms.article', $article->slug) }}">
    @if($article->og_image)<meta property="og:image" content="{{ $article->og_image }}">@endif
    @if($article->cover)<meta property="og:image" content="{{ asset('storage/' . $article->cover) }}">@endif
    @fonts
    @vite('resources/css/portal.css')
    <style>:root { --brand: {{ \App\Services\BrandService::color('primary_color') }}; } .brand-link { color: var(--brand); } .brand-cat { color: var(--brand); }</style>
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
        @if($article->category)
            <p class="text-sm font-semibold brand-cat mb-2">{{ $article->category->name }}</p>
        @endif
        <h1 class="pf-title text-3xl sm:text-4xl mb-4">{{ $article->title }}</h1>
        <p class="text-sm text-ink-500 mb-8">{{ $article->published_at?->format('d F Y') }}</p>
        @if($article->cover)
            <img src="{{ asset('storage/' . $article->cover) }}" alt="{{ $article->title }}" class="rounded-2xl mb-8 w-full">
        @endif
        <div class="pf-card p-7 sm:p-10 pf-prose max-w-none">
            {!! $article->content !!}
        </div>
        @if(($related ?? collect())->isNotEmpty())
        <div class="mt-10">
            <h2 class="text-xl font-bold text-ink-900 mb-4">Artikel terkait</h2>
            <div class="grid md:grid-cols-3 gap-4">
                @foreach($related as $rel)
                <a href="{{ route('cms.article', $rel->slug) }}" class="pf-card p-5 hover:border-brand-200 transition">
                    <p class="text-xs font-semibold text-brand-600 mb-1">{{ $rel->category?->name ?? 'Artikel' }}</p>
                    <p class="font-bold text-ink-900 mt-1">{{ $rel->title }}</p>
                </a>
                @endforeach
            </div>
        </div>
        @endif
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
