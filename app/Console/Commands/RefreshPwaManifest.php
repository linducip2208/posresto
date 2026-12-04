<?php

namespace App\Console\Commands;

use App\Services\BrandService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

/**
 * Tulis ulang public/manifest.json dari identitas brand aktif
 * (nama + warna tema). Dijalankan otomatis setiap brand disimpan,
 * dan manual via `php artisan app:refresh-pwa-manifest` (deploy).
 * File tetap statis agar NB serving + test aset tidak berubah.
 */
class RefreshPwaManifest extends Command
{
    protected $signature = 'app:refresh-pwa-manifest';

    protected $description = 'Regenerate public/manifest.json from the active brand identity';

    public function handle(): int
    {
        $path = public_path('manifest.json');
        if (! File::exists($path)) {
            $this->error('public/manifest.json tidak ditemukan.');

            return self::FAILURE;
        }

        $manifest = json_decode((string) File::get($path), true);
        if (! is_array($manifest)) {
            $this->error('manifest.json bukan JSON valid.');

            return self::FAILURE;
        }

        $name = (string) (BrandService::get('business_name', 'POS Retail') ?: 'POS Retail');
        $manifest['name'] = $name . ' - Kasir Modern';
        $manifest['short_name'] = mb_substr($name, 0, 12) ?: 'POS Retail';
        $manifest['description'] = 'Sistem Kasir Modern ' . $name;
        $manifest['theme_color'] = (string) (BrandService::color('primary_color') ?: '#4f46e5');

        // Shortcut resto (idempotent): waiter, dapur, floor.
        $icon = [['src' => '/pwa/icon-192.png', 'sizes' => '192x192', 'type' => 'image/png']];
        $shortcuts = is_array($manifest['shortcuts'] ?? null) ? $manifest['shortcuts'] : [];
        $have = collect($shortcuts)->pluck('url')->all();
        foreach ([
            ['name' => 'Waiter', 'short_name' => 'Waiter', 'description' => 'Order dari meja', 'url' => '/app/waiter'],
            ['name' => 'Dapur (KDS)', 'short_name' => 'Dapur', 'description' => 'Tiket dapur per stasiun', 'url' => '/app/kitchen-display'],
            ['name' => 'Floor Plan', 'short_name' => 'Floor', 'description' => 'Denah meja dan sesi', 'url' => '/app/floor-plan'],
        ] as $sc) {
            if (! in_array($sc['url'], $have, true)) {
                $shortcuts[] = $sc + ['icons' => $icon];
            }
        }
        $manifest['shortcuts'] = $shortcuts;

        File::put($path, json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n");
        $this->info('manifest.json diperbarui dari brand: ' . $name . '.');

        return self::SUCCESS;
    }
}
