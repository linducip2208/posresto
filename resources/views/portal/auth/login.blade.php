@php($brandName = \App\Services\BrandService::name())
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light">
    <meta name="theme-color" content="#0B1220">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <title>Masuk — {{ $brandName }}</title>
    @fonts
    @vite('resources/css/portal.css')
</head>
<body class="font-sans antialiased">
<div class="min-h-[100dvh] flex items-center justify-center px-5 py-12 bg-[#f5f6f8]">
    <div class="w-full max-w-[420px]">
        <div class="text-center mb-8">
            <a href="/" class="pf-brand justify-center">
                <span class="pf-brand-mark"><x-ti name="building-store" class="w-[18px] h-[18px]" /></span>
                <span>{{ $brandName }}</span>
            </a>
            <p class="text-sm text-ink-400 mt-2">Masuk ke portal pelanggan</p>
        </div>

        <div class="pf-card p-7">
            @if ($errors->any())
                <div class="pf-alert pf-alert-danger mb-5">
                    <div>@foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>
                </div>
            @endif

            <form action="{{ route('portal.login') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label for="email" class="pf-label">Email</label>
                    <input type="email" name="email" id="email" value="{{ old('email') }}" placeholder="nama@email.com" required autofocus class="pf-input">
                </div>
                <div>
                    <label for="password" class="pf-label">Kata Sandi</label>
                    <input type="password" name="password" id="password" placeholder="Masukkan kata sandi" required class="pf-input">
                </div>
                <label class="flex items-center gap-2 text-sm text-ink-500 cursor-pointer">
                    <input type="checkbox" name="remember" id="remember" class="w-4 h-4 rounded border-ink-200 text-brand-600 focus:ring-brand-600">
                    Ingat saya
                </label>
                <button type="submit" class="pf-btn pf-btn-primary pf-btn-block min-h-[48px]">Masuk</button>
            </form>
        </div>

        <p class="mt-6 text-center text-sm text-ink-400">
            Belum punya akun?
            <a href="{{ route('portal.register') }}" class="text-brand-600 font-semibold hover:text-brand-700">Daftar di sini</a>
        </p>
    </div>
</div>
</body>
</html>
