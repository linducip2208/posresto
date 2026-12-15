# Checklist Serah Terima Pelanggan — POS Resto v2.32

Sumber: `RELEASE_CHECKLIST.md` §B + `docs/COMMERCIAL_RELEASE_CHECKLIST.md`. **Satu FAIL kritis = NOT READY, tidak boleh serah terima.**

## 1. Instalasi (teknisi)

- [ ] Server sesuai `INSTALLATION_GUIDE` (PHP 8.3, MySQL 8.0+, Nginx, Supervisor, SSL, HTTPS bila pakai BT printer)
- [ ] `npm run build` + `view:cache` tanpa error; `node --check public/sw.js` lolos (`pos-resto-v8`)
- [ ] `migrate:status` tanpa pending; seeder starter jalan (master resto, tanpa transaksi demo bila produksi)
- [ ] Pairing `/__pair` sukses; `php artisan license:status` valid; `LICENSE_DEV_BYPASS=false`
- [ ] Akun owner dibuat; akun demo `*@posresto.test` nonaktif (`pos:disable-demo-accounts --force`, `POS_DEMO_MODE=false`)

## 2. Uji fungsional (bareng pemilik, di server/staging pelanggan)

- [ ] Login owner + kasir + waiter; PIN waiter diuji (salah 5x → terkunci + hitung mundur)
- [ ] 1 order penuh tiap channel: dine-in, takeaway, delivery (zona tarif), QR meja
- [ ] Split bill + merge + pindah meja; ubah qty; 1 cancel/retur → jurnal seimbang
- [ ] KDS 2 stasiun: tiket muncul ≤15 dtk + bunyi, advance → served, recall 1x, flag terlambat jalan
- [ ] 1 menu ber-resep dilunasi → stok bahan berkurang + ledger FIFO ada
- [ ] Opname bahan → approve (stok bergerak + movement `opname`); write-off → approve (jurnal `writeoff` seimbang)
- [ ] Reservasi: booking ganda meja sama (±2 jam) ditolak; booked → completed langsung ditolak
- [ ] Shift dibuka & ditutup; kas cocok (QRIS tidak masuk laci); struk 80mm terbaca
- [ ] Pembayaran tunai + QRIS terekonsiliasi di laporan (syarat lulus mutlak)

## 3. Perangkat & lapangan

- [ ] PWA ter-install di HP; QR meja ditempel & dipindai → menu outlet benar
- [ ] Printer dapur/struk + scanner diuji per `HARDWARE_COMPATIBILITY.md` (10x cetak, kertas habis→retry manual, encoding Rp/é, foto struk dilampirkan). Tulis merek/tipe/hasil: ____
- [ ] APK kasir/waiter (bila dipakai): login, order offline→sync, cetak — versi APK: ____

## 4. Data real & dokumen

- [ ] Data real diinput: biaya rutin bulanan, gaji pokok, target BEP, menu + resep + stok awal
- [ ] Backup pertama dibuat + restore diuji ke DB terpisah (`BACKUP_RESTORE_GUIDE.md`)
- [ ] Dokumen diserahkan: `USER_GUIDE`, `BACKUP_RESTORE_GUIDE`, `LICENSE_GUIDE`, kredensial owner, `.env` cadangan terpisah

## Tanda tangan

| Peran | Nama | Tanggal | TTD |
|---|---|---|---|
| Teknisi | | | |
| Pemilik resto | | | |

Catatan blocker (jujur ditulis, bukan disembunyikan): ____
