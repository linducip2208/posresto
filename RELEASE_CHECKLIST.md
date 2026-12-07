# RELEASE CHECKLIST — POS Resto v2.32

Gate §22. Tandai tiap baris PASS/FAIL. **Satu FAIL kritis = NOT READY.**

## A. Otomatis (lolos di mesin rilis)

- [x] `php artisan test` sqlite hijau: **525/525, 2557 assertions** (final §E)
- [x] Full suite MySQL 8.4.9 hijau: **525/525, 2557 assertions** — parity penuh
- [x] `migrate --force` bersih di MySQL kosong (000005–000009); seeder operasional manual & idempoten
- [x] Backup→restore nyata 145 tabel cocok
- [x] `view:cache` sukses; `sw.js` lolos `node --check`; CACHE_NAME `pos-resto-v8`
- [x] `TilloraPageAuditTest`: tanpa 500/404, tanpa Filament, tanpa dead-link
- [x] API kompatibel mundur (hanya tambah rute GET; kontrak v1 utuh)

## B. Manual staging (wajib sebelum serah terima)

- [ ] 1 order penuh tiap channel (dine-in, takeaway, delivery, QR) + split + merge + transfer meja
- [ ] KDS 2 stasiun: tiket ≤ 15 dtk + bunyi; advance→served; recall 1x
- [ ] Opname bahan → approve (stok bergerak + movement); write-off → approve (jurnal seimbang)
- [ ] Reservasi ganda ditolak; booked→completed langsung ditolak
- [ ] PIN waiter salah 5x → terkunci + hitung mundur
- [ ] Shift buka/tutup; kas cocok; cetak struk terbaca
- [ ] `license:status` valid; `/__pair` hanya untuk instalasi baru
- [ ] Akun demo nonaktif (`*@pos-retail.test` gagal login); `POS_DEMO_MODE=false`
- [ ] PWA ter-install di HP; QR meja dipindai → menu outlet benar
- [ ] Backup pertama + restore uji ke DB terpisah (prosedur `BACKUP_RESTORE_GUIDE.md`)

## C. Blocker eksternal (di luar kode — catat, jangan klaim selesai)

- [ ] Repo Flutter `posrestoflutter` diaudit: analyze 0 issue, test hijau, APK signed teruji 2 device
- [ ] Printer/scanner fisik PASS per `HARDWARE_COMPATIBILITY.md`
- [ ] Foto produk final (ComfyUI) terpasang di `public/marketing/mockup/`
- [ ] Data real: biaya rutin, gaji pokok, target BEP diinput via `/app/*`
- [ ] Smoke test + printer di server staging pelanggan

## D. Dokumen rilis (ada & akurat)

- [x] `CHANGELOG.md` + `VERSION`
- [x] `docs/COMMERCIAL_RELEASE_AUDIT.md`, `COMMERCIAL_FEATURE_SCORECARD.md`, `COMMERCIAL_TEST_RESULTS.md`
- [x] `docs/INSTALLATION_GUIDE.md`, `BACKUP_RESTORE_GUIDE.md`, `LICENSE_GUIDE.md`
- [x] `docs/FLUTTER_COMPATIBILITY.md`, `docs/HARDWARE_COMPATIBILITY.md`
- [x] `DEPLOYMENT.md` (demo policy + domain + flutter path + CACHE_NAME diperbaiki)

## E. Hasil final (diisi saat rilis)

- Suite final: **525 / 525** passed, **2557** assertions (sqlite + MySQL 8.4.9 identik, 7 Des 2026)
- Tambahan v2.30–v2.32: FinancialIntelligence(21), RestoOperational(3), KdsPing(2), Broadcast(6), ShiftReconciliation(5), LandingCms §15
- Status: READY WITH DOCUMENTED LIMITATIONS (batasan: Flutter APK — DITUNDA pemilik; hardware fisik UNVERIFIED — §C)
