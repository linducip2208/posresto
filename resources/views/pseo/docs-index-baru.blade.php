<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $seoMeta['title'] }}</title>
    <meta name="description" content="{{ $seoMeta['description'] }}">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="{{ config('app.url') }}/docs">
    <meta property="og:title" content="{{ $seoMeta['title'] }}">
    <meta property="og:description" content="{{ $seoMeta['description'] }}">
    <meta property="og:url" content="{{ config('app.url') }}/docs">
    <meta property="og:type" content="article">
    <meta property="og:image" content="{{ config('app.url') }}/brand/logo-posresto.png">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $seoMeta['title'] }}">
    <meta name="twitter:description" content="{{ $seoMeta['description'] }}">
    <meta name="twitter:image" content="{{ config('app.url') }}/brand/logo-posresto.png">
    <link rel="manifest" href="/manifest.json">
    <meta name="theme-color" content="#2F6BDF">
    @fonts
    @vite('resources/css/portal.css')
    <script type="application/ld+json">{"@@context":"https://schema.org","@type":"Article","headline":"{{ $seoMeta['title'] }}","description":"{{ $seoMeta['description'] }}","inLanguage":"id"}</script>
    <style>
        html{scroll-behavior:smooth}
        .gradient-hero{background:radial-gradient(60% 100% at 90% 0%,rgba(29,78,216,.55),transparent 60%),linear-gradient(160deg,#080f1e 0%,#0c162b 45%,#12213e 75%,#1d4ed8 100%)}
        .browser-mock{border-radius:10px;overflow:hidden;box-shadow:0 8px 40px rgba(0,0,0,0.12);border:1px solid #e2e8f0;transition:transform 0.2s}
        .browser-mock:hover{transform:translateY(-2px);box-shadow:0 12px 48px rgba(0,0,0,0.15)}
        .browser-mock-header{background:#f1f5f9;padding:8px 12px;display:flex;align-items:center;gap:6px;border-bottom:1px solid #e2e8f0}
        .browser-dot{width:10px;height:10px;border-radius:50%}
        .browser-dot.red{background:#ef4444}.browser-dot.yellow{background:#f59e0b}.browser-dot.green{background:#22c55e}
        .browser-url{background:#e2e8f0;border-radius:4px;padding:2px 8px;font-size:10px;font-family:'JetBrains Mono',monospace;color:#64748b;flex:1;text-align:center;overflow:hidden;white-space:nowrap;text-overflow:ellipsis}
        .jump-nav{backdrop-filter:blur(12px);background:rgba(255,255,255,0.94);border-bottom:1px solid #e2e8f0}
        .step-num{width:28px;height:28px;min-width:28px;border-radius:50%;background:#dbeafe;color:#1D4ED8;display:flex;align-items:center;justify-content:center;font-size:13px;font-weight:700}
    </style>
</head>
<body class="font-sans antialiased text-ink-900 bg-white">

<nav class="sticky top-0 z-50 bg-white/95 backdrop-blur border-b border-ink-200">
    <div class="max-w-7xl mx-auto px-4 h-16 flex items-center justify-between">
        <a href="/" class="flex items-center gap-2.5">
            <x-ti name="building-store" class="w-6 h-6 text-[#1D4ED8]" />
            <span class="font-bold text-lg">POS Resto</span>
        </a>
        <div class="hidden md:flex items-center gap-6 text-sm font-medium">
            <a href="/" class="text-ink-600 hover:text-brand-600">Beranda</a>
            <a href="/docs" class="text-brand-600 font-semibold">Dokumentasi</a>
            <a href="/login" class="px-4 py-2 bg-brand-600 text-white rounded-lg font-semibold hover:bg-brand-700">Login Admin</a>
        </div>
    </div>
</nav>

<div class="jump-nav sticky z-40 overflow-x-auto" style="top:64px">
    <div class="max-w-7xl mx-auto px-4 py-2.5">
        <div class="flex gap-1.5 text-xs font-medium whitespace-nowrap">
            <a href="#demo" class="px-3 py-1.5 rounded-md hover:bg-brand-50 text-ink-600">Akun Demo</a>
            <a href="#menu" class="px-3 py-1.5 rounded-md hover:bg-brand-50 text-ink-600">Struktur Menu</a>
            <a href="#tutorial" class="px-3 py-1.5 rounded-md hover:bg-brand-50 text-ink-600">Tutorial</a>
            <a href="#features" class="px-3 py-1.5 rounded-md hover:bg-brand-50 text-ink-600">Fitur</a>
        </div>
    </div>
</div>

<section class="gradient-hero text-white py-14 px-4 text-center">
    <h1 class="text-3xl md:text-5xl font-extrabold mb-3">Dokumentasi POS Resto</h1>
    <p class="text-lg text-brand-200 max-w-2xl mx-auto">Panduan lengkap sistem kasir modern. Tutorial step-by-step, screenshot tiap menu, dan penjelasan semua fitur.</p>
    <div class="flex justify-center gap-4 mt-6">
        <a href="/login" class="px-6 py-2.5 bg-white text-brand-700 rounded-xl font-bold hover:bg-brand-50">Login Admin</a>
        <a href="/pos" class="px-6 py-2.5 border-2 border-white/30 rounded-xl font-bold hover:bg-white/10">Buka POS</a>
    </div>
</section>

<section id="demo" class="py-16 bg-white">
    <div class="max-w-4xl mx-auto px-4">
        <h2 class="text-2xl font-extrabold text-ink-900 mb-2">Akun Demo — 5 Role</h2>
        <p class="text-ink-500 mb-6">Password semua akun: <code class="bg-ink-100 px-2 py-0.5 rounded font-mono text-sm">password</code></p>
        <div class="overflow-x-auto rounded-xl border border-ink-200">
            <table class="w-full text-left">
                <thead><tr class="bg-ink-50"><th class="py-3 px-4 text-xs font-bold uppercase text-ink-500">Role</th><th class="py-3 px-4 text-xs font-bold uppercase text-ink-500">Email</th><th class="py-3 px-4 text-xs font-bold uppercase text-ink-500">Password</th><th class="py-3 px-4 text-xs font-bold uppercase text-ink-500">Cakupan</th></tr></thead>
                <tbody class="text-sm">
                    @foreach($demoAccounts as $a)
                    <tr class="border-t border-ink-100 hover:bg-brand-50/30">
                        <td class="py-3 px-4 font-semibold"><span class="bg-brand-100 text-brand-700 px-2 py-0.5 rounded text-xs font-bold">{{ $a['role'] }}</span></td>
                        <td class="py-3 px-4 font-mono text-ink-700 text-xs">{{ $a['email'] }}</td>
                        <td class="py-3 px-4 font-mono text-ink-700 text-xs">{{ $a['password'] }}</td>
                        <td class="py-3 px-4 text-ink-500 text-xs">{{ $a['scope'] }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</section>

<section id="menu" class="py-16 bg-ink-50">
    <div class="max-w-4xl mx-auto px-4">
        <h2 class="text-2xl font-extrabold text-ink-900 mb-6">Struktur Menu Admin</h2>
        <div class="grid md:grid-cols-2 gap-4">
            @foreach($features as $f)
            <div class="bg-white rounded-xl p-5 border shadow-sm">
                <h3 class="font-bold text-ink-900 mb-3">{{ $f['group'] }}</h3>
                <ul class="space-y-1.5">
                    @foreach($f['items'] as $item)
                    <li class="text-sm text-ink-600 flex items-center gap-2"><span class="w-1.5 h-1.5 rounded-full bg-brand-400"></span>{{ $item['title'] }}</li>
                    @endforeach
                </ul>
            </div>
            @endforeach
        </div>
    </div>
</section>

<section id="tutorial" class="py-16 bg-white">
    <div class="max-w-4xl mx-auto px-4">
        <h2 class="text-2xl font-extrabold text-ink-900 mb-2">Tutorial Langkah demi Langkah</h2>
        <p class="text-ink-500 mb-10">Ikuti tutorial berikut untuk menguasai seluruh alur bisnis POS Resto dari setup awal hingga integrasi.</p>
        @foreach($tutorial as $phase)
        <div class="mb-10 border border-ink-200 rounded-2xl p-6 md:p-8">
            <div class="flex items-center gap-4 mb-4">
                <div class="w-10 h-10 bg-brand-100 rounded-xl flex items-center justify-center font-bold text-brand-600 text-lg">{{ $phase['phase'] }}</div>
                <div>
                    <span class="text-xs font-bold uppercase tracking-widest text-brand-600">Fase {{ $phase['phase'] }}</span>
                    <h3 class="text-lg font-bold text-ink-900">{{ $phase['title'] }}</h3>
                </div>
            </div>
            <div class="space-y-2.5">
                @foreach($phase['steps'] as $step)
                <div class="flex items-start gap-3 text-ink-700 text-sm">
                    <span class="step-num">{{ $loop->iteration }}</span>
                    <span class="pt-0.5">{{ $step }}</span>
                </div>
                @endforeach
            </div>
        </div>
        @endforeach
    </div>
</section>

<section id="features" class="py-16 bg-ink-50">
    <div class="max-w-6xl mx-auto px-4">
        <h2 class="text-3xl font-extrabold text-ink-900 mb-2 text-center">Fitur Lengkap dengan Screenshot</h2>
        <p class="text-center text-ink-500 max-w-2xl mx-auto mb-14">Setiap menu dijelaskan dengan screenshot tampilan asli aplikasi.</p>

        @foreach($features as $feature)
        <div class="mb-16">
            <h3 class="text-xl font-bold text-ink-900 mb-8">{{ $loop->iteration }}. {{ $feature['group'] }}</h3>
            @foreach($feature['items'] as $idx => $item)
            <div class="flex flex-col {{ $idx % 2 === 0 ? 'md:flex-row' : 'md:flex-row-reverse' }} items-center gap-8 mb-12">
                <div class="md:w-1/2">
                    <div class="browser-mock">
                        <div class="browser-mock-header">
                            <div class="browser-dot red"></div><div class="browser-dot yellow"></div><div class="browser-dot green"></div>
                            <div class="browser-url">posresto/app/{{ $item['screenshot'] ?? 'dashboard' }}</div>
                        <img src="/marketing/screens/{{ $item['screenshot'] ?? 'dashboard' }}.png" alt="{{ $item['title'] }}" class="w-full" loading="lazy" onerror="this.style.display='none';this.parentElement.innerHTML+='<div class=bg-ink-100 h-48 flex items-center justify-center text-ink-400>'+this.alt+'</div>'">
                    </div>
                </div>
                <div class="md:w-1/2">
                    <h4 class="text-lg font-bold text-ink-900 mb-2">{{ $item['title'] }}</h4>
                    <p class="text-ink-600 mb-3 text-sm leading-relaxed">{{ $item['desc'] }}</p>
                    <ul class="space-y-1.5 text-sm text-ink-600">
                        @foreach($item['bullets'] as $bullet)
                        <li class="flex items-start gap-2"><span class="text-brand-500 mt-1">&#x2022;</span>{{ $bullet }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
            @endforeach
        </div>
        @endforeach
    </div>
</section>

<section class="gradient-hero py-16 text-white text-center">
    <h2 class="text-2xl md:text-3xl font-extrabold mb-4">Siap Mencoba POS Resto?</h2>
    <p class="text-brand-200 text-lg mb-8">Login dengan akun demo dan eksplorasi semua fitur.</p>
    <div class="flex justify-center gap-4">
        <a href="/login" class="px-8 py-3.5 bg-white text-brand-700 rounded-xl font-bold text-lg hover:bg-brand-50 shadow-lg">Login Admin</a>
        <a href="/" class="px-8 py-3.5 border-2 border-white/30 rounded-xl font-bold text-lg hover:bg-white/10">Beranda</a>
    </div>
</section>

<footer class="bg-ink-900 text-ink-400 py-10 text-center text-sm">
    <div class="max-w-6xl mx-auto px-4">
        <div class="font-bold text-white text-lg mb-2">POS Resto</div>
        <p>&copy; {{ date('Y') }} POS Resto. Seluruh hak cipta dilindungi.</p>
        <div class="flex justify-center gap-6 mt-3"><a href="/" class="hover:text-white">Beranda</a><a href="/sitemap" class="hover:text-white">Sitemap</a></div>
    </div>
</footer>
</body>
</html>
