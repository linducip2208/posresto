@php($brandName = \App\Services\BrandService::name())
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light">
    <meta name="theme-color" content="#0B1220">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <title>Daftar — {{ $brandName }}</title>
    @fonts
    @vite('resources/css/portal.css')
</head>
<body class="font-sans antialiased">
<div class="min-h-[100dvh] flex items-center justify-center px-5 py-12 bg-[#f5f6f8]">
    <div class="w-full max-w-[440px]">
        <div class="text-center mb-8">
            <a href="/" class="pf-brand justify-center">
                <span class="pf-brand-mark"><x-ti name="building-store" class="w-[18px] h-[18px]" /></span>
                <span>{{ $brandName }}</span>
            </a>
            <p class="text-sm text-ink-400 mt-2">Buat akun pelanggan baru</p>
        </div>

        <div class="pf-card p-7">
            @if ($errors->any())
                <div class="pf-alert pf-alert-danger mb-5">
                    <div>@foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>
                </div>
            @endif

            <form action="{{ route('portal.register') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label for="name" class="pf-label">Nama Lengkap</label>
                    <input type="text" name="name" id="name" value="{{ old('name') }}" placeholder="Nama Anda" required autofocus class="pf-input">
                </div>
                <div>
                    <label for="email" class="pf-label">Email</label>
                    <input type="email" name="email" id="email" value="{{ old('email') }}" placeholder="nama@email.com" required class="pf-input">
                </div>
                <div>
                    <label for="phone" class="pf-label">Nomor Telepon</label>
                    <input type="text" name="phone" id="phone" value="{{ old('phone') }}" placeholder="081234567890" required class="pf-input">
                </div>
                <div>
                    <label for="password" class="pf-label">Kata Sandi</label>
                    <input type="password" name="password" id="password" placeholder="Minimal 6 karakter" required class="pf-input">
                </div>
                <div>
                    <label for="password_confirmation" class="pf-label">Konfirmasi Kata Sandi</label>
                    <input type="password" name="password_confirmation" id="password_confirmation" placeholder="Ulangi kata sandi" required class="pf-input">
                </div>
                <button type="submit" class="pf-btn pf-btn-primary pf-btn-block min-h-[48px]">Daftar</button>
            </form>
        </div>

        <p class="mt-6 text-center text-sm text-ink-400">
            Sudah punya akun?
            <a href="{{ route('portal.login') }}" class="text-brand-600 font-semibold hover:text-brand-700">Masuk di sini</a>
        </p>
    </div>
</div>
</body>
</html>
