# COMMERCIAL RELEASE AUDIT — POS Resto v2.29

**Tanggal:** 7 Desember 2026 · **Target:** v2.29.0 COMMERCIAL RELEASE
**Repo backend:** https://github.com/linducip2208/posresto (`main`, basis `e181a75`)
**Repo Flutter:** https://github.com/linducip2208/posrestoflutter — **tidak tersedia lokal (BLOCKED, §14).**
**Mode:** continuous execution audit → implement → test → re-audit. Detail temuan finansial/inventori: `docs/AUDIT_RESTO_V228.md`.

## 1. Keputusan produk (standalone — dipatuhi)

Diverifikasi via sweep kode + views + docs + migrasi: **tidak ada** tenant provisioning/switching, subscription billing, paket berlangganan, registrasi perusahaan otomatis, subdomain tenant, quota paket di kode. Satu-satunya "plan" (`LicenseStatus plan`) adalah tier lisensi source-code whitelabel, tanpa enforcement quota. Klaim `food-court multi-tenant` di PRD = penyewa stan (domain resto), bukan SaaS. **Satu-satunya pelanggaran model adalah copywriting landing (pricing SaaS fiktif) — diperbaiki di rilis ini (lihat §3).**

## 2. Baseline & hasil test

| Suite | Hasil |
|---|---|
| `php artisan test` (sqlite) | **490/490 hijau**, 2345 assertions |
| Subset kritis di **MySQL 8.4.9** (`posresto_testing`): FinancialCore + InventoryApproval + KdsPing + KitchenFlow + LandingCms | **24/24 hijau** |
| `migrate` di MySQL kosong | bersih, semua migrasi termasuk `000005–000009` |
| Backup/restore nyata | `mysqldump posresto_testing` → restore ke `posresto_restore`: **145 tabel** cocok |
| `php artisan view:cache` | sukses (cache divalidasi tiap perubahan blade) |
| `node --check public/sw.js` | wajib lolos (CACHE_NAME kini `pos-resto-v8`) |
| Flutter analyze/test | **BLOCKED** — repo tidak ada di mesin ini |

## 3. Bug & kekurangan yang diperbaiki (v2.29, semua terbukti test)

| # | Temuan (sumber: 2 subagen audit + verifikasi manual) | Perbaikan | Bukti |
|---|---|---|---|
| 1 | KDS reload penuh 60 detik — tiket baru telat tampil (§5) | Smart-poll 15 detik + reload & bunyi hanya saat berubah; fallback reload 5 menit; endpoint `GET /app/resto/kitchen/ping` scope outlet | `KdsPingTest` (2 tes) |
| 2 | Landing: pricing SaaS fiktif (Starter Rp0/bln, Growth Rp299K/bln, Enterprise, trial 14 hari, JSON-LD AggregateOffer) — **melanggar §15** | Diganti model standalone: Source Code + Lisensi Rp4,9 jt sekali bayar, Konsultasi, Lihat Demo; JSON-LD → single Offer | `LandingCmsTest::test_standalone_tanpa_saas_atau_klaim_fiktif` |
| 3 | Landing: klaim angka tanpa bukti (5000+ transaksi/hari, 100+ outlet, 50k menu, 99.9% uptime sebagai default) | Section jadi kapabilitas non-angka; default statistik dihapus dari template | `test_tanpa_klaim_angka_palsu` |
| 4 | Landing: 1 testimoni fiktif + dots slider + liputan media palsu bertanggal | Testimoni → kartu value-prop; section pers **dihapus total** | assertDontSee di test yang sama |
| 5 | Landing: CTA pricing → `/docs`, "Lihat Demo" → login biasa | Beli Lisensi/Konsultasi → WA; Lihat Demo → `#demo` (akun demo); default CMS diperbarui | test CTA + `WebsiteController` default |
| 6 | Landing: TODO internal + "screenshot diganti foto" bocor ke produksi | Komentar dihapus | — |
| 7 | `og:image brand/logo-posretail.png` di 16 file + file fisik bernama retail | Disalin ke `brand/logo-posresto.png`, 17 file diperbarui | grep 0 sisa |
| 8 | Sisa brand user-visible: sw.js, manifest label, `pos-printer.js` appName, `pos-offline.js`, badge "RETAIL OS", dashboard "Retail dashboard", `EmailService` from, `.env.*`, `package-lock`, judul docs, mockup HTML, tabel DEPLOYMENT | Semua diperbaiki (CACHE_NAME → `pos-resto-v8` sesuai AGENTS.md) | grep sweep ulang |
| 9 | `DEPLOYMENT.md`: kebijakan demo kontradiktif ("demo wajib ada di produksi") | Ditulis ulang: demo hanya untuk presentasi terawasi, wajib dimatikan seusai | — |
| 10 | `DEPLOYMENT.md`: path Flutter salah, domain contoh lama, CACHE_NAME basi | Diperbaiki ke `posrestoflutter`, `posresto.test`, `pos-resto-v8` | — |
| 11 | `purchase-cta`: "Limited Promo" + "52 tabel DB" basi | "Penawaran 2026" + "140+ tabel DB" | render landing hijau |

False-positive yang dikonfirmasi (tidak diubah): `outletOrFail` fallback, mass assignment register, SVG upload (sanitasi), QR IDOR, BEP basis jurnal, expense journal wiring, payroll lock/negatif, serial unique DB, outlet scope KDS, demo `@pos-retail.test` (pengecualian eksplisit), nama DB/kolom `retail`, package Android, path server `/var/www/pos-retail` (faktual).

## 4. Yang belum dapat diverifikasi di sini (jujur dicatat, bukan diklaim)

- Flutter repo: tidak ada lokal → analyze/test/APK **BLOCKED**. Kontrak API didokumentasikan; tidak ada perubahan API breaking di rilis ini (hanya tambah `GET /app/resto/kitchen/ping` web).
- Perangkat fisik (printer thermal/BT/USB/LAN, scanner, Android): **UNVERIFIED**. Dukungan kode ada (browser print + Web Bluetooth SPP di `pos-printer.js`); matriks + checklist di `docs/HARDWARE_COMPATIBILITY.md`.
- Foto produk final ComfyUI + input data real (biaya rutin, gaji, BEP): menunggu pemilik.
- Uji VPS kosong sungguhan + smoke test staging + printer fisik: masuk `RELEASE_CHECKLIST.md`.

## 5. Status akhir

> ## 🟡 READY WITH DOCUMENTED LIMITATIONS

Backend + web + PWA + API + lisensi + backup/restore + dokumen: siap komersial dengan bukti test (sqlite penuh + MySQL kritis + restore nyata). Batasan terdokumentasi: kompatibilitas Flutter APK dan perangkat fisik belum terbukti di mesin ini dan wajib lolos sebelum serah terima ke pelanggan (lihat `RELEASE_CHECKLIST.md`).
