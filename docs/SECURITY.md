# Keamanan Aplikasi — POS Resto

Dokumen ini merangkum penegakan keamanan di lapisan aplikasi beserta
bukti test-nya. Status: **Terverifikasi oleh suite otomatis 525+ test.**

## 1. Matriks otorisasi (route → izin)

| Area | Rute | Penegakan |
|---|---|---|
| Dashboard utama | `GET /app` | `dashboard-access` (403 bila tidak ada; kasir diarahkan ke `/pos` saat login) |
| Halaman `/app/{page}` | catch-all | Izin per halaman di `RetailPageController::pagePermissions()` (403 bila tidak ada) |
| Kelola tim | `/app/team/*` | `TeamController::need()` per aksi + anti-nonaktif/hapus diri sendiri + proteksi owner terakhir |
| Website & brand | `/app/website/*` | `WebsiteController::need()` (`brand-manage`, `view/create/edit/delete-website`) |
| Finance | `/app/*` modul finance, export | `FinanceController::need()` + `authorizeOutlet()` + export wajib `view-laporan` |
| Master data, promo, operasional, supply, sales | masing-masing controller | `need()` + `hasPermission()` per aksi (approve stok, resep, write-off termasuk) |
| Struk | `/app/orders/{id}/receipt` | auth + outlet milik user (403 lintas outlet) |
| API kasir | `/api/pos/*` | `auth` + 401 tanpa sesi; display ter-scope outlet |
| API v1 | `/api/v1/*` | `auth:api` + ability token (`pos-access`/per-role) + cek `getAccessibleOutletIds()` per objek |
| Webhook payment/marketplace | `/api/v1/webhooks/*` | Dikecualikan dari license gate (by design); token `hash_equals` + throttle 30/menit |
| QR publik | `/qr/{outlet}/...` | Tanpa login (by design); outlet + meja divalidasi; harga dihitung server |
| Barcode | `/barcode/{code}` | Publik ringan + `throttle:60,1` (anti-abuse generator gambar) |
| Pairing | `/__pair` | Redirect ke `/` bila sudah ter-pairing |

Catatan: `/pos` (kasir) hanya butuh `auth`; data dibatasi ke outlet yang
bisa diakses user. Daftar metode bayar API hanya butuh login (nama saja,
risiko rendah).

## 2. Kredensial & hashing

- Password: `Hash::make`/`Hash::check` (bcrypt). Login web: `throttle:10,1`,
  `session()->regenerate()`, akun `active` wajib true. Logout: invalidate sesi.
- PIN waiter: hash `waiter_pin_hash` + kunci per outlet + sesi unlock per outlet.
- Token API: Sanctum, ability per peran, `logout` mencabut semua token.
- Tidak ada lupa/reset password bawaan — pemulihan via owner/admin di `/app/team`.

## 3. Konten & upload

- CMS/blog (`CmsPage`, `CmsArticle`, `BlogPost`): sanitasi otomatis di model
  `saving` via `HtmlSanitizer` (buang `<script>`, event handler,
  `javascript:` URL, allowlist tag). Judul hero via `cleanInline`.
- Test: `LandingCmsTest`, `BrandUploadTest` (termasuk XXE/billion-laughs SVG).
- Upload media (`MediaService`): allowlist MIME terverifikasi isi file, SVG
  ditolak (disajikan dari `/storage`), maks 5 MB, downscale GD, nama acak —
  **ekstensi file selalu dipetakan dari MIME terverifikasi**
  (`EXT_BY_MIME`), bukan dari nama file client (anti spoof `shell.php`).
  Test: `MediaSecurityTest`.
- Logo/brand via `WebsiteController`: SVG disanitasi `SvgSanitizer`, non-SVG
  validasi `mimes:png,jpg,jpeg,svg,webp`.

## 4. Anti-bocor demo & lisensi

- Kredensial `*@posresto.test` disembunyikan di marketing/login/docs saat
  `demo_mode` mati; seeder demo menolak jalan di produksi tanpa izin.
- Gate lisensi global `RequirePair` (web) + `RequirePairApi` (API).
- Test: `SecurityHardeningTest` (7 → 9 test).

## 5. Yang harus dijaga di server (di luar kode)

`APP_DEBUG=false`, `.env` 600, firewall hanya 80/443, MySQL tidak terekspos,
`SESSION_SECURE_COOKIE=true`, `MARKETPLACE_WEBHOOK_TOKEN` kuat,
backup teruji restore. Detail: `DEPLOYMENT.md` §13.
