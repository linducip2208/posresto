# COMMERCIAL TEST RESULTS — POS Resto v2.29

**Tanggal:** 7 Desember 2026 · **Target rilis:** v2.29.0

## 1. Laravel — sqlite (suite penuh)

- Perintah: `php artisan test` (`DB_CONNECTION=sqlite`, `:memory:`, `LICENSE_DEV_BYPASS=true`)
- Hasil final: **490 passed, 0 failed — 2345 assertions**
- Tambahan v2.29: `KdsPingTest` (2 tes) + revisi `LandingCmsTest` (kepatuhan §15; statistik basi dihapus).

## 2. Laravel — MySQL 8.4.9 staging (`posresto_testing`)

Wajib §18: SQLite saja tidak cukup. Subset kritis dijalankan dengan
`DB_CONNECTION=mysql DB_DATABASE=posresto_testing`:

- `FinancialCoreTest` (9) + `InventoryApprovalTest` (3) + `KdsPingTest` (2) + `KitchenFlowTest` (3) + `LandingCmsTest` (7)
- Hasil: **24/24 hijau** — termasuk guard reservasi `whereDate`, opname bahan, dan kepatuhan landing §15.

## 3. Migrasi & install

- `php artisan migrate --force` di database MySQL kosong: **bersih**, semua migrasi termasuk `2026_12_07_000005–000009`.
- `php artisan view:cache`: sukses. `node --check public/sw.js`: wajib lolos tiap rilis (CACHE_NAME `pos-resto-v8`).

## 4. Backup / restore nyata (bukti, bukan klaim)

- `mysqldump posresto_testing` → restore ke `posresto_restore`: **145 tabel cocok** (`information_schema`).
- DB scratch `posresto_restore` dihapus setelah verifikasi; `posresto_testing` dipertahankan untuk pengujian MySQL lanjutan.

## 5. Browser / perangkat

- `TilloraPageAuditTest`: seluruh rute `GET /app/*` merender tanpa 500/404; tanpa sisa Filament; tanpa dead-link.
- Browser desktop/tablet/HP + printer fisik + APK Flutter: **UNVERIFIED di mesin ini** — checklist di `RELEASE_CHECKLIST.md` + `docs/HARDWARE_COMPATIBILITY.md` + `docs/FLUTTER_COMPATIBILITY.md`.

## 6. v2.30 — Financial Intelligence

- `php artisan test` (sqlite): **511/511 hijau, 2451 assertions** (termasuk `FinancialIntelligenceTest` 21 tes baru).
- MySQL 8.4.9: FinancialIntelligence(21) + BreakEven(2) + FinancialCore(9) = **32/32 hijau**. MySQL menemukan 1 bug nyata (`count(distinct alias)` tak portabel di target harian) yang sudah diperbaiki + teruji di kedua DB.

## 7. Flutter (DITUNDA atas permintaan pemilik)

- Repo `posrestoflutter` sudah di-clone lokal (belum diaudit). Tidak ada perubahan API breaking di v2.30 (hanya tambah `GET /api/v1/reports/intelligence`, aditif).

## 8. Run lanjutan (v2.32)

- Bug kritis provider WA/Email (`where active` → `is_active`): 500 di MySQL, lolos di sqlite. Diperbaiki + `BroadcastTest` (6) + `ShiftReconciliationTest` (5).
- **Full suite MySQL 8.4.9: 525/525 hijau, 2557 assertions** — identik dengan sqlite. 2 test ID-hardcode diperbaiki (`requested_by => 1`, referensi RUTIN `-1`) agar portabel.
