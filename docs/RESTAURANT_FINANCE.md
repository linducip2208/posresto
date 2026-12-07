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

## Financial Intelligence v2.30 (engine terpusat)

> Koreksi: sejak v2.28 tip **masuk** `total_amount` (ditagih ke tamu) dan
> dicatat sebagai titipan (akun 2-5000), bukan pendapatan.

- **Engine tunggal**: `FinancialIntelligenceService` — ringkasan P&L,
  BEP rentang arbitrer, riwayat bulanan, simulasi 25–200% (murni),
  target harian, profit menu, kesehatan + alert. `BreakEvenService::compute`
  kini delegasi ke engine (output identik, teruji).
- **Sumber angka**: operasional dari `orders`/`order_items`/`returns`
  (completed+refunded; cancel/void dikecualikan); akuntansi dari jurnal
  neto (4-1000/4-1100 pendapatan, 5-1000 HPP) — keduanya dilaporkan
  berdampingan agar bisa direkonsiliasi.
- **HPP = yang terjual**: snapshot `order_items.unit_cost` per item +
  jurnal 5-1000. Pembelian & nilai stok TIDAK dihitung sebagai HPP.
- **Kas**: masuk = pembayaran sukses neto kembalian + topup deposit;
  keluar = beban + pembayaran hutang supplier (via PO outlet).
- **Kategori beban** (aditif, backward compatible): operasional, utilities,
  listrik, air, internet, gas, sewa, gaji, marketing, maintenance,
  perawatan, transportasi, peralatan, administrasi, lainnya.
  Tetap: sewa, gaji, utilities, listrik, air, internet, administrasi.
- **Periode zona Asia/Jakarta** (`APP_TIMEZONE` default): batas hari WIB
  untuk semua laporan; timestamp tersimpan sebagai wall-time zona aplikasi.
- **Halaman**: `/app/financial-dashboard` (filter preset + outlet + kustom,
  grafik Chart.js, simulasi, target, alert, profit menu).
- **API Flutter** (aditif): `GET /api/v1/reports/intelligence`.
- **Export**: `/export/laporan/bep` + `/export/laporan/profit-menu` (CSV/XLSX).
- **Test**: `FinancialIntelligenceTest` (21 tes) — rekonsiliasi, simulasi
  contoh 15jt/60%/25jt, target harian, kesehatan, menu, refund penuh/
  parsial, cancel, lintas bulan, isolasi outlet, WIB, idempotensi expense,
  valuasi, API, otorisasi.
