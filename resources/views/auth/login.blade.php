{{-- Login — POS Resto --}}
@php
    $brandName = \App\Services\BrandService::name();
    $logoUrl = \App\Models\SystemSetting::getLogoUrl();
    $demoAccounts = \App\Support\DemoMode::enabled() ? [
        ['role' => 'Owner', 'email' => 'owner@posresto.test', 'password' => 'password'],
        ['role' => 'Manager', 'email' => 'manager@posresto.test', 'password' => 'password'],
        ['role' => 'Admin', 'email' => 'admin@posresto.test', 'password' => 'password'],
        ['role' => 'Kasir', 'email' => 'kasir@posresto.test', 'password' => 'password'],
        ['role' => 'Gudang', 'email' => 'gudang@posresto.test', 'password' => 'password'],
    ] : [];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light">
    <meta name="theme-color" content="#0B1220">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <title>Masuk — {{ $brandName }}</title>
    @fonts
    @vite('resources/css/portal.css')
</head>
<body class="font-sans antialiased">
<div class="pf-auth">
    <aside class="pf-auth-visual hidden lg:flex flex-col justify-between">
        <a href="{{ route('home') }}" class="inline-flex items-center gap-3 self-start">
            @if($logoUrl)
                <img src="{{ $logoUrl }}" alt="{{ $brandName }}" class="h-9 w-auto brightness-0 invert">
            @else
                <span class="inline-flex items-center justify-center w-10 h-10 rounded-[12px] bg-white/10 border border-white/15 text-white">
                    <x-ti name="building-store" class="w-5 h-5" />
                </span>
                <span class="font-bold text-lg tracking-tight">{{ $brandName }}</span>
            @endif
        </a>

        <div class="max-w-lg">
            <div class="text-[11px] font-bold uppercase tracking-[0.16em] text-white/50">Sistem operasional resto</div>
            <h2 class="pf-title text-white text-5xl leading-[1.05] mt-4">Kelola bisnis resto dalam satu aplikasi.</h2>
            <p class="mt-5 text-white/60 text-base leading-relaxed">Point of Sale lengkap dengan inventori, pembelian, laporan keuangan, dan program loyalitas pelanggan.</p>
            <div class="mt-9 grid grid-cols-3 gap-3">
                <div class="rounded-[14px] border border-white/10 bg-white/[0.05] p-4">
                    <x-ti name="shopping-cart" class="w-6 h-6 text-white" />
                    <div class="mt-3 text-xs font-semibold text-white/80">POS Kasir</div>
                </div>
                <div class="rounded-[14px] border border-white/10 bg-white/[0.05] p-4">
                    <x-ti name="chart-bar" class="w-6 h-6 text-white" />
                    <div class="mt-3 text-xs font-semibold text-white/80">Laporan</div>
                </div>
                <div class="rounded-[14px] border border-white/10 bg-white/[0.05] p-4">
                    <x-ti name="star-filled" class="w-6 h-6 text-white" />
                    <div class="mt-3 text-xs font-semibold text-white/80">Loyalitas</div>
                </div>
            </div>
        </div>

        <div class="text-xs text-white/40">&copy; {{ date('Y') }} {{ $brandName }} · Powered by Laravel</div>
    </aside>

    <main class="flex items-center justify-center px-5 py-10 sm:px-10">
        <div class="w-full max-w-[420px]">
            <a href="{{ route('home') }}" class="lg:hidden inline-flex items-center gap-2.5 mb-8">
                @if($logoUrl)
                    <img src="{{ $logoUrl }}" alt="{{ $brandName }}" class="h-8 w-auto">
                @else
                    <span class="inline-flex items-center justify-center w-9 h-9 rounded-[10px] bg-brand-600 text-white"><x-ti name="building-store" class="w-5 h-5" /></span>
                    <span class="font-bold text-lg text-ink-900">{{ $brandName }}</span>
                @endif
            </a>

            <h1 class="pf-title text-[2.1rem]">Masuk</h1>
            <p class="mt-2 text-sm text-ink-400">Akun dibuatkan oleh owner/admin melalui menu Users &amp; Tim.</p>

            @if(session('status'))
                <div class="pf-alert pf-alert-success mt-6">{{ session('status') }}</div>
            @endif
            @if ($errors->any())
                <div class="pf-alert pf-alert-danger mt-6">
                    <div>
                        @foreach ($errors->all() as $err)
                            <div>{{ $err }}</div>
                        @endforeach
                    </div>
                </div>
            @endif

            <form method="POST" action="{{ route('login') }}" class="mt-7 space-y-4">
                @csrf
                <div>
                    <label for="email" class="pf-label">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                           placeholder="email@example.com" class="pf-input">
                </div>
                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="password" class="pf-label !mb-0">Password</label>
                        <a href="{{ route('password.request') }}" class="text-xs font-semibold text-brand-600 hover:text-brand-700">Lupa password?</a>
                    </div>
                    <input id="password" type="password" name="password" required autocomplete="current-password"
                           placeholder="••••••••" class="pf-input">
                </div>
                <label class="flex items-center gap-2 text-sm text-ink-500 cursor-pointer select-none">
                    <input type="checkbox" name="remember" value="1" class="w-4 h-4 rounded border-ink-200 text-brand-600 focus:ring-brand-600">
                    Ingatkan saya
                </label>
                <button type="submit" class="pf-btn pf-btn-primary pf-btn-block min-h-[48px]">Masuk <span aria-hidden="true">&rarr;</span></button>
            </form>

            @if(count($demoAccounts) > 0)
            <div class="my-7 flex items-center gap-3">
                <div class="flex-1 h-px bg-ink-100"></div>
                <span class="text-[11px] font-semibold text-ink-300 uppercase tracking-[0.12em]">Akun demo</span>
                <div class="flex-1 h-px bg-ink-100"></div>
            </div>
            <div class="rounded-[14px] border border-ink-100 bg-white p-4">
                <div class="text-xs font-semibold text-ink-500 mb-2.5">Gunakan salah satu akun untuk mencoba.</div>
                <div class="space-y-1.5 text-[11px] font-mono text-ink-500">
                    @foreach($demoAccounts as $account)
                        <div class="flex gap-2"><span class="font-bold text-ink-800 w-14">{{ $account['role'] }}</span><span>{{ $account['email'] }} / {{ $account['password'] }}</span></div>
                    @endforeach
                </div>
            </div>
            @endif
        </div>
    </main>
</div>
</body>
</html>
