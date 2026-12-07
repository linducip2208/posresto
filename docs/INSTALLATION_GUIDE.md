# INSTALLATION GUIDE — POS Resto v2.29 (Standalone)

Satu instalasi = satu perusahaan = satu database = multi-outlet. Tidak ada
komponen SaaS/tenant. Terverifikasi: `migrate` bersih di MySQL 8.4.9 kosong.

## 1. Syarat server

| Komponen | Minimal | Catatan |
|---|---|---|
| PHP | 8.3 (+ `bcmath, gd, intl, mbstring, pdo_mysql, zip`) | `php -v`, `php -m` |
| Composer | 2.x | |
| Node | 20+ | build aset Vite |
| MySQL | 8.0+ (teruji 8.4.9) | DB `utf8mb4_unicode_ci` |
| Web server | Nginx + PHP-FPM 8.3 | contoh di `DEPLOYMENT.md` §5 |
| Supervisor | — | `queue:work` + `schedule:run` |
| SSL | Let's Encrypt | `certbot --nginx -d domain-anda` |
| HTTPS | wajib bila pakai printer Bluetooth (Web Bluetooth butuh secure context) | |

## 2. Instalasi (15–30 menit)

```bash
git clone <repo> posresto && cd posresto
composer install --no-dev --optimize-autoloader
npm install && npm run build
cp .env.example .env
php artisan key:generate   # WAJIB sebelum pairing lisensi; jangan regenerate setelahnya
```

Isi `.env` (contoh nilai di `.env.production.example`):

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://domain-anda
DB_CONNECTION=mysql
DB_DATABASE=posresto   # buat dulu: CREATE DATABASE posresto CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
LICENSE_SERVER_URL=https://whitelabel.co.id
LICENSE_DEV_BYPASS=false
```

Lanjut:

```bash
php artisan storage:link
php artisan migrate --force
php artisan db:seed --class=RestaurantStarterSeeder --force   # master resto (tanpa transaksi demo)
# ATAU php artisan db:seed --force  # data demo penuh (staging/demo saja)
php artisan tinker --execute="App\Models\User::create(['name'=>'Owner','email'=>'owner@domainanda.com','password'=>bcrypt('KataSandiKuat!'),'role'=>'owner','active'=>true]);"
php artisan db:seed --class=RolePermissionSeeder --force
php artisan license:status        # lakukan pairing di https://domain-anda/__pair
php artisan view:cache
```

Jalankan proses latar (Supervisor — contoh di `DEPLOYMENT.md` §6):

```bash
php artisan queue:work --tries=3
* * * * * php /var/www/posresto/artisan schedule:run >> /dev/null 2>&1
```

## 3. Konfigurasi awal (di aplikasi, sebagai owner)

1. **Website & Brand** — nama resto, logo, konten landing, SEO.
2. **Teams** — attach owner ke outlet; buat user kasir/waiter/gudang + outletnya.
3. **Outlet & meja** — outlet, area, meja + cetak QR (`/qr/<kode-outlet>/<kode-meja>`).
4. **Dapur** — stasiun KDS + printer dapur.
5. **Menu** — kategori, menu, varian, modifier, resep/BOM, harga channel.
6. **Keuangan** — metode bayar, pajak/service charge, biaya rutin (`/app/recurring-expenses`), target BEP.
7. **Lisensi** — pastikan `license:status` valid; catat tanggal expiry/grace.

## 4. Hubungkan Flutter (opsional)

Lihat `docs/FLUTTER_COMPATIBILITY.md`: arahkan `baseUrl` ke `https://domain-anda/api/v1`, login Sanctum, pilih outlet.

## 5. Verifikasi instalasi (wajib sebelum operasional)

Ikuti `RELEASE_CHECKLIST.md` §A–C (endpoint publik, login 5 peran, 1 order penuh per channel, KDS, jurnal seimbang, backup pertama). Tanpa lisensi valid, aplikasi terkunci di `/__pair` — by design (fail-closed).
