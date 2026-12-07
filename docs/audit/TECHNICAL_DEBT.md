# TECHNICAL DEBT — POS RESTO (jujur, diprioritaskan)

## Dibayar lunas sesi ini
- Jurnal HPP=0, cancel tanpa txn, stok/voucher race, relasi basi event,
  policy slug salah, refund pakai harga client, retur tanpa lock/outlet,
  webhook tanpa lock, shift/deposit race, KDS tanpa matriks, N+1 modifier,
  QR diam-diam buang item, webhook duplikat, unique code global, down() FK.

## Tersisa (diterima sadar)
1. **Ekspor laporan tanpa cap 93 hari** (web ReportExportController) — P2.
   API sudah cap. Perlu paginasi ekspor/cap sama.
2. **Queue untuk efek samping** — notif WA/email sudah after-commit di cancel;
   checkout masih sinkron (acceptable: cepat, teruji).
3. **SKU/barcode generate max+1** — race super-jarang, gagal loud (500) bukan
   silent. Butuh sequence bila impor paralel besar.
4. **Uji beban** — belum ada; butuh staging + data volume.
5. **P&L konsolidasi otomatis** — parsial (laba kotor ada; net menyusul).
6. **Impor massal non-menu** — hanya menu + bank statement.
7. **Geofence zona delivery** — seleksi manual (flat fee fallback ada).
8. **Log 192MB warisan** — butuh rotasi log OS-level.
9. **OutletScope mati tanpa auth** — by design (job eksplisit); jangan ubah
   global tanpa audit job/seed.
10. **canAccess berbasis permission string** — konsisten; Policy hanya Order.
