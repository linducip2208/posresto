<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light">
    <meta name="theme-color" content="#0B1220">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <title>{{ $seoTitle ?? 'Blog — ' . \App\Services\BrandService::name() }}</title>
    <meta name="description" content="{{ $seoDescription ?? 'Tips bisnis resto, food cost, dan panduan manajemen restoran Indonesia.' }}">
    <link rel="canonical" href="{{ isset($category) ? route('blog.category', $category->slug) : route('blog.index') }}">
    <meta property="og:title" content="{{ $seoTitle ?? 'Blog — ' . \App\Services\BrandService::name() }}">
    <meta property="og:description" content="{{ $seoDescription ?? 'Tips bisnis resto, food cost, dan panduan manajemen restoran Indonesia.' }}">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ isset($category) ? route('blog.category', $category->slug) : route('blog.index') }}">
    <meta property="og:image" content="{{ config('app.url') }}/brand/logo-posresto.png">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $seoTitle ?? 'Blog — ' . \App\Services\BrandService::name() }}">
    <meta name="twitter:description" content="{{ $seoDescription ?? 'Tips bisnis resto, food cost, dan panduan manajemen restoran Indonesia.' }}">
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

    {{-- Blog Header --}}
    <section class="pf-public-hero py-14 sm:py-20">
        <div class="pf-shell max-w-3xl text-center">
            <div class="text-[11px] font-bold uppercase tracking-[0.16em] text-white/50">Jurnal resto</div>
            <h1 class="pf-title text-white text-4xl sm:text-5xl mt-3">{{ $category->name ?? 'Blog' }}</h1>
            <p class="text-white/60 text-base sm:text-lg mt-4 max-w-2xl mx-auto">Tips bisnis resto, food cost, strategi omzet, panduan manajemen restoran, dan berita terbaru seputar dunia kuliner Indonesia.</p>
            @if(isset($category))
                <p class="text-white/45 text-sm mt-3">Kategori: {{ $category->name }}</p>
            @endif
        </div>
    </section>

    {{-- Search --}}
    <div class="pf-shell max-w-6xl -mt-6 mb-10 relative z-10">
        <form method="GET" action="{{ route('blog.index') }}" class="pf-card p-2 flex gap-2">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari artikel..." aria-label="Cari artikel"
                   class="pf-input flex-1 !border-transparent focus:!border-brand-600">
            <button type="submit" class="pf-btn pf-btn-primary">Cari</button>
        </form>
    </div>

    <div class="pf-shell max-w-6xl pb-16 sm:pb-20">
        <div class="grid lg:grid-cols-4 gap-8">
            {{-- Main Content --}}
            <div class="lg:col-span-3">
                @if($posts->count())
                    <div class="grid md:grid-cols-2 gap-5">
                        @foreach($posts as $post)
                            <a href="{{ route('blog.show', $post->slug) }}" class="group pf-card overflow-hidden flex flex-col hover:border-brand-200 transition">
                                @if($post->featured_image)
                                    <img src="{{ asset($post->featured_image) }}" alt="{{ $post->title }}" class="w-full h-48 object-cover">
                                @else
                                    <div class="w-full h-44 bg-gradient-to-br from-brand-50 to-brand-100 flex items-center justify-center text-brand-500">
                                        <x-ti name="newspaper" class="w-10 h-10" />
                                    </div>
                                @endif
                                <div class="p-5 flex flex-col flex-1">
                                    <span class="text-[11px] text-brand-600 font-bold uppercase tracking-[0.1em]">{{ $post->category?->name ?? 'Umum' }}</span>
                                    <h2 class="font-bold text-lg text-ink-900 mt-2 group-hover:text-brand-600 transition line-clamp-2 leading-snug">{{ $post->title }}</h2>
                                    <p class="text-sm text-ink-400 mt-2 line-clamp-2 leading-relaxed flex-1">{{ $post->excerpt }}</p>
                                    <div class="flex items-center justify-between mt-4 pt-4 border-t border-ink-100 text-xs text-ink-400">
                                        <span>{{ $post->published_at?->format('d M Y') }}</span>
                                        <span>{{ $post->author?->name ?? \App\Services\BrandService::name() }}</span>
                                    </div>
                                </div>
                            </a>
                        @endforeach
                    </div>
                    <div class="mt-10">
                        {{ $posts->links() }}
                    </div>
                @else
                    <div class="pf-card text-center py-16 px-6">
                        <div class="inline-flex items-center justify-center w-14 h-14 rounded-[16px] bg-ink-50 text-ink-300 mb-4">
                            <x-ti name="newspaper" class="w-7 h-7" />
                        </div>
                        <h3 class="text-xl font-bold text-ink-900 mb-2">Belum ada artikel</h3>
                        <p class="text-ink-400 text-sm">Artikel blog akan segera hadir. Kunjungi lagi nanti.</p>
                    </div>
                @endif
            </div>

            {{-- Sidebar --}}
            <aside class="space-y-5">
                <div class="pf-card p-5">
                    <h2 class="text-xs font-bold uppercase tracking-[0.1em] text-ink-400 mb-3.5">Kategori</h2>
                    <div class="space-y-1">
                        @foreach($categories as $cat)
                            <a href="{{ route('blog.category', $cat->slug) }}"
                               class="flex items-center justify-between px-3 py-2 rounded-[9px] text-sm hover:bg-brand-50 hover:text-brand-600 transition {{ isset($category) && $category->id == $cat->id ? 'bg-brand-50 text-brand-600 font-semibold' : 'text-ink-500' }}">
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
