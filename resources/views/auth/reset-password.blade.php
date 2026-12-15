{{-- Buat password baru dari tautan email --}}
@php($brandName = \App\Services\BrandService::name())
@php($logoUrl = \App\Models\SystemSetting::getLogoUrl())
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light">
    <meta name="theme-color" content="#0B1220">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <title>Password baru — {{ $brandName }}</title>
    @fonts
    @vite('resources/css/portal.css')
</head>
<body class="font-sans antialiased">
<div class="min-h-[100dvh] flex items-center justify-center px-5 py-12 bg-[#f5f6f8]">
    <div class="w-full max-w-[430px]">
        <a href="{{ route('home') }}" class="inline-flex items-center gap-2.5 mb-8">
            @if($logoUrl)
                <img src="{{ $logoUrl }}" alt="{{ $brandName }}" class="h-9 w-auto">
            @else
                <span class="inline-flex items-center justify-center w-9 h-9 rounded-[10px] bg-brand-600 text-white"><x-ti name="building-store" class="w-5 h-5" /></span>
                <span class="font-bold text-lg text-ink-900">{{ $brandName }}</span>
            @endif
        </a>
        <div class="pf-card p-7 sm:p-8">
            <span class="pf-eyebrow">Keamanan akun</span>
            <h1 class="pf-title text-[1.9rem] mt-4">Password baru</h1>
            <p class="mt-2 text-sm text-ink-400">Minimal 8 karakter.</p>

            @if ($errors->any())
                <div class="pf-alert pf-alert-danger mt-6">
                    <div>@foreach ($errors->all() as $err)<div>{{ $err }}</div>@endforeach</div>
                </div>
            @endif

            <form method="POST" action="{{ route('password.update') }}" class="mt-6 space-y-4">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <div>
                    <label for="email" class="pf-label">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email', $email ?? '') }}" required autofocus placeholder="email@example.com" class="pf-input">
                </div>
                <div>
                    <label for="password" class="pf-label">Password baru</label>
                    <input id="password" type="password" name="password" required placeholder="••••••••" class="pf-input">
                </div>
                <div>
                    <label for="password_confirmation" class="pf-label">Ulangi password baru</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" required placeholder="••••••••" class="pf-input">
                </div>
                <button type="submit" class="pf-btn pf-btn-primary pf-btn-block min-h-[48px]">Simpan password <span aria-hidden="true">&rarr;</span></button>
            </form>
        </div>
    </div>
</div>
</body>
</html>
