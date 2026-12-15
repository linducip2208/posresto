<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light">
    <meta name="theme-color" content="#0B1220">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <title>{{ $seoTitle ?? $post->title . ' — ' . \App\Services\BrandService::name() }}</title>
    <meta name="description" content="{{ $seoDescription ?? $post->excerpt }}">
    <link rel="canonical" href="{{ route('blog.show', $post->slug) }}">
    <meta property="og:title" content="{{ $seoTitle ?? $post->title }}">
    <meta property="og:description" content="{{ $seoDescription ?? $post->excerpt }}">
    <meta property="og:type" content="article">
    <meta property="og:url" content="{{ route('blog.show', $post->slug) }}">
    <meta property="og:image" content="{{ $post->featured_image ? asset($post->featured_image) : config('app.url') . '/brand/logo-posresto.png' }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $seoTitle ?? $post->title }}">
    <meta name="twitter:description" content="{{ $seoDescription ?? $post->excerpt }}">
    <meta name="twitter:image" content="{{ $post->featured_image ? asset($post->featured_image) : config('app.url') . '/brand/logo-posresto.png' }}">
    <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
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
                <div class="hidden md:flex items-center gap-7">
                    <div class="pf-nav-links">
                        <x-cms-menu location="header" class="contents" link-class="hover:text-brand-600">
                        <a href="{{ route('home') }}">Beranda</a>
                        <a href="{{ route('blog.index') }}" class="is-active">Blog</a>
                        <a href="/docs">Dokumentasi</a>
                        </x-cms-menu>
                    </div>
                    <a href="{{ route('login') }}" class="pf-btn pf-btn-primary pf-btn-sm">Masuk</a>
                </div>
                <a href="{{ route('login') }}" class="pf-btn pf-btn-primary pf-btn-sm md:hidden">Masuk</a>
            </div>
        </div>
    </nav>

    <section class="pf-public-hero py-12 sm:py-16">
        <div class="pf-shell max-w-3xl text-center">
            <a href="{{ route('blog.category', $post->category?->slug ?? '#') }}" class="inline-flex pf-badge bg-white/10 text-white border border-white/10 mb-4">
                {{ $post->category?->name ?? 'Umum' }}
            </a>
            <h1 class="pf-title text-white text-3xl sm:text-4xl lg:text-[2.7rem] leading-tight">{{ $post->title }}</h1>
            <div class="flex items-center justify-center gap-3 text-white/55 text-sm mt-5">
                <span>{{ $post->author?->name ?? \App\Services\BrandService::name() }}</span>
                <span>&middot;</span>
                <span>{{ $post->published_at?->format('d M Y') }}</span>
            </div>
        </div>
    </section>

    <div class="pf-shell max-w-6xl py-10 sm:py-14">
        <div class="grid lg:grid-cols-4 gap-8">
            <div class="lg:col-span-3">
                @if($post->featured_image)
                    <img src="{{ asset($post->featured_image) }}" alt="{{ $post->title }}" class="w-full rounded-[18px] mb-7 border border-ink-100">
                @endif
                <article class="pf-card p-6 sm:p-9 lg:p-11">
                    <div class="pf-prose max-w-none">
                        {!! strip_tags($post->content, '<p><br><b><strong><i><em><u><ul><ol><li><h1><h2><h3><h4><blockquote><a><img><table><thead><tbody><tr><th><td><pre><code><hr>') !!}
                    </div>
                </article>

                @if($relatedPosts->count())
                    <div class="mt-10">
                        <h2 class="pf-title text-xl mb-5">Artikel terkait</h2>
                        <div class="grid md:grid-cols-3 gap-4">
                            @foreach($relatedPosts as $rp)
                                <a href="{{ route('blog.show', $rp->slug) }}" class="group pf-card p-4 hover:border-brand-200 transition">
                                    <h3 class="font-semibold text-sm text-ink-800 group-hover:text-brand-600 transition line-clamp-2">{{ $rp->title }}</h3>
                                    <span class="text-xs text-ink-400 mt-2 block">{{ $rp->published_at?->format('d M Y') }}</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            <aside class="space-y-5">
                <div class="pf-card p-5">
                    <h2 class="text-xs font-bold uppercase tracking-[0.1em] text-ink-400 mb-3.5">Kategori</h2>
                    <div class="space-y-1">
                        @foreach($categories as $cat)
                            <a href="{{ route('blog.category', $cat->slug) }}"
                               class="flex items-center justify-between px-3 py-2 rounded-[9px] text-sm hover:bg-brand-50 hover:text-brand-600 transition {{ $post->category_id == $cat->id ? 'bg-brand-50 text-brand-600 font-semibold' : 'text-ink-500' }}">
                                <span>{{ $cat->name }}</span>
                                <span class="text-xs bg-ink-100 px-2 py-0.5 rounded-full">{{ $cat->posts_count }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>

                <div class="pf-card p-5">
                    <h2 class="text-xs font-bold uppercase tracking-[0.1em] text-ink-400 mb-3.5">Terbaru</h2>
                    <div class="space-y-3.5">
                        @foreach($recentPosts as $rp)
                            <a href="{{ route('blog.show', $rp->slug) }}" class="block group">
                                <h3 class="text-sm font-semibold text-ink-700 group-hover:text-brand-600 transition line-clamp-2">{{ $rp->title }}</h3>
                                <span class="text-xs text-ink-400">{{ $rp->published_at?->format('d M Y') }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>

                <div class="rounded-[18px] bg-ink-900 text-white p-6 overflow-hidden relative">
                    <div class="absolute inset-0 opacity-70 pointer-events-none" style="background: radial-gradient(70% 60% at 100% 0%, rgba(29,78,216,.55), transparent 60%);"></div>
                    <div class="relative">
                        <span class="inline-flex items-center justify-center w-10 h-10 rounded-[12px] bg-white/10 border border-white/10"><x-ti name="device-desktop" class="w-5 h-5" /></span>
                        <h2 class="font-bold mt-4">Butuh aplikasi POS?</h2>
                        <p class="text-sm text-white/60 mt-1.5 leading-relaxed">{{ \App\Services\BrandService::name() }} siap pakai. Integrasi payment gateway, inventori, laporan lengkap.</p>
                        <a href="https://wa.me/{{ \App\Services\BrandService::get('whatsapp') }}" target="_blank" rel="noopener" class="pf-btn pf-btn-light pf-btn-block pf-btn-sm mt-5">Chat WhatsApp</a>
                    </div>
                </div>
            </aside>
        </div>
    </div>

    <footer class="pf-footer">
        <div class="pf-shell py-8 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-ink-400">
            <span>&copy; {{ date('Y') }} {{ \App\Services\BrandService::name() }} · Powered by Laravel</span>
            <span class="flex gap-5">
                <a href="/privacy" class="hover:text-brand-600">Privasi</a>
                <a href="/terms" class="hover:text-brand-600">Ketentuan</a>
                <a href="/contact" class="hover:text-brand-600">Kontak</a>
            </span>
        </div>
    </footer>
</body>
</html>
