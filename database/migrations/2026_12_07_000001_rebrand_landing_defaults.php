<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Rebrand POS Retail → POS Resto: perbarui nilai default lama yang sudah
 * tersimpan di system_settings (copy era retail) ke copy resto sesuai
 * mockup landing. Hanya baris yang MASIH bernilai default lama yang diubah;
 * kustomisasi user tidak disentuh.
 */
return new class extends Migration
{
    private function pairs(): array
    {
        return [
            'app_name' => ['POS Retail', 'POS Resto'],
            'hero_headline' => [
                'Solusi Kasir Modern untuk Toko Retail Anda',
                'Solusi Kasir Modern untuk Restoran Anda',
            ],
            'landing_hero_title' => [
                'Kelola Toko Lebih Mudah,<br>Lebih Cepat, Lebih Untung!',
                'Aplikasi Kasir Restoran<br><span class="text-[#2563eb]">Modern & Terlengkap</span>',
            ],
            'landing_tagline' => [
                'Satu Sistem Semua Kebutuhan Retail Anda!',
                'Satu Sistem untuk Seluruh Operasional Restoran Anda!',
            ],
            'landing_cta_primary_label' => ['Coba Gratis', 'Mulai Sekarang'],
            'landing_cta_primary_url' => ['/docs', '#harga'],
        ];
    }

    public function up(): void
    {
        foreach ($this->pairs() as $key => [$old, $new]) {
            DB::table('system_settings')
                ->where('key', $key)
                ->where('value', $old)
                ->update(['value' => $new, 'updated_at' => now()]);
        }

        // Subtitle lama (varian dash/spasi bisa beda antar instalasi) → copy mockup.
        DB::table('system_settings')
            ->where('key', 'hero_subheadline')
            ->where('value', 'like', '%scan barcode%')
            ->update(['value' => 'Kelola menu, order meja, dapur (KDS), QR ordering, inventori bahan, dan laporan food cost — semua dalam satu dashboard. Dukung multi-outlet, QR ordering, dan program loyalitas.', 'updated_at' => now()]);
        DB::table('system_settings')
            ->where('key', 'landing_hero_subtitle')
            ->where('value', 'like', '%scan barcode%')
            ->update(['value' => 'Kelola restoran lebih mudah, pesanan lebih cepat, dan bisnis lebih menguntungkan dengan POS Resto.', 'updated_at' => now()]);

        // Badge lama ("POS Retail — Mudah • Cepat • Terpercaya", varian dash/
        // bullet bisa beda encoding) → badge mockup.
        DB::table('system_settings')
            ->where('key', 'landing_hero_badge')
            ->where('value', 'like', 'POS Retail%')
            ->update(['value' => 'Solusi Lengkap untuk Bisnis Restoran', 'updated_at' => now()]);
    }

    public function down(): void
    {
        foreach ($this->pairs() as $key => [$old, $new]) {
            DB::table('system_settings')
                ->where('key', $key)
                ->where('value', $new)
                ->update(['value' => $old, 'updated_at' => now()]);
        }
    }
};
