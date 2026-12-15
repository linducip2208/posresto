<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="color-scheme" content="light">
    <meta name="theme-color" content="#0B1220">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <title>@yield('title', 'Portal Pelanggan') — {{ \App\Services\BrandService::name() }}</title>
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <link rel="apple-touch-icon" href="{{ asset('pwa/apple-touch-icon.png') }}">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="{{ \App\Services\BrandService::name() }}">
    @fonts
    @vite('resources/css/portal.css')
    @stack('styles')
</head>
<body class="bg-[#f5f6f8] min-h-[100dvh] font-sans antialiased" style="padding-top:env(safe-area-inset-top);padding-bottom:env(safe-area-inset-bottom)">

    <header class="pf-nav">
        <div class="max-w-3xl mx-auto px-4">
            <div class="pf-nav-inner !min-h-[64px]">
                <a href="{{ route('portal.index') }}" class="pf-brand">
                    @php($portalLogo = \App\Services\BrandService::logoUrl())
                    @if($portalLogo)
                        <img src="{{ $portalLogo }}" alt="" width="32" height="32" class="h-8 w-auto rounded-[9px]">
                    @else
                        <span class="pf-brand-mark !w-8 !h-8">
                            <x-ti name="building-store" class="w-4 h-4" />
                        </span>
                    @endif
                    <span>{{ \App\Services\BrandService::name() }}</span>
                    <span class="hidden sm:inline-flex pf-badge pf-badge-neutral ml-1">Portal</span>
                </a>
                <nav class="flex items-center gap-2">
                    @auth('customer')
                        <a href="{{ route('portal.index') }}" class="hidden sm:inline-flex text-sm font-semibold text-ink-500 hover:text-brand-600 px-2.5 py-2">Pesanan</a>
                        <span class="hidden md:inline-flex text-sm text-ink-400 px-2">{{ auth('customer')->user()->name }}</span>
                        <form action="{{ route('portal.logout') }}" method="POST" class="inline">
                            @csrf
                            <button type="submit" class="pf-btn pf-btn-secondary pf-btn-sm">Keluar</button>
                        </form>
                    @else
                        <a href="{{ route('home') }}" class="pf-btn pf-btn-secondary pf-btn-sm">Beranda</a>
                        <a href="{{ route('portal.login') }}" class="pf-btn pf-btn-primary pf-btn-sm">Masuk</a>
                    @endauth
                </nav>
            </div>
        </div>
    </header>

    <main>
        @yield('content')
    </main>

    <footer class="mt-16 border-t border-ink-100 bg-white">
        <div class="max-w-3xl mx-auto px-4 py-6 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-ink-400">
            <span>&copy; {{ date('Y') }} {{ \App\Services\BrandService::name() }}. Seluruh hak cipta dilindungi.</span>
            <span class="flex items-center gap-4">
                <a href="{{ route('home') }}" class="hover:text-brand-600">Beranda</a>
                <a href="{{ route('privacy') }}" class="hover:text-brand-600">Privasi</a>
                <a href="{{ route('terms') }}" class="hover:text-brand-600">Ketentuan</a>
            </span>
        </div>
    </footer>

    @include('app.partials.pwa')
</body>
</html>
