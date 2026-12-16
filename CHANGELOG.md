# Changelog

Format mengikuti [Keep a Changelog](https://keepachangelog.com/id/1.1.0/) dan
[Semantic Versioning](https://semver.org/lang/id/).

## [2.38.0] - 2026-12-16

### Purchase order kini mendukung penerimaan bahan baku FIFO
- PO campuran kini bisa berisi produk jual dan bahan baku; item bahan
  menyimpan qty desimal, biaya beli, batch, dan tanggal kedaluwarsa.
- Penerimaan PO otomatis memperbarui stok produk dan membuat batch FIFO
  bahan baku melalui `InventoryBatchService`, termasuk supplier dan
  referensi PO di ledger.
- `pos:auto-po` kini membuat draft pembelian untuk bahan baku di bawah stok
  minimum juga; bahan yang sudah tercakup PO terbuka tidak diduplikasi.
- `stock_received_at` kini disimpan sebagai marker internal non-mass-assignable
  dengan `forceFill`, sehingga penerimaan PO idempoten dan stok tidak ganda.
- Form web dan API lama untuk PO produk tetap kompatibel; endpoint receive
  transaksi membungkus perubahan status, stok, dan jurnal secara atomik.
- Tambah migrasi `purchase_order_material_items`, tes PO campuran web/API,
  penerimaan/idempotency dan isolasi outlet; auto-PO bahan baku juga diuji.

## [2.37.0] - 2026-12-16

### Mode API mobile untuk auto FIFO/FEFO bahan baku
- Endpoint aditif baru di `/api/v1/resto/ingredients/*`:
  - `POST /resto/ingredients/batches` — terima batch bahan.
  - `POST /resto/ingredients/transfer` — transfer antar outlet dengan batch,
    expiry, dan biaya layer FEFO/FIFO ikut pindah.
  - `POST /resto/ingredients/waste` — waste dengan biaya batch aktual.
  - `GET /resto/ingredients/movements` — riwayat mutasi per batch
    (batch id, unit_cost, total_cost).
  - `GET /resto/ingredients/batches` mendapat filter `raw_material_id` & `status`.
- Logika transfer & waste diekstrak ke `InventoryBatchService`
  (`transferBetweenOutlets`, `recordWaste`) dan dipakai bersama web + API.
- Izin API: view/create/edit `inventori`; akses outlet tetap diisolasi.
- Docs API diperbarui; tes baru `FifoApiTest` (3 skenario).

## [2.36.1] - 2026-12-15

### Perbaikan hasil pemeriksaan error
- Product model tidak lagi mencatat warning palsu untuk gambar bawaan yang
  memang tersimpan di `public/products/` (tetap cek storage public juga).
- Migrasi `enable_auto_fifo_batches` diterapkan ke database lokal; link
  `public/storage` dibuat ulang sehingga media upload tidak 403.
- Verifikasi penuh: 557/557 test hijau, browser QA desktop + mobile 9/9
  tanpa JS error, lint PHP & `node --check public/sw.js` bersih.

## [2.36.0] - 2026-12-15

### Revamp seluruh halaman admin /app — premium modern
- Stylesheet baru `skin/22-admin-pages.css` (dirakit ke `app.css`) menyelaraskan
  seluruh 160+ halaman admin: latar ambient, kartu, tabel, form, tombol,
  badge Bootstrap, alert, modal, offcanvas, pagination, list group, tab,
  accordion, toast, theme preview, dan interpolasi halaman.
- Varian tombol & badge (outline/, success/danger/warning/info/secondary)
  diubah ke token Ink & Cobalt dengan gaya pill lembut; form control/select,
  switch, file input, input-group, dan form-section dipoles konsisten.
- Seluruh warna hex lama di 37 halaman admin (chart, legend, dot, status)
  diseragamkan ke palet baru; halaman Settings → Appearance ikut memakai
  swatch & opsi tipografi terbaru.
- KPI card mendapat hover elevation dan dukungan varian lavender/emerald;
  seluruh halaman admin diberi animasi masuk halus yang menghormati
  `prefers-reduced-motion`.
- Verifikasi: 557/557 test hijau (2691 assertions); smoke test 12 halaman
  admin utama 200 tanpa error.

## [2.35.0] - 2026-12-15

### Auto FIFO/FEFO batch bahan baku + valuasi biaya aktual
- Semua bahan baku default `track_batch` + `track_expiry` aktif dengan
  valuasi FIFO; migrasi membuat batch `OPENING` dari stok eksisting dan
  menambah kolom `unit_cost`/`total_cost` di `ingredient_movements`.
- Service terpusat `InventoryBatchService`: penerimaan batch, pemotongan
  FEFO lalu FIFO, karantina otomatis batch kedaluwarsa, harga rata-rata
  tertimbang sisa batch, dan audit mutasi per batch.
- Semua jalur stok otomatis sinkron batch: terima bahan, transfer antar
  outlet (batch + expiry + biaya ikut pindah), stock opname plus/minus,
  waste, penyesuaian stok manual web/API, serta update bahan via API.
- FIFO costing penuh: konsumsi resep mengembalikan biaya layer aktual,
  snapshot `order_items.unit_cost` dan jurnal HPP memakai biaya FIFO/FEFO
  aktual (bukan rata-rata resep).
- Form bahan baku punya toggle Lacak Batch/Lacak Kedaluwarsa, metode
  valuasi, dan izin stok negatif; halaman Batch Bahan menampilkan info
  otomatisasi.
- Tes baru `FifoBatchAutoTest` (6 skenario); suite lengkap 557/557 hijau
  (2691 assertions).

## [2.34.0] - 2026-12-15

### Revamp UI web — arah "Ink & Cobalt" premium modern
- Design system baru: tipografi Instrument Sans + JetBrains Mono, palet
  ink/cobalt/amber, permukaan porselen, radius & shadow konsisten.
- Dashboard admin (`public/app-assets/css`): token, topbar/nav, tombol,
  form, tabel, kartu KPI, hero banner, dropdown, offcanvas, footer, dan
  customizer dirapikan; font kini benar-benar dimuat via `@fonts`.
- Landing page publik ditulis ulang: hero asimetris, bento visual, solusi
  kuliner, daftar kapabilitas, FAQ `<details>`, demo, pricing, CTA, footer,
  dan animasi reveal yang menghormati `prefers-reduced-motion`.
- Auth & portal pelanggan: halaman masuk/lupa/reset password, layout portal,
  dashboard pelanggan, daftar/detail pesanan memakai komponen `pf-*`.
- Halaman publik (blog, FAQ, kontak, privasi, ketentuan, CMS, PSEO, error)
  diselaraskan ke palet dan komponen yang sama; POS/QR/license ikut
  diperbarui warnanya.
- Aset Vite dibangun ulang (`npm run build`); CSS dashboard dirakit ulang
  lewat `scripts/build_skin.py` (file `skin/21-premium.css`).

## [2.33.0] - 2026-12-11

### Audit finansial: kurang bayar, pajak/service, akun bayar, split, refund
- Kurang bayar tidak lagi ditandai `completed`; POS mewajibkan pembayaran
  penuh, deposit dibatasi total tagihan.
- Batal item / ubah qty menghitung ulang diskon header, pajak, dan service
  charge dari item tersisa.
- Jurnal pembayaran & refund memakai akun per metode (Kas/Bank/QRIS);
  migrasi `payment_methods.account_id` + pemetaan di Master Data.
- Refund/void hanya mengeluarkan kas untuk pembayaran tunai (neto), bukan
  semua metode; retur parsial mereklasifikasi AR ke akun metode asli.
- Split bill: anak pending sampai dibayar, split order lunas tidak menagih
  dua kali, validasi pembayaran anak/induk.
- Pajak & service charge ditentukan server (override hanya izin
  `edit-sistem`); API mobile tidak lagi mematikan pajak.
- Webhook gateway: verifikasi provider + nominal, bug variabel `$current`.
- Endpoint void order (web & API), tiket dapur `ready` ikut batal, gift card
  aktif kembali saat saldo dikembalikan.
- Signed URL untuk halaman QR sukses/status; guard SQL lintas driver;
  outlet scope untuk 5 model; upgrade Laravel 13.46 + Guzzle 8.7.
- Retur memakai nilai neto proporsional (diskon/pajak/service), bukan harga
  bruto. Suite 550/550 hijau (2642 assertions).
- Command `payment-methods:map-accounts` untuk memetakan metode lama ke
  Kas/Bank/QRIS; log produksi harian (`LOG_STACK=daily`,
  `LOG_LEVEL=warning`) agar `laravel.log` tidak membengkak.
- Verifikasi MySQL: 79 tes fitur (POS/refund/split/retur/shift/laporan/QR/
  webhook/page audit) hijau + 27 tes finansial hijau.

## [2.32.0] - 2026-12-07

### Re-audit MySQL penuh: provider WA/Email + notifikasi + shift
- Bug kritis: `WhatsAppService` & `EmailService` query kolom `active`
  yang tidak ada (seharusnya `is_active`) → broadcast 500 + kirim WA/
  email mati di MySQL; lolos di sqlite. Diperbaiki.
- `BroadcastTest` (6 tes, fake-HTTP) + `ShiftReconciliationTest` (5 tes:
  cocok/selisih, QRIS tak masuk laci, anti dobel, isolasi outlet).
- 2 test ID-hardcode dibuat portabel MySQL (`requested_by`, referensi RUTIN).
- Suite 525/525 hijau identik di sqlite & MySQL 8.4.9 (2557 assertions).

## [2.31.0] - 2026-12-07

### Paket operasional resto: 30 meja, bahan + menu + laporan jam laris
- Seeder `RestoOperationalSeeder` (idempoten, manual): layout 30 meja /
  120 kursi (Indoor 14 + Outdoor 12 + VIP 4), 22 bahan pokok + stok awal,
  16 menu + resep BOM + routing stasiun + grup pedas + varian Jumbo;
  HPP tersinkron otomatis dari resep.
- Laporan resto: menu terlaris per jam, paling cepat laris (qty/jam),
  peta panas jam × menu — data transaksi aktual.
- Panduan `docs/MENU_GUIDE.md`: struktur menu, patokan food cost,
  siklus evaluasi mingguan.
- 3 tes baru; suite 514/514 sqlite + MySQL hijau.

## [2.30.0] - 2026-12-07

### Financial Intelligence: BEP, target harian, simulasi, kesehatan, profit menu
- Engine tunggal `FinancialIntelligenceService`: ringkasan P&L (gross,
  diskon, refund, net, pajak, SC, HPP, laba kotor/bersih, kas masuk/keluar,
  nilai persediaan), BEP rentang arbitrer, riwayat 6 bulan, simulasi
  25–200%, target harian, profitabilitas menu, kesehatan + alert.
  `BreakEvenService::compute` delegasi ke engine (output identik, teruji).
- Dashboard `/app/financial-dashboard`: 8 KPI, grafik omzet-vs-BEP &
  kas (Chart.js), tabel simulasi, target harian + proyeksi + ETA,
  rekonsiliasi operasional vs jurnal, profit menu + rekomendasi.
- API Flutter (aditif): `GET /api/v1/reports/intelligence`; export baru
  `/export/laporan/bep` & `/export/laporan/profit-menu` (CSV/XLSX).
- Zona waktu laporan default Asia/Jakarta; kategori beban diperluas
  (listrik/air/internet/gas/transportasi/perawatan/peralatan/administrasi,
  aditif); peta akun jurnal + kategori tetap diselaraskan.
- 21 tes baru; MySQL menemukan & memperbaiki bug `count(distinct alias)`.
- Suite 511/511 sqlite; 32/32 MySQL 8.4.9 (Financial+BreakEven+Core).

## [2.29.0] - 2026-12-07

### Commercial release: standalone jujur + KDS real-time + dokumen rilis
- KDS smart-poll: pantau tiket tiap 15 detik + bunyi tiket baru (ganti reload
  60 detik); fallback reload 5 menit; endpoint `GET /app/resto/kitchen/ping`
  scope outlet + test.
- Landing jujur (kepatuhan model standalone): pricing SaaS fiktif
  (Starter/Growth/Enterprise, Rp/bln, trial) diganti Lisensi Sekali Bayar
  Rp4,9 jt + Konsultasi + Lihat Demo; klaim angka (5000+/100+/50k/99.9%)
  diganti kapabilitas non-angka; testimoni & liputan media fiktif dihapus;
  JSON-LD single Offer; CTA ke WA/#demo; TODO internal dibersihkan.
- Rebrand tuntas user-visible: logo `brand/logo-posresto.png` (17 file),
  sw.js (`pos-resto-v8`, judul), manifest, printer appName, badge RESTO OS,
  dashboard resto, email from, `.env.*`, package-lock, judul docs, mockup.
- Dokumen: INSTALLATION_GUIDE, BACKUP_RESTORE_GUIDE (matriks retensi),
  LICENSE_GUIDE (operasi+grace 7 hari), FLUTTER_COMPATIBILITY,
  HARDWARE_COMPATIBILITY, COMMERCIAL_* (audit/scorecard/test results),
  RELEASE_CHECKLIST; DEPLOYMENT.md diperbaiki (demo policy, domain, flutter).
- Verifikasi: 489+ hijau sqlite; 17/17 MySQL 8.4.9; migrate bersih;
  backup→restore 145 tabel terbukti nyata.
- Batasan jujur: Flutter APK & perangkat fisik UNVERIFIED (repo/perangkat
  tak tersedia di mesin ini) — checklist disediakan.

## [2.28.0] - 2026-12-07

### Akurasi finansial + approval inventori + guard resto
- Akurasi order: tip ditagih & masuk total (liabilitas, bukan pendapatan),
  deposit didebet dari titipan, kembalian tercatat tanpa masuk kas,
  AR tak pernah negatif, diskon 100% aman (NET, tanpa baris diskon ganda).
- Jurnal anti-hantu: cancel/retur/split memirror persis + idempoten;
  item order soft-delete (lindungi KDS/audit); retur menaut ke item asal.
- HPP dari resep aktif + konversi satuan; approve resep sinkron cost_price
  (tolak nol); batch kedaluwarsa dikarantina otomatis; transfer bahan
  bernomor referensi bersama.
- Opname bahan baku + approval manager (system_qty dari server, stok
  bergerak hanya saat approve, idempoten); write-off antre approval
  dengan HPP dari server (anti mark-up) + guard stok; halaman persetujuan
  /app/stock-opnames.
- Reservasi: anti double-booking meja (whereDate, ±2 jam), mesin status
  terkunci (terminal final, seated→completed/no-show), guard overbooking
  diperbaiki (whereDate).
- Keamanan: PIN waiter di-throttle (5x/menit), webhook unknown-status
  fail-closed (success=false), QR status/sukses ter-skoping outlet.
- Suite 487 hijau (FinancialCore 9 + InventoryApproval 3 bukti baru).

## [2.27.0] - 2026-12-07

### Rebrand penuh POS Retail → POS Resto + kunci laba rugi
- Rebrand menyeluruh: brand, landing (sesuai mockup + foto potongan),
  CMS defaults, seeder, PSEO (40 industri kuliner + fitur resto),
  10 artikel + 4 kategori blog, migrasi data basi (brand, landing, blog).
- Hapus 1000+ foto + data produk demo; seeder produk/transaksi demo
  dinonaktifkan (master tetap).
- HPP jurnal memakai food cost resep aktif; approve resep sinkron
  harga pokok produk; varian food cost teoritis vs aktual.
- Biaya rutin bulanan per outlet (gaji/sewa/listrik/air) diposting
  otomatis tiap tanggal 1 (anti dobel dengan payroll).
- Titik impas (BEP) per outlet: web + API, rupiah + porsi + progress.
- Payroll: pokok + tunjangan + komisi omzet − potongan telat/lain;
  finalize memposting Expense gaji; gaji pokok di form pengguna.
- Kontrol kasir: batas diskon per peran + approval owner/manager;
  void kasir/gudang wajib approved_by (web + API).
- PRD resto baru (7 pilar anti-rugi); PRD retail dihapus.
- Suite 475 hijau.

## [2.26.0] - 2026-12-06

### Impor menu massal
- Template + impor CSV menu (kategori/satuan otomatis, baris gagal tercatat
  di imports/failed_import_rows) + tes.
- Suite 460 hijau.

## [2.25.0] - 2026-12-06

### Zona tarif delivery
- `delivery_zones` per outlet (CRUD web) + checkout pakai tarif zona
  (fallback ongkir flat) + validasi outlet; API terima `delivery_zone_id`.
- Suite 459 hijau.

## [2.24.0] - 2026-12-06

### Operasional lanjutan
- Ubah qty item order aktif (web + API, stok delta + tiket KDS sinkron).
- Editor denah drag-and-drop + simpan posisi massal.
- Transfer bahan antar outlet (kode unik per outlet — migrasi aman).
- Tracking status QR (polling dapur + bayar).
- Suite 458 hijau.

## [2.23.0] - 2026-12-06

### Panggil pelayan, sub-resep, laporan dapur
- Waiter calls: QR panggil pelayan/minta bill (anti-spam) + panel floor plan.
- Sub-resep: bahan setengah-jadi meledak ke bahan dasar (konsumsi + costing).
- Laporan: kinerja dapur/stasiun, turnover meja, food cost teoritis vs aktual.
- Reservasi: guard overbooking. Batal item order aktif (+API).
- Audit set: docs/audit (7) + panduan komersial (8) + FINAL_RELEASE_REPORT.
- Suite 454 hijau.

## [2.22.0] - 2026-12-05

### Pengaturan resto di UI
- Pengaturan umum: pajak %, service charge %, ongkir flat (tersimpan +
  langsung dipakai checkout) + tes.
- Suite 450 hijau.

## [2.21.0] - 2026-12-05

### Delivery + dapur + QR modifier
- Delivery: alamat wajib + ongkir flat setting; auto `deliveries` +
  `order_fulfillments`; halaman `/app/delivery-orders` (kurir, maju status).
- Stasiun dapur + printer bisa ditambah dari KDS.
- QR tamu bisa pilih modifier (radio/checkbox); validasi server tetap.
- Suite 449 hijau.

## [2.20.1] - 2026-12-05

### Rapian
- Hapus entri map mati `/app/waiter` (rute eksplisit PIN-gated yang berlaku).
- Default fresh-install `.env.example` → domain `posresto.test`.
- Docs API/workflows sinkron (halaman, rute web, QR publik).
- Suite 445 hijau.

## [2.20.0] - 2026-12-05

### Enforcement & kombo jual
- Checkout menolak menu habis (`is_sold_out`) dan jadwal blokir
  (`menu_availability` cocok hari+jam dengan tidak-tersedia).
- Kombo otomatis jadi produk jual (`is_combo`, tautan `menu_combos.product_id`)
  sehingga bisa di-checkout/KDS normal.
- AGENTS.md → POS Resto.
- Suite 445 hijau.

## [2.19.0] - 2026-12-05

### Kebenaran data & identitas resto
- Perbaikan akar: `OrderCreated` tidak lagi memutasi instance asli
  (relasi basi orderItems kosong); hook konsumsi + cancel memakai fresh.
- Order pending (QR/waiter) yang lunas belakangan kini memakai resep
  otomatis via hook `updated` (idempotent, gagal stok hanya warning).
- Rebrand UI: Resto dashboard/OS, login resto, README + APP_NAME POS Resto.
- N+1 laporan resto; throttle PIN waiter.
- Suite 442 hijau.

## [2.18.0] - 2026-12-05

### PIN waiter + distribusi tip
- PIN waiter per outlet (hash, 4–8 digit, kelola via view-sistem):
  kunci buka sesi & tambah order di perangkat bersama; kasir floor plan
  tidak terpengaruh.
- Distribusi tip: catat pembagian per pelayan + riwayat di laporan resto.
- PWA: shortcut Waiter/Dapur/Floor (v2.17.0).
- Suite 441 hijau.

## [2.17.0] - 2026-12-05

### Katalog resto lengkap + PWA
- Isi kombo via UI (tambah/hapus); sold-out toggle; harga channel;
  jadwal tampil menu (hari + jam) — web + validasi outlet.
- Resep CRUD web: header + draft v1 + tambah bahan (auto-costing) +
  approve/arsip versi; API `POST /resto/recipes|/items`.
- PWA: shortcut Waiter/Dapur/Floor (idempotent, ikut regenerasi brand).
- Suite 439 hijau.

## [2.16.0] - 2026-12-05

### Resto operasional: waiter, QR, laporan, batch
- Waiter: halaman `/app/waiter` + detail sesi (tambah order channel=waiter,
  pending, auto KDS) + gabung sesi (merge) di floor plan.
- QR publik: `/qr/{outlet}/{meja?}` menu + order tanpa login (throttle,
  CSRF exempt khusus qr/*, channel=qr, bayar di kasir).
- Laporan resto `/app/resto-reports`: channel/jam/menu/pelayan + service
  charge/tip/waste/refund dari data asli.
- Batch bahan (terima + FIFO/FEFO + expiry) & food waste tercatat
  (stok + ledger + biaya) — web + ledger.
- Scheduler `kds:flag-delayed` tiap 5 menit; API resto tetap 16 endpoint.
- Suite 434 hijau.

## [2.15.0] - 2026-12-05

### Transformasi Resto (fondasi operasional)
- Database (forward-only, 140 tabel): dining areas/tables/sessions/status-events,
  reservasi + tamu, waiting list, table merge, modifier/kombo/channel-price/
  availability, kitchen stations/tickets(+items/events)/station-users/printer,
  perluasan orders (meja, sesi, channel, service charge, tip) & order_items
  (catatan, status produksi, snapshot), order modifiers/events/fulfillment/
  cancellation/refund/adjustment, recipe headers/versions/preparations,
  ingredient batches/movements (ledger FIFO/FEFO), inventory locations,
  food wastage. Seeder `RestaurantStarterSeeder` (idempotent).
- Checkout: channel resto, validasi sesi meja, harga channel, modifier
  tervalidasi server-side, service charge % + tip, snapshot historis,
  audit status, auto-routing KDS, konsumsi resep idempotent.
- UI: 5 halaman fungsional (floor-plan, kitchen-display, reservations,
  menu-modifiers, recipes) + 16 aksi tulis + menu nav Resto desktop/mobile.
- API v1 aditif: 16 endpoint resto + field resto opsional di orders/sync-batch
  (kontrak Flutter lama utuh).
- Tes: 428 hijau (17 skenario resto baru); 2 asersi retail-only lama
  dimutakhirkan ke perilaku resto yang ditentukan.

## [2.14.0] - 2026-12-04

### Finalisasi (audit otonom penuh)
- API aditif (kompatibel mundur): `POST purchase-orders/{id}/order|cancel`,
  `GET stock-transfers|opnames|returns/{id}`, `POST returns/{id}/reject`,
  `DELETE suppliers/{id}` (guard dipakai). Guard status: receive wajib
  `ordered`, retur complete/reject wajib `pending`, opname approve wajib
  `pending`, transfer receive wajib `sent` (API + web selaras).
- Keamanan: `authorizeOutlet` fail-closed + flag opsional; export wajib
  `view-laporan`; filter jurnal `order_split/return/payment*`; split-bill
  lock + guard status + cek outlet service-level; daily report owner/star;
  level notifikasi di-whitelist; skema URL sosial dibatasi; logo
  tulis-dulu-baru-hapus; outlet aktif saja untuk non-owner.
- Sanitizer SVG: tanpa `LIBXML_NOENT`, tolak DOCTYPE/ENTITY, hapus
  animate*/set/use, cek URL semua atribut, pertahankan `url(#grad)` internal.
- Hapus: aset `public/css+js/filament` (4.3 MB), `outletIdOrNull`,
  `sales-create.blade.php`, `detail-picker` + service, duplikat nav +
  redirect key; komentar Filament basi; banner HISTORIS di 9 dokumen.
- UX: konfirmasi broadcast-wa, hint format logo/favicon.
- Dokumen: API + parity + DEPLOYMENT + TESTING + README + CHANGELOG
  diselaraskan; laporan final `docs/FINALIZATION_REPORT.md`.
- Tes: `ApiWriteActionsTest` (7), `SecurityRegressionTest`,
  `ExportOutletIsolationTest`; suite 414 hijau, 0 risky; QA 3 viewport 9/9.

## [2.13.1] - 2026-12-04

### Perbaikan upload logo & favicon
- Penyebab: aturan `image` menolak file `.ico` (kontradiksi dengan
  `mimes:...ico`), SVG ditolak pasca-hardening, logo >2 MB ditolak,
  dan favicon layout hardcoded sehingga file yang terunggah tak tampil.
- Logo/sekunder: `file|mimes:png,jpg,jpeg,svg,webp` maks 5 MB; SVG
  disanitasi server-side (`App\Support\SvgSanitizer`: buang script,
  handler `on*`, URL javascript:/eksternal, foreignObject).
- Favicon: `file|mimes:png,jpg,jpeg,svg,webp,ico` maks 1 MB;
  layout `/app` memakai `BrandService::faviconUrl()`.
- Form brand menampilkan format & batas ukuran yang diterima.
- Tes `BrandUploadTest` (6): PNG tampil di `/app`, SVG jahat disanitasi,
  favicon SVG tampil di layout, ICO asli diterima, file lama dihapus.

## [2.13.0] - 2026-12-04

### Filament Dihapus Penuh
- Paket composer `filament/*` dihapus (`composer remove` setara +
  hook `filament:upgrade` dibuang): tidak ada lagi kode vendor Filament
  di instalasi. Nol referensi `Filament\` di `app/` dan `tests/`.
- Notifikasi console beralih ke `App\Notifications\OperationalAlert`
  (database-native, payload `title`/`body`/`level`) — tampilan
  `/app/notifications` tidak berubah (membaca kunci generik).
- `TablerFilamentIcons` + helper `heroiconMap`/`filamentSvg` dihapus.
- Fresh install + seed penuh terverifikasi di SQLite terpisah
  (migrate:fresh + db:seed hijau); seeder memakai
  `Schema::disable/enableForeignKeyConstraints` agar lintas driver.
- Berkas staging mati `updatephp/app/Filament/.../ProvidersTable.php`
  (tak direferensikan) dihapus.
- 5 tes risky `SchedulerTest` diperbaiki (`Artisan::call` + asersi nyata,
  0 risky) — upaya sebelumnya via PendingCommand di-revert karena fatal.

## [2.12.0] - 2026-12-04

### Notifikasi & Dead Code
- Penerima notifikasi operasional kini memakai `User::notifyTargets()`
  (owner string + pemegang permission pivot, hanya user aktif) — user
  dengan hak via pivot tidak lagi terlewat; user tanpa hak tidak lagi
  menerima notif modul lain. Berlaku untuk pending payment, stok menular,
  expiry, birthday, reminder, auto-PO, daily report.
- Hapus kode mati: `TablerFilamentIcons` (boot + file) pasca penghapusan
  panel; helper `heroiconMap`/`filamentSvg` di `TablerIcons`; komentar
  "Filament" basi di middleware/controllers/support.
- Tes `NotificationRecipientsTest` (2): pivot vs string vs nonaktif.

### QA
- Skrip browser QA mendukung `QA_VIEWPORT=tablet` (768×1024) + prefix
  screenshot `t-`; sentuhan (`hasTouch`) aktif untuk mobile/tablet.

## [2.11.0] - 2026-12-04

### Keamanan
- Upload SVG ditolak (media library + logo/brand): cegah stored XSS dari
  `/storage`. File SVG lama tetap tampil; hanya upload baru yang diblokir.
- License fail-closed: default `LICENSE_DEV_BYPASS=false`; suite pengujian
  mengaktifkan bypass eksplisit via `phpunit.xml`. Template `.env.example`
  menandai `APP_ENV=production` + `LICENSE_DEV_BYPASS=false` wajib produksi.
- Throttle login: `POST /login` (web) dan `POST /portal/login|register`
  dibatasi 10/menit (sejajar API).
- Reset password anti-enumerasi: email tak terdaftar mendapat respons
  generik yang sama (tanpa `withErrors`) + tes regresi.
- CORS default fail-closed (kosong = tolak lintas-origin); `.env.example`
  mewajibkan origin eksplisit + `SESSION_SECURE_COOKIE` untuk produksi.

### Isolasi Outlet
- API: `reports/stock`, `inventory/forecast`, `supplier-payables` (+bayar),
  `marketplace-orders` kini di-scope ke outlet user; `orders/today|history`
  403 eksplisit untuk `outlet_id` asing (tidak disenyapkan);
  `POST /orders/{id}/split` wajib ability `pos-access`;
  `held-carts/{id}` hapus cek outlet; `byBarcode` (web+API) grup OR
  diperbaiki + produk nonaktif disembunyikan; `categories/update` dan
  `raw-materials/show` tolak lintas outlet.
- Web `/app/*`: helper `authorizeOutlet()` di semua store/update yang
  menerima `outlet_id` (Finance, Supply, Sales, Promo, Ops, Retail stocktake);
  `defaultOutletId()` menggantikan outlet hardcoded (PO cepat, held cart).
- Model tanpa scope kini terproteksi: `HasOutletScope` ditambahkan ke
  Budget, CompanyAsset, BankStatement, Delivery, Roster, SalesTarget,
  TaxInvoice, WriteOff.
- Laporan/export: `AdvancedReportService` menerima `int|array|null`
  (termasuk array kosong = fail-closed); controller export memakai
  `effectiveOutletIds()` (user terbatas tanpa pilihan = outletnya saja);
  filter jurnal laba-rugi/neraca mendukung array; `dailySummary`
  men-scope hutang jatuh tempo; produk pusat tetap terlihat lintas outlet.
- Dashboard/utilitas: `marketplaceOrders` + `installments` (Tillora),
  `salesPayments` + `cashManagement` + `registersList` (SalesData) di-scope;
  grup OR pencarian diperbaiki agar tak lolos dari filter.

### Keuangan
- Split-bill diperbaiki: induk dikurangi (item + total pro-rata diskon
  header/pajak), anak tertaut `parent_order_id` (migrasi baru), jurnal
  penyeimbang `order_split` menjaga ledger netral, tolak item order lain,
  dukung split penuh. Tes `SplitBillTest` (4) + `ApiOutletIsolationTest` (9).

### API (kompatibel mundur)
- `meta.per_page` ditambahkan ke products/customers; `per_page`
  customers di-cap 100 + validasi.
- Aditif: `GET /v1/raw-materials/{id}`, `GET /v1/users/me`.
- N+1: `returns` eager `returnItems.product`; `installments` eager
  `order.outlet,customer`.
- Dokumen: `docs/API.md` § Konvensi diperbarui + catatan v2.11.0 di
  `API_CONTRACT_MOBILE_PARITY.md`.

### UI/Tillora
- Hapus duplikasi Users: `/app/users-roles` → redirect `/app/team/users`,
  view + method + nav diperbarui; hapus `users-roles.blade.php`.
- Dead UI: tombol + modal "Schedule report" (stub) dihapus; link Support
  footer → `/contact`; "Lihat" blog-posts → `/blog/{slug}` publik;
  teks Filament yang salah diperbaiki (role-permissions, blog-posts).
- Brand: footer PDF + layout portal + CTA blog + teks install PWA +
  halaman privacy memakai `BrandService`; chart dashboard mengikuti
  `--app-primary`; copy "Laravel + Filament" diperbarui ke Tillora UI
  (PSEO, marketing, purchase-cta, seeder).

## [2.10.0] - 2026-12-04

### Fitur

- Alur lupa password mandiri (email token, halaman brand, throttle,
  password min 8) + tes; link "Lupa password?" kini fungsional.
- Rating supplier diisolasi per outlet di Tillora (paritas gate Filament).
- Hapus total kode mati Filament: `app/Providers/Filament`,
  `resources/views/vendor/filament-*`, `resources/css/filament`
  (input vite dibuang + rebuild); provider tidak diregistrasi.
- White-label global: nama/warna/logo brand di seluruh chrome Tillora,
  halaman publik, blog, PDF, error pages, login, manifest PWA.
- Audit UI sistematis (`TilloraPageAuditTest`): 3 form `@json` inline
  500 + kolom ambigu sales-overview diperbaiki.

## [2.9.0] - 2026-12-04

### Fitur

- Alur lupa password mandiri (token DB, email identitas brand, throttle,
  password min 8) + halaman login/daftar diperbaiki (tanpa dead link).
- Rating supplier diisolasi per outlet di Tillora (paritas gate Filament).
- Hapus total sumber `app/Filament/*` + views `filament/*`; provider
  dinonaktifkan permanen; tes otorisasi dimigrasi ke gate HTTP Tillora.
- White-label: nama brand di title/header/sidebar/footer/struk/PDF/
  error pages/blog/publik/login + theme-color + logo dinamis + fallback.

## [2.8.0] - 2026-12-04

### Fitur

- White-label global: nama/warna/logo brand di seluruh chrome Tillora,
  halaman publik, blog, PDF, error pages, login, manifest PWA.
- Audit UI sistematis (`TilloraPageAuditTest`): semua rute GET `/app`
  merender, tanpa sisa Filament, tanpa dead link.
- Perbaiki: 3 form `@json` inline error 500, kolom ambigu di sales-overview.

## [2.7.0] - 2026-12-04

### Fitur

- Menu Website disusun ikut alur bisnis (Langkah 1 Fondasi → 2 Homepage →
  3 Konten rutin, bernomor 1–8) di desktop & mobile.
- Empty state CMS memandu (guna modul + 3 langkah pertama + CTA).

## [2.6.0] - 2026-12-04

### Fitur

- Browser QA otomatis (`npm run qa:browser`, `tests/Browser/tillora-qa.js`):
  Chrome headless asli — login, dashboard website, CRUD halaman + RTE,
  pratinjau draf, upload media, brand/site, hapus-bersih, semua menu 200,
  logout; gagal bila ada 1 JS error / request gagal / HTTP ≥400.
- Upload foto produk di Tillora (buat + ubah, file lama dihapus);
  repro test dimigrasi dari Filament ke rute Tillora.
- Normalisasi domain lisensi (www ≡ apex, buang port); staging = domain berbeda.
- Manifest PWA diregenerasi dari brand setiap simpan; subjek email laporan pakai brand.
- Dokumen: `docs/TESTING.md`, `docs/DEPLOYMENT.md`, `docs/FINALIZATION_PROGRESS.md`;
  README menunjuk `/app` + `/login`.

## [2.5.0] - 2026-12-04

### Fitur (finalisasi CMS + white-label, single UI Tillora)

- Panel Filament dinonaktifkan (provider di-unregister; `route:list
  --path=admin` hanya menyisakan 3 redirect kompat).
- Upload foto produk di Tillora (buat + ubah, file lama dihapus);
  repro test dimigrasi ke rute Tillora.

### Fitur (finalisasi CMS + white-label, single UI Tillora)

- Panel Filament dinonaktifkan (provider di-unregister; `route:list
  --path=admin` hanya menyisakan 3 redirect kompat). GET `/admin/*`
  tetap dialihkan ke `/app/*`.
- Dashboard Website (`/app/website`): KPI halaman/artikel/banner/media,
  jalan pintas, checklist brand belum lengkap, status lisensi, pratinjau.
- Homepage builder: gambar hero (upload), CTA primer/sekunder (label+URL),
  dirender di landing; fallback bila kosong.
- Pratinjau draf halaman/artikel (gate view-website, header noindex);
  publik tetap 404 untuk draf; tombol pratinjau gantikan "Lihat".
- Media: multi-upload (≤10), filter tipe, kolom dimensi, ubah alt inline.
- Banner: thumbnail di daftar, datalist picker + pratinjau live di form,
  teks tombol CTA (`cta_text`, migrasi baru).
- RTE lokal tanpa dependensi (bold/italic/judul/daftar/kutipan/link/gambar/
  tabel/source) di form halaman, artikel, blog; sanitasi server tetap.
- Menu CMS dirender dinamis di publik (komponen `x-cms-menu` + fallback
  statis): nav + footer landing, nav + footer halaman/artikel/blog;
  artikel terkait (3, kategori sama).
- Lisensi: normalisasi domain (www ≡ apex, buang port); staging/dev =
  domain berbeda; test ekuivalensi www.
- Brand: manifest PWA diregenerasi dari brand setiap simpan
  (`app:refresh-pwa-manifest`); subjek email laporan pakai brand.

## [2.4.0] - 2026-12-04

### Fitur

- Impor mutasi bank (CSV) di Tillora: deteksi header, validasi baris,
  duplikat dilewati otomatis, ringkasan hasil impor.

## [2.3.0] - 2026-12-04

### Fitur

- Retur penjualan di Tillora: buat (validasi kumulatif anti-refund
  ganda), selesaikan (stok kembali + mutasi + jurnal), hapus pending —
  paritas penuh API.
- Retur supplier di Tillora + halaman daftar baru (`/app/supplier-returns`):
  buat, terima (stok berkurang + hutang terkoreksi), hapus draft.
- Peta redirect `/admin/*` +2 slug (returs, supplier-returns).

## [2.2.0] - 2026-12-04

### Fitur

- Write-off di Tillora (`/app/supply/writeoffs/baru`): paritas Filament —
  kurangi stok, mutasi adjustment, akun + jurnal beban otomatis terposting.
- Peta redirect `/admin/*` +1 slug (write-offs).

## [2.1.0] - 2026-12-04

### Fitur

- Alur PO di Tillora: ubah draft, pesan (draft→ordered), terima
  (ordered→received + jurnal otomatis via event model), batalkan,
  hapus draft — langsung dari daftar PO.
- Transfer stok di Tillora (`/app/supply/transfers/*`): draft → kirim →
  terima (mutasi keluar/masuk per outlet) / batalkan / hapus draft.
- Notifikasi: tandai satu/semuanya dibaca dari halaman.
- Daftar harga: tombol Ubah per baris menuju product-edit.

## [2.0.0] - 2026-12-04

### Fitur

- CRUD Finance penuh di Tillora (`/app/finance/*`): akun (guard
  anak/jurnal/terkunci), jurnal berimbang (draft→posting→void),
  biaya (auto-post jurnal), anggaran (unik per outlet+tahun+bulan),
  kurs (unik per mata uang+tanggal), aset (kode otomatis + depresiasi),
  deposit (saldo pelanggan terkoreksi), cicilan (header + jadwal).
- CRUD Supply di Tillora (`/app/supply/*`): PR (draft→diajukan),
  kontrak, rating (rata-rata otomatis), konsinyasi, bahan baku,
  assembly (header + bahan), bin (guard produk), serial/IMEI,
  konversi satuan.
- CRUD Promo/Loyalitas di Tillora (`/app/promo/*`): template diskon
  (termasuk BOGO & happy hour), harga grosir, kupon (guard terpakai),
  bundling (header + isi + estimasi hemat), varian (SKU otomatis),
  tier (guard pelanggan), reward.
- CRUD Operasional di Tillora (`/app/ops/*`): absensi, provider
  (kunci terenkripsi), outlet (nonaktif bila terpakai, bukan hapus),
  grup pelanggan (guard pelanggan); karyawan → Teams.
- Peta redirect `/admin/*` dilengkapi 25 slug baru; badge status aset
  & tipe kupon di daftar diperbaiki mengikuti enum DB.

## [1.9.0] - 2026-12-04

### Fitur

- Konsolidasi routing satu UI Tillora: semua halaman GET `/admin/*`
  dialihkan ke padanan `/app/*` (produk, penjualan, pelanggan, supplier,
  PO, master data, tim, CMS, lisensi); `/admin/login` → `/login`;
  login/logout default ke `/app`; tambah `POST /logout` Tillora.
- URL lama tetap hidup sebagai redirect kompatibel: struk
  `/admin/orders/{id}/receipt` → `/app/orders/{id}/receipt`,
  `/admin/image-progress` → `/app/image-progress`.
- Seluruh tombol "Tambah/Buat" di halaman `/app` kini menunjuk target
  Tillora (tidak ada lagi link `/admin/*/create` di UI); topbar,
  nav desktop/mobile, dan halaman marketing/pos/pseo memakai `/login`.

### Hapus

- Pengecualian `?panel=1` dihapus — tidak ada lagi jalan membuka panel
  Filament. Aksi non-GET (logout, unduh) tetap lolos agar tidak rusak.

## [1.8.0] - 2026-12-04

### Fitur

- Pelanggan & supplier kelola penuh di Tillora: ubah + hapus (dengan
  proteksi relasi), tambah supplier, tombol Ubah di halaman detail.
- Navigasi desktop & mobile disaring per role; link Filament dilabeli
  "Master Data (lengkap)" agar tidak dikira UI baru.

## [1.7.0] - 2026-12-04

### Fitur

- Edit produk di Tillora (`/app/product-edit`, tombol Ubah di detail produk):
  nama, SKU, barcode, kategori, brand, satuan, harga, min/max stok, status.
  Stok sengaja tidak bisa diubah langsung (lewat penyesuaian stok agar
  tercatat di mutasi). Gate `edit-inventori`.

## [1.6.0] - 2026-12-04

### Fitur

- Master data di Tillora (`/app/master/*`): kategori, brand, satuan,
  metode pembayaran — buat/ubah/hapus dengan validasi, slug otomatis,
  dan proteksi hapus bila masih dipakai produk/transaksi.
- Menu "Master data" di navigasi Katalog (desktop & mobile).

## [1.5.0] - 2026-12-04

### Fitur

- Satu UI Tillora dibedakan per role: gate halaman `/app/*` via
  `pagePermissions`, gate aksi simpan, navigasi desktop & mobile disaring
  per permission (termasuk Panel Admin & link laporan bersyarat).
- `HasRoles::hasAny/hasAllPermissions` menghormati superadmin/owner.

## [1.4.0] - 2026-12-04

### Fitur

- Kelola pengguna & hak akses role dari UI Tillora (`/app/team/users`,
  `/app/team/roles`): tambah/ubah/nonaktif/hapus pengguna, assign role +
  outlet, matriks permission per role dengan pengaman (tak bisa hapus/
  nonaktifkan diri sendiri & owner terakhir; hak `*` owner tak bisa dicabut).
- Hak manager diselaraskan: lihat/buat/edit konten (tanpa hapus/brand/lisensi).
- Link Panel Admin + Website di navigasi desktop & mobile.

## [1.3.0] - 2026-12-04

### Fitur

- Seluruh kelola Website & Brand tersedia di UI Tillora (`/app/website/*`):
  Identitas brand, Pengaturan website + Konten landing, Halaman, Artikel +
  Kategori, Banner, Menu navigasi + item, Pustaka media, Status lisensi.
  Otorisasi sama dengan panel Filament (permission website/brand/license).
- Menu topbar & mobile **Website** (+ tombol Panel Admin tetap ada).
- Samakan hak manager: lihat/buat/edit konten (tanpa hapus/brand/lisensi).

## [1.2.0] - 2026-12-04

### Fitur

- Landing page bisa diubah via CMS (tanpa page builder): badge/judul/
  sub-judul/tagline hero, saklar tampil section (statistik, testimoni,
  liputan media, FAQ, harga), dan 4 angka statistik. Judul mendukung
  `<br>`/`<span>` yang disanitasi (`HtmlSanitizer::cleanInline`).
- 5 test landing baru; total suite 227 test.

## [1.1.0] - 2026-12-04

Modul CMS White Label terintegrasi: 1 lisensi = 1 domain = 1 instalasi =
1 brand = banyak outlet. Bukan SaaS, bukan multi-tenant.

### Fitur

- Identitas brand global (nama, badan hukum, logo, favicon, 3 warna,
  kontak, WA, alamat, medsos) via **Website & Brand → Identitas Brand**,
  plus checklist kelengkapan buyer.
- CMS website opsional (bisa dimatikan tanpa mengganggu POS): halaman,
  kategori artikel, artikel, banner, menu navigasi, pustaka media —
  publik di `/halaman/{slug}` dan `/artikel/{slug}` + `sitemap-cms.xml`.
- Pustaka media: validasi tipe/ukuran, pratinjau, folder, hapus aman
  (ditolak bila dirujuk konten published/brand), downscale otomatis.
- API publik `GET /api/v1/brand` untuk branding aplikasi Flutter
  (cache lokal, offline-first, tanpa secret).
- Halaman admin Status Lisensi (payload, heartbeat, nonaktifkan +
  audit log); aktivasi tercatat di audit log.
- Nomor WhatsApp & email kontak terpusat (satu sumber untuk semua halaman).
- Permission baru `website` / `brand-manage` / `license-manage`
  (seeder non-destruktif `CmsPermissionSeeder`).
- 24 test baru (brand, CMS, API brand, aturan lisensi); total 221 test.

### Keamanan

- Gate lisensi paripurna: `RequirePair` kini global + prioritas di atas
  auth — instalasi belum pairing diarahkan ke `/__pair` walau belum login,
  termasuk seluruh rute panel admin (sebelumnya `/admin/*` lolos).
- API tanpa lisensi tetap JSON 403 `LICENSE_REQUIRED`; webhook dikecualikan.
- `LicenseClient::verify()` fail-closed: lock yang dihapus heartbeat /
  revokasi langsung berlaku pada request yang sama.
- Otorisasi CMS & brand via permission (kasir/gudang tidak punya akses).

### Dokumen

- `docs/CMS_WHITE_LABEL_AUDIT.md`, `CMS_WHITE_LABEL_ARCHITECTURE.md`,
  `CMS_WHITE_LABEL_USER_GUIDE.md`, `LICENSE_BUSINESS_RULES.md`,
  `FLUTTER_BRANDING.md`; `docs/API.md` + `DEPLOYMENT.md` (§13.5, §14) diperbarui.

## [1.0.0] - 2026-11-29

Rilis pertama yang dikemas untuk distribusi komersial (source code / whitelabel),
self-hosted per domain dengan License v3.

### Fitur

- POS kasir web: katalog, barcode, keranjang, tahan transaksi, pembayaran,
  kembalian, struk, dan mode offline (service worker + antrean sync).
- Multi-outlet dengan scope data per outlet.
- Inventori: stok, mutasi, stock opname, transfer antar outlet, alert stok minimum.
- Pembelian: purchase order, penerimaan, hutang supplier, auto-PO terjadwal.
- Akuntansi: jurnal, laba rugi, neraca, tutup hari, buku besar.
- CRM & loyalitas: pelanggan, grup, poin, tier, reward, deposit.
- Laporan penjualan, stok, keuangan, komisi, pembatalan, piutang.
- Panel admin Filament + dashboard retail `/app`.
- API v1 untuk aplikasi kasir Flutter (auth, produk, order, shift, laporan).
- PWA: manifest, service worker, prompt install, banner offline, toast update.
- 17 command artisan dan 14 job terjadwal (backup, reminder, expiry, SEO).

### Keamanan

- License v3: payload RSA-signed, lock AES-256-GCM per domain, heartbeat 24 jam,
  grace 7 hari.
- Gate lisensi untuk web **dan** API; webhook pembayaran tetap diizinkan agar
  status pembayaran tidak menggantung.
- CSRF aktif untuk checkout POS; endpoint AJAX POS wajib login + throttle.
- Demo account otomatis nonaktif di produksi (`pos:disable-demo-accounts`).

### Perbaikan

- Donut chart tidak lagi lonjong: canvas dikunci rasio 1:1 (dashboard & laporan).
- Grafik "Top 10 Produk" tidak lagi memakai wadah donut.
- Tes kedaluwarsa diperbaiki; suite menjadi 191 test / 636 assertion, semua lulus.
- PWA dapat dipasang dari dashboard `/app` (manifest + meta iOS + theme-color).
- Nginx: `no-cache` untuk `/sw.js` dan `/manifest.json`, immutable untuk `/build/`.
- CSS dashboard memakai `?v=<mtime>` sehingga perubahan tampilan langsung terlihat.

### Operasional

- `php artisan license:status` untuk cek domain, masa aktif, heartbeat, sisa grace.
- `DEPLOYMENT.md` bagian 13: prosedur update, rollback, dan khusus PWA.
- `VERSION` + `CHANGELOG.md` sebagai acuan rilis.
