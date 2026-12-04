# Restaurant Finance — POS RESTO

Dipakai ulang penuh dari retail (jurnal, akun, biaya, anggaran, aset,
deposit, cicilan, kas/drawer, shift, pajak) + tambahan resto:

- `service_charge_amount`: % dari kena pajak (setting
  `service_charge_percent`, override per order 0–100, dihitung server).
- `tip_amount`: tercatat per order, tidak masuk total tagihan.
- Split bill existing (`parent_order_id`, jurnal `order_split`).
- Split/partial payment existing (`payments` ganda per order).
- Refund: `order_refunds` (pending/approved/rejected/completed) +
  alur retur/cancel existing (jurnal balik, deposit kembali).
- Laporan existing (sales/stock/finance) membaca tabel order baru —
 otomatis mencakup channel resto; filter per channel tersedia di data
  (`order_channel`) untuk kustomisasi laporan tahap berikut.

Idempotency pembayaran: `client_uuid` (API) + transaksi DB + validasi
server-side harga/stok/outlet. Duplikat ditolak tanpa potong stok ganda
(teruji).
