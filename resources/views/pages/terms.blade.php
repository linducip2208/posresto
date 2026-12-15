<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Syarat &amp; Ketentuan — {{ \App\Services\BrandService::name() }}</title>
    <meta name="description" content="Syarat dan ketentuan penggunaan {{ \App\Services\BrandService::name() }}: lisensi source code, pembayaran, dukungan, dan batasan tanggung jawab.">
    <link rel="canonical" href="{{ config('app.url') }}/terms">
    <meta property="og:title" content="Syarat &amp; Ketentuan — {{ \App\Services\BrandService::name() }}">
    <meta property="og:description" content="Syarat dan ketentuan penggunaan {{ \App\Services\BrandService::name() }}: lisensi source code, pembayaran, dukungan, dan batasan tanggung jawab.">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ config('app.url') }}/terms">
    <meta property="og:image" content="{{ config('app.url') }}/brand/logo-posresto.png">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="Syarat &amp; Ketentuan — {{ \App\Services\BrandService::name() }}">
    <meta name="twitter:description" content="Syarat dan ketentuan penggunaan {{ \App\Services\BrandService::name() }}: lisensi source code, pembayaran, dukungan, dan batasan tanggung jawab.">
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
                <div class="pf-nav-links hidden md:flex">
                    <a href="{{ route('home') }}">Beranda</a>
                    <a href="{{ route('blog.index') }}">Blog</a>
                    <a href="/docs">Dokumentasi</a>
                    <a href="{{ route('faq') }}">FAQ</a>
                    <a href="{{ route('terms') }}" class="is-active">Ketentuan</a>
                </div>
                <a href="{{ route('login') }}" class="pf-btn pf-btn-primary pf-btn-sm">Masuk</a>
            </div>
        </div>
    </nav>

    <section class="pf-public-hero py-14 sm:py-18">
        <div class="pf-shell max-w-3xl text-center">
            <div class="text-[11px] font-bold uppercase tracking-[0.16em] text-white/50">Legal</div>
            <h1 class="pf-title text-white text-4xl sm:text-5xl mt-3">Syarat &amp; Ketentuan</h1>
            <p class="text-white/60 text-base sm:text-lg mt-4">Terakhir diperbarui: {{ config('app.privacy_effective_date') }}. Berlaku untuk penggunaan situs dan pembelian source code.</p>
        </div>
    </section>

    <div class="max-w-3xl mx-auto px-4 py-16">
        <div class="pf-card p-8 md:p-10 space-y-8 leading-relaxed text-ink-600">
            <section>
                <h2 class="text-xl font-bold text-ink-900 mb-3">1. Definisi</h2>
                <p>"Aplikasi" berarti source code dan sistem POS Resto beserta dokumentasinya. "Pembeli" berarti pihak yang membeli lisensi source code. "Kami" berarti penyedia/penjual resmi POS Resto.</p>
            </section>
            <section>
                <h2 class="text-xl font-bold text-ink-900 mb-3">2. Lisensi source code</h2>
                <ul class="list-disc pl-5 space-y-2">
                    <li>Pembelian memberikan lisensi <strong>sekali bayar (lifetime)</strong> untuk digunakan dan dimodifikasi sesuai kebutuhan bisnis Pembeli, termasuk instalasi di server sendiri (self-hosted).</li>
                    <li>Lisensi bersifat non-eksklusif dan tidak dapat dialihkan tanpa persetujuan tertulis dari Kami.</li>
                    <li>Dilarang menjual kembali, mendistribusikan ulang, mempublikasikan, atau membagikan source code (baik gratis maupun berbayar) kepada pihak ketiga dalam bentuk apa pun.</li>
                    <li>Atribusi/hak cipta yang melekat pada kode tidak boleh dihapus.</li>
                </ul>
            </section>
            <section>
                <h2 class="text-xl font-bold text-ink-900 mb-3">3. Harga &amp; pembayaran</h2>
                <p>Harga tercantum pada halaman harga resmi dan dapat berubah sewaktu-waktu tanpa mengurangi hak Pembeli yang sudah membayar. Pembayaran dilakukan melalui kanal yang disepakati; lisensi/file diserahkan setelah pembayaran terkonfirmasi.</p>
            </section>
            <section>
                <h2 class="text-xl font-bold text-ink-900 mb-3">4. Pengembalian dana</h2>
                <p>Karena sifat produk berupa barang digital yang dapat disalin, <strong>pembayaran yang sudah dilakukan tidak dapat dikembalikan</strong> kecuali disepakati lain secara tertulis. Pastikan Anda telah melihat demo dan memahami fitur sebelum membeli.</p>
            </section>
            <section>
                <h2 class="text-xl font-bold text-ink-900 mb-3">5. Dukungan &amp; pembaruan</h2>
                <p>Pembeli berhak atas panduan instalasi melalui dokumentasi di halaman <a href="/docs" class="text-brand-600 hover:underline font-medium">/docs</a>. Bantuan instalasi dan kustomisasi lanjutan dapat dikenakan biaya jasa terpisah sesuai kesepakatan. Pembaruan (update) diberikan sesuai kebijakan rilis Kami.</p>
            </section>
            <section>
                <h2 class="text-xl font-bold text-ink-900 mb-3">6. Penggunaan yang dilarang</h2>
                <ul class="list-disc pl-5 space-y-2">
                    <li>Melanggar hukum, meretas, atau mengganggu keamanan sistem pihak mana pun.</li>
                    <li>Menggunakan Aplikasi untuk aktivitas penipuan, pencucian uang, atau konten ilegal.</li>
                    <li>Mengklaim Aplikasi sebagai karya sendiri atau menghapus lisensi/hak cipta.</li>
                </ul>
            </section>
            <section>
                <h2 class="text-xl font-bold text-ink-900 mb-3">7. Tanpa jaminan &amp; batas tanggung jawab</h2>
                <p>Aplikasi disediakan <strong>"sebagaimana adanya"</strong>. Sejauh diizinkan hukum, Kami tidak bertanggung jawab atas kerugian tidak langsung, kehilangan keuntungan, atau kehilangan data akibat penggunaan/modifikasi Aplikasi oleh Pembeli. Tanggung jawab total Kami terbatas pada nilai yang Pembeli bayarkan.</p>
            </section>
            <section>
                <h2 class="text-xl font-bold text-ink-900 mb-3">8. Privasi</h2>
                <p>Pengumpulan dan penggunaan data pribadi tunduk pada <a href="{{ route('privacy') }}" class="text-brand-600 hover:underline font-medium">Kebijakan Privasi</a> kami.</p>
            </section>
            <section>
                <h2 class="text-xl font-bold text-ink-900 mb-3">9. Perubahan &amp; hukum yang berlaku</h2>
                <p>Kami dapat memperbarui halaman ini; tanggal pembaruan tercantum di atas. Syarat ini diatur oleh hukum Republik Indonesia dan sengketa diselesaikan secara musyawarah terlebih dahulu. Pertanyaan: hubungi kami via halaman <a href="{{ route('contact') }}" class="text-brand-600 hover:underline font-medium">Kontak</a>.</p>
            </section>
        </div>
    </div>

    <footer class="pf-footer">
        <div class="pf-shell py-8 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-ink-400">
            <span>&copy; {{ date('Y') }} {{ \App\Services\BrandService::name() }} &middot; Powered by Laravel</span>
            <span class="flex gap-5">
                <a href="{{ route('privacy') }}" class="hover:text-brand-600">Kebijakan Privasi</a>
                <a href="{{ route('terms') }}" class="hover:text-brand-600">Syarat &amp; Ketentuan</a>
                <a href="{{ route('contact') }}" class="hover:text-brand-600">Kontak</a>
                <a href="{{ route('faq') }}" class="hover:text-brand-600">FAQ</a>
            </span>
        </div>
    </footer>
</body>
</html>
