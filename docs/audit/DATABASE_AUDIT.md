# DATABASE AUDIT — POS RESTO v2.22.0

DB: `posresto`, 143 tabel (104 warisan + 39 resto), MySQL 8.4.

## Migrasi resto (forward-only, semua ada down)
- `2026_12_05_000001` fondasi (28 tabel): dining, reservasi, modifier,
  kombo, channel, availability, kitchen, order extensions.
- `2026_12_05_000002` resep (headers/versions/preparations, batch,
  locations, wastage + kolom bahan).
- `2026_12_05_000003` `ingredient_movements` (ledger bahan; stock_movements
  produk TIDAK diubah karena `product_id` NOT NULL historis).
- `2026_12_05_000004` `tip_distributions`.
- `2026_12_05_000005` `menu_combos.product_id`.
- `2026_12_06_000001` `waiter_calls`.
- `2026_12_06_000002` `raw_materials.product_id` (sub-resep).
- `migrate:status` 8/8 ran; `migrate:fresh` hijau via suite (sqlite).

## Integritas (kueri langsung, 2026-12-06)
- 0 order_items/payments/ticket-items yatim; 0 sesi open tanpa order berlebih;
  0 status meja invalid; FK lengkap di tabel resto.

## Indeks & constraint
- Unique: session_number, ticket_number, reservation_number, delivery_number,
  combo code/outlet, station code/outlet, batch per (material,outlet)+status.
- Index: outlet+status di sesi/tiket/waiting/waste; expiry batch; ref movement.

## Catatan
- `product_id` nullable di combo → kombo tanpa produk (legacy) tetap valid.
- Stok negatif ditolak kecuali `allow_negative`.
- Bahan matang yang dibatalkan tidak kembali ke stok (kebijakan eksplisit).
