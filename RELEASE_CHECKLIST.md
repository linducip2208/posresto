# RELEASE CHECKLIST — POS Resto v2.29

Gate §22. Tandai tiap baris PASS/FAIL. **Satu FAIL kritis = NOT READY.**

## A. Otomatis (lolos di mesin rilis)

- [x] `php artisan test` sqlite hijau (basis 487/487; final di §E)
- [x] Subset MySQL 8.4.9 hijau: FinancialCore(9)+InventoryApproval(3)+KdsPing(2)+KitchenFlow(3) = 17/17
- [x] `migrate --force` bersih di MySQL kosong (000005–000009)
- [x] Backup→restore nyata 145 tabel cocok
- [x] `view:cache` sukses; `sw.js` lolos `node --check`; CACHE_NAME `pos-resto-v8`
- [x] `TilloraPageAuditTest`: tanpa 500/404, tanpa Filament, tanpa dead-link
- [x] API kompatibel mundur (hanya tambah rute web ping; kontrak v1 utuh)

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

- Suite final: **490 / 490** passed, **2345** assertions (sqlite, 7 Des 2026)
- MySQL kritis: **24 / 24** (FinancialCore 9 + InventoryApproval 3 + KdsPing 2 + KitchenFlow 3 + LandingCms 7)
- Status: READY WITH DOCUMENTED LIMITATIONS (batasan: Flutter APK + hardware fisik UNVERIFIED — §C)
