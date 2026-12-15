<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kebijakan Privasi — {{ \App\Services\BrandService::name() }}</title>
    <meta name="description" content="Kebijakan privasi {{ \App\Services\BrandService::name() }} oleh {{ config('app.developer') }}: data yang kami kumpulkan, cara penggunaan, keamanan, dan hak Anda sesuai UU Pelindungan Data Pribadi.">
    <link rel="canonical" href="{{ config('app.url') }}/privacy">
    <meta property="og:title" content="Kebijakan Privasi — {{ \App\Services\BrandService::name() }}">
    <meta property="og:description" content="{{ \App\Services\BrandService::name() }} oleh {{ config('app.developer') }} tunduk pada UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi.">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ config('app.url') }}/privacy">
    <meta property="og:image" content="{{ config('app.url') }}/brand/logo-posresto.png">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="Kebijakan Privasi — {{ \App\Services\BrandService::name() }}">
    <meta name="twitter:description" content="{{ \App\Services\BrandService::name() }} oleh {{ config('app.developer') }} tunduk pada UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi.">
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
                    <a href="{{ route('privacy') }}" class="is-active">Privasi</a>
                </div>
                <a href="{{ route('login') }}" class="pf-btn pf-btn-primary pf-btn-sm">Masuk</a>
            </div>
        </div>
    </nav>

    <section class="pf-public-hero py-14 sm:py-18">
        <div class="pf-shell max-w-3xl text-center">
            <div class="text-[11px] font-bold uppercase tracking-[0.16em] text-white/50">Legal</div>
            <h1 class="pf-title text-white text-4xl sm:text-5xl mt-3">Kebijakan Privasi</h1>
            <p class="text-white/60 text-base sm:text-lg mt-4">Terakhir diperbarui: {{ config('app.privacy_effective_date') }}. Kami tunduk pada UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi.</p>
        </div>
    </section>

    <div class="max-w-3xl mx-auto px-4 py-16">
        <div class="pf-card p-8 md:p-10 space-y-8 leading-relaxed text-ink-600">
            <section class="bg-ink-50 border border-ink-200 rounded-xl p-5">
                <h2 class="text-xl font-bold text-ink-900 mb-3">Identitas aplikasi &amp; pengembang</h2>
                <p class="mb-3">Kebijakan Privasi ini berlaku untuk aplikasi berikut yang tercantum di Google Play. Pastikan nama aplikasi dan nama pengembang di bawah ini <strong>sama persis</strong> dengan yang tercantum pada listing Google Play Anda:</p>
                <dl class="grid grid-cols-1 sm:grid-cols-[180px_1fr] gap-x-4 gap-y-2 text-sm">
                    <dt class="font-semibold text-ink-900">Nama aplikasi</dt>
                    <dd>{{ \App\Services\BrandService::name() }}</dd>
                    <dt class="font-semibold text-ink-900">Paket Android</dt>
                    <dd><code class="bg-ink-100 px-1.5 py-0.5 rounded">{{ config('app.android_package') }}</code></dd>
                    <dt class="font-semibold text-ink-900">Pengembang</dt>
                    <dd>{{ config('app.developer') }}</dd>
                    <dt class="font-semibold text-ink-900">Listing Google Play</dt>
                    <dd><a href="{{ config('app.play_url') }}" class="text-brand-600 hover:underline font-medium break-all">{{ config('app.play_url') }}</a></dd>
                    <dt class="font-semibold text-ink-900">Kontak privasi</dt>
                    <dd><a href="mailto:{{ config('app.support_email') }}" class="text-brand-600 hover:underline font-medium">{{ config('app.support_email') }}</a></dd>
                    <dt class="font-semibold text-ink-900">Situs / kebijakan ini</dt>
                    <dd><a href="{{ config('app.url') }}/privacy" class="text-brand-600 hover:underline font-medium break-all">{{ config('app.url') }}/privacy</a></dd>
                </dl>
                <p class="mt-3 text-sm italic border-t border-ink-200 pt-3">This Privacy Policy applies to the app “{{ \App\Services\BrandService::name() }}” (Android package <code>{{ config('app.android_package') }}</code>) published by “{{ config('app.developer') }}” on Google Play. Privacy contact: {{ config('app.support_email') }}.</p>
            </section>
            <section>
                <h2 class="text-xl font-bold text-ink-900 mb-3">1. Data yang kami kumpulkan</h2>
                <ul class="list-disc pl-5 space-y-2">
                    <li><strong>Data akun:</strong> nama, email, nomor telepon, dan peran/outlet Anda saat menggunakan aplikasi.</li>
                    <li><strong>Data transaksi bisnis Anda:</strong> menu, order, penjualan, pembelian bahan, stok, pelanggan, dan pemasok yang Anda kelola di dalam aplikasi. Untuk instalasi self-hosted, data ini tersimpan 100% di server Anda sendiri dan tidak kami akses.</li>
                    <li><strong>Data aplikasi Android (sesuai Data Safety):</strong> aplikasi kasir Android dapat meminta akses kamera (scan barcode), penyimpanan/file &amp; foto media (struk, logo, lampiran), Bluetooth (printer thermal), dan koneksi internet untuk sinkronisasi ke server Anda. Tidak ada pelacakan iklan pihak ketiga.</li>
                    <li><strong>Data kontak penjualan:</strong> nama, email/nomor WhatsApp yang Anda berikan saat bertanya tentang pembelian source code atau meminta demo.</li>
                    <li><strong>Data teknis:</strong> log akses dasar (alamat IP, jenis browser/perangkat, halaman dikunjungi) untuk keamanan dan analitik situs.</li>
                </ul>
            </section>
            <section>
                <h2 class="text-xl font-bold text-ink-900 mb-3">2. Cara kami menggunakan data</h2>
                <ul class="list-disc pl-5 space-y-2">
                    <li>Menyediakan, mengoperasikan, dan memelihara layanan/aplikasi.</li>
                    <li>Merespons pertanyaan penjualan, demo, dan dukungan teknis.</li>
                    <li>Meningkatkan keamanan, mencegah penyalahgunaan, dan memenuhi kewajiban hukum.</li>
                    <li>Kami <strong>tidak menjual</strong> data pribadi Anda kepada pihak ketiga.</li>
                </ul>
            </section>
            <section>
                <h2 class="text-xl font-bold text-ink-900 mb-3">3. Penyimpanan &amp; keamanan</h2>
                <p>Data situs dilindungi dengan enkripsi koneksi (HTTPS), kontrol akses berbasis peran, dan audit trail. Backup database dapat dijadwalkan otomatis. Untuk instalasi self-hosted di server Anda, tanggung jawab keamanan infrastruktur ada pada Anda; kami menyediakan panduan pengerasan (hardening) pada dokumentasi.</p>
            </section>
            <section>
                <h2 class="text-xl font-bold text-ink-900 mb-3">4. Berbagi data</h2>
                <p>Kami hanya membagikan data kepada pihak ketiga sejauh diperlukan untuk menjalankan layanan (misalnya penyedia hosting, payment gateway yang Anda konfigurasi sendiri) atau ketika diwajibkan oleh peraturan perundang-undangan yang berlaku.</p>
            </section>
            <section>
                <h2 class="text-xl font-bold text-ink-900 mb-3">5. Cookie</h2>
                <p>Situs ini menggunakan cookie esensial untuk login dan preferensi sesi. Kami tidak menggunakan cookie pelacakan iklan pihak ketiga. Anda dapat menonaktifkan cookie melalui pengaturan browser, namun sebagian fungsi login mungkin terganggu.</p>
            </section>
            <section>
                <h2 class="text-xl font-bold text-ink-900 mb-3">6. Hak Anda &amp; penghapusan data</h2>
                <p>Sesuai UU Pelindungan Data Pribadi, Anda berhak meminta akses, koreksi, pembatasan, penghapusan, dan penarikan persetujuan atas data pribadi Anda. Ajukan permintaan melalui halaman <a href="{{ route('contact') }}" class="text-brand-600 hover:underline font-medium">Kontak</a> atau email ke <a href="mailto:{{ config('app.support_email') }}" class="text-brand-600 hover:underline font-medium">{{ config('app.support_email') }}</a> dan kami akan menindaklanjuti maksimal 14 hari kerja. Permintaan penghapusan akun beserta datanya dapat diajukan melalui email yang sama dengan subjek “Hapus Akun {{ \App\Services\BrandService::name() }}”.</p>
            </section>
            <section>
                <h2 class="text-xl font-bold text-ink-900 mb-3">7. Retensi data</h2>
                <p>Data kontak penjualan disimpan selama diperlukan untuk tujuan pengumpulan atau sesuai kewajiban hukum, lalu dihapus atau dianonimkan. Data di instalasi self-hosted Anda sepenuhnya berada di bawah kendali Anda.</p>
            </section>
            <section>
                <h2 class="text-xl font-bold text-ink-900 mb-3">8. Anak di bawah umur</h2>
                <p>Aplikasi {{ \App\Services\BrandService::name() }} ditujukan untuk pelaku usaha dan tidak ditujukan untuk anak di bawah umur 13 tahun. Kami tidak secara sadar mengumpulkan data anak.</p>
            </section>
            <section>
                <h2 class="text-xl font-bold text-ink-900 mb-3">9. Perubahan kebijakan</h2>
                <p>Kami dapat memperbarui halaman ini sewaktu-waktu. Tanggal pembaruan selalu tercantum di bagian atas. Penggunaan berkelanjutan atas layanan setelah perubahan berarti Anda menyetujuinya.</p>
            </section>
            <section class="bg-ink-50 border border-ink-200 rounded-xl p-5 text-sm">
                <h2 class="text-base font-bold text-ink-900 mb-2">Kontak pengembang</h2>
                <p>{{ config('app.developer') }} — aplikasi {{ \App\Services\BrandService::name() }} ({{ config('app.android_package') }}). Email privasi &amp; dukungan: <a href="mailto:{{ config('app.support_email') }}" class="text-brand-600 hover:underline font-medium">{{ config('app.support_email') }}</a>. Kebijakan ini tersedia di <a href="{{ config('app.url') }}/privacy" class="text-brand-600 hover:underline font-medium">{{ config('app.url') }}/privacy</a> dan tautan yang sama dicantumkan pada kolom Privacy Policy di Play Console serta di dalam aplikasi.</p>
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
