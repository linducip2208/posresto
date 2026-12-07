<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Rebrand konten blog demo: artikel & kategori era retail → resto.
 * Hanya baris yang MASIH mengandung marker retail yang diubah
 * (guard LIKE '%POS Retail%'); konten yang sudah dikustom user aman.
 */
return new class extends Migration
{
    private function categories(): array
    {
        return [
            'tips-bisnis-retail' => ['Tips Bisnis Resto', 'tips-bisnis-resto', 'Tips dan trik menjalankan bisnis restoran yang sukses dan anti rugi.'],
            'manajemen-toko' => ['Manajemen Restoran', 'manajemen-restoran', 'Panduan mengelola operasional restoran sehari-hari.'],
            'strategi-penjualan' => ['Strategi Omzet Resto', 'strategi-omzet-resto', 'Strategi meningkatkan omzet dan loyalitas pelanggan restoran.'],
            'teknologi-retail' => ['Teknologi Resto', 'teknologi-resto', 'Peran teknologi dalam modernisasi bisnis kuliner.'],
        ];
    }

    private function posts(): array
    {
        $now = now();
        $p = static function (string $title, string $slug, string $excerpt, string $content, string $metaTitle, string $metaDesc, int $days) use ($now) {
            return [
                'title' => $title, 'slug' => $slug, 'excerpt' => $excerpt, 'content' => $content,
                'meta_title' => $metaTitle, 'meta_description' => $metaDesc,
                'is_published' => true, 'published_at' => $now->copy()->subDays($days),
            ];
        };

        return [
            '5-strategi-mengelola-stok-barang' => $p(
                '5 Strategi Mengelola Stok Bahan Baku Agar Dapur Tidak Berhenti',
                '5-strategi-mengelola-stok-bahan-baku',
                'Bahan habis saat jam ramai bisa bikin dapur berhenti. Simak 5 strategi jitu mengelola stok bahan baku restoran Anda.',
                '<p>Salah satu masalah terbesar dalam bisnis restoran adalah manajemen bahan baku. Ayam habis saat jam makan siang, atau sayur layu karena overstock — keduanya menggerogoti profit.</p><h3>1. Terapkan Sistem Minimum Stock per Bahan</h3><p>Tentukan batas minimum (reorder point) untuk setiap bahan baku. Ketika stok menyentuh batas minimum, segera buat Purchase Order ke supplier. Aplikasi POS Resto memiliki fitur low stock alert yang otomatis memberi notifikasi saat stok bahan di bawah threshold.</p><h3>2. Analisis Menu Fast-Moving vs Slow-Moving</h3><p>Kategorikan menu berdasarkan kecepatan penjualan. Menu laris butuh stok bahan lebih banyak dan frekuensi belanja lebih sering. Menu yang jarang dipesan, kecilkan porsi belanjanya atau pertimbangkan hapus dari menu.</p><h3>3. Lakukan Stock Opname Bahan Rutin</h3><p>Selisih stok sistem vs fisik adalah hal biasa di dapur — tumpahan, porsi tidak standar, atau penyusutan. Lakukan stock opname berkala: harian untuk bahan mahal (daging, seafood), mingguan untuk bahan kering.</p><h3>4. Gunakan Data Historis untuk Belanja</h3><p>Jangan hanya mengandalkan feeling. Gunakan data penjualan historis untuk memprediksi kebutuhan bahan, terutama menjelang akhir pekan, libur panjang, atau bulan puasa/Lebaran.</p><h3>5. Terapkan FIFO/FEFO dan Pantau Kedaluwarsa</h3><p>Bahan yang datang duluan dipakai duluan; yang paling cepat kedaluwarsa diprioritaskan. POS Resto melacak batch dan tanggal kedaluwarsa tiap bahan sehingga waste bisa ditekan.</p>',
                '5 Strategi Mengelola Stok Bahan Baku Resto - POS Resto',
                'Pelajari 5 strategi jitu mengelola stok bahan baku restoran agar dapur tidak berhenti dan waste minimal.',
                30
            ),
            'cara-menentukan-harga-jual-menguntungkan' => $p(
                'Food Cost: Cara Menghitung dan Menjaga Margin Tiap Menu',
                'food-cost-cara-menghitung-margin-menu',
                'Food cost bocor sedikit saja bisa menghabiskan laba sebulan. Pelajari cara menghitung food cost per menu dan menjaganya tetap sehat.',
                '<p>Food cost = total biaya bahan baku per porsi dibagi harga jual. Standar sehat untuk restoran umumnya 25-35%. Di atas itu, Anda kerja bakti untuk supplier.</p><h3>Rumus Dasar Food Cost</h3><p>Food Cost % = (Biaya Bahan per Porsi / Harga Jual) x 100. Contoh: Nasi goreng berbiaya bahan Rp 8.000 dijual Rp 25.000 = food cost 32%. Sehat.</p><h3>Hitung Semua Sampai Detail Kecil</h3><p>Jangan lupakan minyak, gas, bumbu, dan kemasan takeaway. POS Resto menghitung food cost otomatis dari resep: tiap bahan x harga beli + toleransi waste, dibagi yield porsi.</p><h3>Monitor & Sesuaikan</h3><p>Harga bahan naik? Segera cek ulang food cost tiap menu terdampak. Pilihannya: naikkan harga, kecilkan porsi, ganti supplier, atau hapus menu yang marginnya sudah tidak masuk akal — semua berdasarkan data, bukan asumsi.</p>',
                'Food Cost Resto: Cara Menghitung & Menjaga Margin - POS Resto',
                'Panduan lengkap menghitung food cost per menu restoran dan strategi menjaganya tetap sehat.',
                25
            ),
            'checklist-buka-tutup-toko' => $p(
                'Checklist Buka Tutup Restoran yang Wajib Dilakukan Setiap Hari',
                'checklist-buka-tutup-restoran',
                'Disiplin operasional dimulai dari SOP buka dan tutup restoran. Berikut checklist lengkap yang bisa Anda terapkan di dapur dan kasir.',
                '<h3>Checklist Buka Restoran</h3><ol><li>Datang 30-45 menit sebelum jam buka</li><li>Nyalakan semua perangkat: kasir, printer struk, KDS dapur</li><li>Login ke aplikasi POS Resto dan buka shift</li><li>Hitung saldo kas awal (cash drawer opening balance)</li><li>Cek mise en place: bumbu, sambal, es, gas, dan bahan prep</li><li>Pastikan KDS dan printer dapur online</li><li>Bersihkan area kasir, meja, dan toilet tamu</li></ol><h3>Checklist Tutup Restoran</h3><ol><li>Hitung fisik uang di cash drawer</li><li>Cocokkan dengan total transaksi di sistem</li><li>Catat selisih (jika ada) dan laporkan ke manager</li><li>Tutup shift di aplikasi POS Resto</li><li>Simpan sisa bahan prep sesuai standar (label tanggal)</li><li>Matikan kompor, exhaust, dan semua perangkat</li><li>Kunci semua akses dan aktifkan alarm</li></ol><p>Dengan fitur Shift Management di POS Resto, semua aktivitas buka-tutup tercatat rapi dan bisa diaudit kapan saja.</p>',
                'Checklist Buka Tutup Restoran - POS Resto',
                'Checklist lengkap SOP buka dan tutup restoran untuk menjaga disiplin operasional dapur dan kasir.',
                20
            ),
            'cara-rekrut-dan-latih-kasir-handal' => $p(
                'Cara Rekrut dan Latih Waiter, Kasir, dan Koki yang Handal',
                'cara-rekrut-dan-latih-waiter-kasir-koki',
                'Tim resto adalah wajah bisnis Anda. Pelajari cara merekrut dan melatih waiter, kasir, dan koki yang cepat, teliti, dan ramah.',
                '<p>Waiter yang ramah bikin tamu balik lagi; koki yang konsisten bikin rasa tidak berubah-ubah. Rekrutmen yang benar menghemat biaya training berulang.</p><h3>Kriteria Rekrutmen</h3><p>Cari kandidat dengan: kejujuran tinggi, ketahanan fisik untuk jam sibuk, komunikasi ramah, dan mau belajar sistem kasir/dapur digital.</p><h3>Training 3 Hari</h3><p>Hari 1: Pengenalan menu, resep standar, dan alur dapur (KDS). Hari 2: Operasional POS (order meja, split bill, payment, QR ordering). Hari 3: Handling komplain + upselling (tawarkan dessert/minuman) + simulasi jam ramai.</p><h3>Evaluasi Berkala</h3><p>Gunakan data dari POS Resto: penjualan per waiter/pelayan, rata-rata waktu sajian per koki, akurasi cash drawer per kasir. Performa terbaik bisa diberi insentif atau komisi.</p>',
                'Cara Rekrut dan Latih Tim Resto - POS Resto',
                'Panduan merekrut dan melatih waiter, kasir, dan koki restoran yang handal dan konsisten.',
                18
            ),
            'program-loyalitas-pelanggan-investasi-kecil' => $p(
                'Program Loyalitas Resto: Bikin Tamu Balik Lagi Tanpa Iklan Mahal',
                'program-loyalitas-resto-bikin-tamu-balik',
                'Mendatangkan tamu baru 5x lebih mahal daripada membuat tamu lama kembali. Bangun program loyalitas yang efektif untuk restoran Anda.',
                '<p>Fakta bisnis: meningkatkan retensi pelanggan sebesar 5% bisa meningkatkan profit hingga 25-95%. Untuk resto, tamu puas = promosi gratis dari mulut ke mulut.</p><h3>Model Point-Based Loyalty</h3><p>Tamu mendapat poin setiap makan. Contoh: setiap Rp 10.000 = 1 poin. 100 poin bisa ditukar 1 menu gratis. POS Resto menghitung loyalty points otomatis per transaksi - tanpa input manual.</p><h3>Membership Tier</h3><p>Buat jenjang: Reguler, Member, VIP. Setiap tier dapat benefit berbeda: diskon khusus, free dessert, prioritas reservasi. POS Resto support tier membership otomatis berdasarkan total belanja.</p><h3>Promo Tematik Kuliner</h3><p>Manfaatkan momen: paket buka puasa, promo Imlek, buy 1 get 1 minuman di jam sepi, lunch package hemat. Variasikan promo agar tamu tidak bosan dan jam sepi tetap terisi.</p>',
                'Program Loyalitas Resto - POS Resto',
                'Bangun program loyalitas restoran dengan point system, membership tier, dan promo tematik di POS Resto.',
                15
            ),
            'upselling-cross-selling-tingkatkan-omzet' => $p(
                'Upselling di Restoran: Naikkan Omzet Tiap Meja Tanpa Tambah Tamu',
                'upselling-restoran-naikkan-omzet-tiap-meja',
                'Satu kalimat tawaran yang tepat bisa menaikkan nilai tiap meja 20-40%. Pelajari teknik upselling yang sopan dan efektif di restoran.',
                '<p>Upselling = menawarkan versi lebih besar atau tambahan dari pesanan yang sama. Di restoran, ini terasa natural karena tamu memang sedang menikmati makanan.</p><h3>Contoh Up-Selling Resto</h3><p>Tamu pesan ayam goreng -> tawarkan paket nasi + es teh (hemat Rp 3.000). Tamu pesan kopi panas -> tawarkan ukuran large atau tambah extra shot.</p><h3>Contoh Cross-Selling Resto</h3><p>Tamu pesan nasi goreng -> tawarkan sate pendamping + kerupuk. Tamu pesan 2 porsi untuk berdua -> tawarkan dessert untuk pencuci mulut. Tamu takeaway banyak -> tawarkan sambal kemasan.</p><h3>Pakai Data Menu</h3><p>POS Resto mencatat menu apa yang sering dipesan bersamaan. Latih waiter merekomendasikan pairing terlaris - bukan asal tawarkan, tapi berdasarkan data dapur Anda sendiri.</p>',
                'Upselling Restoran - POS Resto',
                'Teknik upselling dan cross-selling untuk meningkatkan omzet restoran tiap meja tanpa tambah tamu.',
                12
            ),
            'laporan-keuangan-untuk-pemilik-toko' => $p(
                'Laporan Keuangan untuk Pemilik Resto: Yang Perlu Anda Pantau',
                'laporan-keuangan-untuk-pemilik-resto',
                'Tidak perlu jadi akuntan untuk membaca laporan restoran. Ini 3 laporan penting yang wajib dipantau pemilik resto setiap bulan.',
                '<h3>1. Laporan Penjualan per Channel</h3><p>Pantau: total omzet, jumlah porsi, rata-rata nilai per meja, dan menu terlaris — pisahkan dine-in, takeaway, delivery, dan QR ordering. Jika ada anomali (misal omzet turun di akhir pekan), segera investigasi.</p><h3>2. Laporan Laba Rugi + Food Cost</h3><p>Pendapatan - HPP (dari BOM resep) = Laba Kotor. Laba Kotor - Biaya Tetap (gaji, sewa, listrik) = Laba Bersih. POS Resto menghitung HPP otomatis dari food cost tiap menu dan memposting biaya rutin tiap tanggal 1.</p><h3>3. Titik Impas (BEP)</h3><p>Berapa minimal omzet agar tidak rugi? BEP = biaya tetap / margin kontribusi. POS Resto menampilkan BEP rupiah + porsi + progress per outlet, sehingga target penjualan tiap bulan jelas angkanya.</p><h3>Tips: Review Rutin</h3><p>Jadwalkan review laporan setiap awal bulan bersama manager. 30 menit cukup untuk baca 3 laporan di atas dan ambil keputusan cepat.</p>',
                'Laporan Keuangan Pemilik Resto - POS Resto',
                'Tiga laporan penting yang wajib dipantau pemilik restoran: penjualan per channel, P&L + food cost, dan titik impas.',
                10
            ),
            'pos-cloud-vs-lokal' => $p(
                'Sistem Kasir Resto: Pilih yang Paham Dapur, Bukan Sekadar Kasir',
                'sistem-kasir-resto-paham-dapur',
                'Kasir resto beda dengan kasir toko: ada meja, dapur, resep, dan jam ramai. Pilih sistem yang memang dibangun untuk restoran.',
                '<h3>Kenapa Kasir Biasa Tidak Cukup</h3><p>Kasir toko hanya mencatat barang keluar. Resto butuh: order per meja, tiket otomatis ke dapur (KDS), resep yang mengurangi stok bahan, split bill, dan laporan food cost. Tanpa itu, dapur kacau dan food cost bocor.</p><h3>Cloud vs Self-Hosted</h3><p><strong>Cloud:</strong> praktis, tapi langganan bulanan selamanya dan data di server orang.<br><strong>Self-hosted:</strong> data milik sendiri, tanpa biaya bulanan setelah beli, butuh server sendiri.</p><h3>POS Resto: The Best of Both Worlds</h3><p>POS Resto adalah aplikasi kasir resto self-hosted: floor plan meja, KDS per stasiun, QR ordering, resep & food cost, multi-outlet real-time. Install di server sendiri (VPS atau laptop untuk single outlet). Beli source code sekali, pakai selamanya — tanpa biaya bulanan.</p>',
                'Sistem Kasir Resto yang Paham Dapur - POS Resto',
                'Kenapa restoran butuh kasir khusus resto: meja, KDS, resep, food cost. POS Resto self-hosted sekali bayar.',
                8
            ),
            'integrasi-payment-gateway' => $p(
                'Multi-Pembayaran di Resto: QRIS, Split Bill, dan Service Charge Otomatis',
                'multi-pembayaran-resto-qris-split-bill',
                'Satu meja bayar patungan pakai QRIS + tunai? Split bill dan service charge otomatis bikin kasir tidak pusing.',
                '<p>Restoran modern butuh lebih dari tunai: QRIS, transfer, kartu, plus patungan (split bill) dan service charge. Kasir yang menghitung manual rawan salah dan antrean menumpuk.</p><h3>Kenapa Harus Otomatis?</h3><ol><li>Tamu patungan makin umum — split per item harus tepat</li><li>Service charge & pajak dihitung konsisten</li><li>Semua metode tercatat otomatis, kas cocok setiap tutup shift</li><li>Data pembayaran siap dianalisis (jam ramai bayar pakai apa?)</li></ol><h3>POS Resto: Split Bill + Multi-Payment</h3><p>POS Resto mendukung split bill per item, service charge otomatis, dan banyak metode bayar dalam satu transaksi: Tunai, QRIS, transfer, kartu. Kembalian dan kurang bayar dihitung sistem — kasir tinggal fokus melayani tamu.</p>',
                'Multi-Pembayaran Resto: QRIS & Split Bill - POS Resto',
                'Split bill, service charge otomatis, dan multi-pembayaran QRIS di restoran dengan POS Resto.',
                5
            ),
            'anti-fraud-toko-retail' => $p(
                'Anti-Fraud di Restoran: Cegah Kecurangan Kasir, Waiter, dan Dapur',
                'anti-fraud-restoran-cegah-kecurangan',
                'Diskon fiktif, void diam-diam, porsi dobel untuk teman — kecurangan di resto sulit terlihat. Terapkan 7 langkah anti-fraud ini.',
                '<h3>Jenis Kecurangan di Resto</h3><ol><li>Order tidak dimasukkan sistem (uang masuk kantong)</li><li>Diskon tidak sah untuk teman/keluarga</li><li>Void/batal item fiktif setelah tamu bayar penuh</li><li>Porsi lebih untuk kenalan (food cost jebol)</li><li>Bahan dibawa pulang</li><li>Kolusi kasir + waiter (bagi hasil diskon)</li></ol><h3>7 Langkah Anti-Fraud Resto</h3><ol><li><strong>Setiap user login sendiri</strong> - jangan sharing akun kasir/waiter</li><li><strong>Batas diskon per peran + approval manager</strong> - POS Resto menolak diskon over-limit tanpa persetujuan tercatat</li><li><strong>Void wajib approval</strong> - pembatalan item oleh kasir/gudang harus disetujui owner/manager</li><li><strong>Hitung laci tiap tutup shift</strong> - cocokkan fisik vs sistem</li><li><strong>Audit log otomatis</strong> - setiap create/update/delete tercatat lengkap dengan user ID</li><li><strong>Stock opname bahan mahal mendadak</strong> - jangan terjadwal</li><li><strong>Pantau varian food cost</strong> - teoritis vs aktual melebar = ada yang bocor</li></ol><p>POS Resto menyediakan batas diskon per peran, approval void, audit trail lengkap, dan laporan varian food cost. Kecurangan jadi sulit dilakukan dan mudah dideteksi.</p>',
                'Anti-Fraud Restoran - POS Resto',
                '7 langkah mencegah kecurangan kasir, waiter, dan dapur di restoran dengan approval, audit trail, dan varian food cost.',
                3
            ),
        ];
    }

    public function up(): void
    {
        foreach ($this->categories() as $oldSlug => [$name, $slug, $desc]) {
            DB::table('blog_categories')->where('slug', $oldSlug)
                ->where(function ($q) {
                    $q->where('name', 'like', '%Retail%')->orWhere('name', 'like', '%Toko%');
                })
                ->update(['name' => $name, 'slug' => $slug, 'description' => $desc, 'updated_at' => now()]);
        }

        foreach ($this->posts() as $oldSlug => $row) {
            DB::table('blog_posts')->where('slug', $oldSlug)
                ->where('content', 'like', '%POS Retail%')
                ->update(array_merge($row, ['updated_at' => now()]));
        }
    }

    public function down(): void
    {
        // Sengaja tidak di-reverse: konten blog milik user setelah migrate.
    }
};
