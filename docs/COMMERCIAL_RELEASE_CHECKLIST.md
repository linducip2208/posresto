# COMMERCIAL RELEASE CHECKLIST — POS RESTO

## Wajib lulus sebelum serah terima ke pelanggan
- [ ] `php artisan test` hijau di server staging (salin DB produksi).
- [ ] `npm run build` + `view:cache` tanpa error.
- [ ] `migrate:status` tanpa pending; seeder starter jalan.
- [ ] Pairing lisensi `/__pair` sukses; `license:status` OK.
- [ ] Login owner + kasir + waiter; PIN waiter diuji bila aktif.
- [ ] 1 order penuh tiap channel (dine-in, takeaway, delivery, QR).
- [ ] KDS: tiket muncul, maju hingga served, recall 1x.
- [ ] Resep: 1 menu ber-resep lunas → stok bahan berkurang + ledger ada.
- [ ] Shift dibuka & ditutup; kas cocok.
- [ ] Backup dibuat + restore diuji di DB terpisah.
- [ ] PWA ter-install di HP; QR meja ditempel & dipindai.
- [ ] Printer dapur/struk terhubung (bila dipakai).
- [ ] Dokumen serah terima: USER_GUIDE + BACKUP_RESTORE + kredensial owner.

## Dinyatakan gagal rilis bila
Tes gagal, migrasi pending, lisensi belum pairing, atau pembayaran tunai/QRIS
tidak terekonsiliasi di uji coba.

## Delta v2.28.0 (wajib sebelum naik produksi)
- [ ] `migrate:status` mencakup `000005`–`000009` (akurasi finansial, retur
      varian, PO flag, soft-delete item, opname approval).
- [ ] 1 opname bahan → approve → stok berubah + movement `opname` ada.
- [ ] 1 write-off → pending → approve → stok berkurang + jurnal `writeoff` seimbang.
- [ ] Reservasi: booking ganda meja sama ditolak; booked → completed langsung ditolak.
- [ ] PIN waiter salah 5x → terkunci sementara dengan hitung mundur.
- [ ] Halaman compare PSEO tidak menampilkan HPP/stok (view orphan dihapus).
