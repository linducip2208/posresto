<?php

namespace Tests\Feature;

use App\Models\SystemSetting;
use App\Support\HtmlSanitizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Landing page dapat diatur via CMS (Website & Brand → Pengaturan Website):
 * teks hero + visibilitas section + angka statistik.
 */
class LandingCmsTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_merender_bawaan(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Solusi Lengkap untuk Bisnis Restoran', false)
            ->assertSee('Aplikasi Kasir Restoran', false)
            ->assertSee('id="harga"', false)
            ->assertSee('Kenapa POS Resto');
    }

    public function test_hero_kustom_tampil_dan_disanitasi(): void
    {
        // Jalur simpan admin membersihkan judul via HtmlSanitizer::cleanInline.
        $dirty = 'Judul <script>alert(1)</script><br><span class="x" onclick="evil()">Baru</span>';
        SystemSetting::setValue('landing_hero_badge', 'Toko Saya — Hebat');
        SystemSetting::setValue('landing_hero_title', HtmlSanitizer::cleanInline($dirty));
        SystemSetting::setValue('landing_hero_subtitle', 'Sub kustom');
        SystemSetting::setValue('landing_tagline', 'Tagline kustom');

        $response = $this->get('/')->assertOk();
        $response->assertSee('Toko Saya — Hebat', false);
        $response->assertSee('Sub kustom', false);
        $response->assertSee('Tagline kustom', false);
        $response->assertDontSee('alert(1)', false);
        $response->assertDontSee('evil()', false);
        $response->assertSee('>Baru</span>', false);
        $response->assertSee('Baru', false);
    }

    public function test_section_bisa_disembunyikan(): void
    {
        SystemSetting::setValue('landing_show_pricing', '0');
        SystemSetting::setValue('landing_show_faq', '0');
        SystemSetting::setValue('landing_show_stats', '0');
        SystemSetting::setValue('landing_show_testimonials', '0');
        SystemSetting::setValue('landing_show_press', '0');

        $this->get('/')
            ->assertOk()
            ->assertDontSee('id="harga"', false)
            ->assertDontSee('Kenapa POS Resto')
            ->assertDontSee('Kenapa Memilih Kami')
            ->assertDontSee('Diliput Oleh')
            ->assertDontSee('Pertanyaan Umum');
        // Hero tetap ada.
        $this->get('/')->assertSee('Mulai Sekarang');
    }

    public function test_tanpa_klaim_angka_palsu(): void
    {
        // Angka statistik CMS lama tidak lagi dirender sebagai klaim publik.
        SystemSetting::setValue('landing_stat_1', '7500');

        $this->get('/')->assertOk()->assertDontSee('data-target="7500"', false);
    }

    /**
     * Kepatuhan §15: standalone, tanpa SaaS pricing / testimoni fiktif /
     * liputan fiktif. CTA wajib: Beli Lisensi, Konsultasi, Lihat Demo.
     */
    public function test_standalone_tanpa_saas_atau_klaim_fiktif(): void
    {
        $res = $this->get('/')->assertOk();

        foreach (['Starter', 'Growth', 'Enterprise', '/bulan</span>', 'Rp 299K', 'Rp 0<', 'Coba 14 Hari', 'Mulai Gratis', 'lowPrice', 'Budi Santoso', 'Sari Rasa', 'Diliput Oleh', 'DailySocial', 'TechInAsia'] as $needle) {
            $res->assertDontSee($needle, false);
        }

        $res->assertSee('Beli Lisensi', false)
            ->assertSee('Konsultasi', false)
            ->assertSee('Lihat Demo', false)
            ->assertSee('sekali bayar', false)
            ->assertSee('"price": "4999000"', false);
    }

    public function test_nav_mobile_dan_harga_bersyarat(): void
    {
        $this->get('/')->assertOk()->assertSee('aria-label="Menu navigasi"', false);

        SystemSetting::setValue('landing_show_pricing', '0');

        $response = $this->get('/')->assertOk();
        $response->assertDontSee('href="#harga"', false);
    }

    public function test_clean_inline_aman(): void
    {
        $out = HtmlSanitizer::cleanInline('A<br><span class="t" style="color:red" onclick="x()">B</span><script>z()</script>');

        $this->assertStringContainsString('<br>', $out);
        $this->assertStringContainsString('<span class="t"', $out);
        $this->assertStringNotContainsString('<script>', $out);
        $this->assertStringNotContainsString('onclick', $out);
    }
}
