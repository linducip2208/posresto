# Restaurant Inventory — POS RESTO

## Dua ledger (sengaja dipisah)
- `stock_movements` — produk/menu (historis, `product_id` NOT NULL, tak diubah).
- `ingredient_movements` — bahan baku (baru): consume/waste/adjustment/
  transfer/purchase + `balance_after` + batch. Alasan: skema lama tidak
  mengizinkan baris tanpa produk.

## Bahan baku (`raw_materials` + perluasan)
`category`, `is_semi_finished`, `valuation_method`, `track_batch`,
`track_expiry`, `allow_negative` (default false → stok minus ditolak).

## Batch (`ingredient_batches`)
Nomor batch, sisa, biaya, tanggal terima/kedaluwarsa, supplier/PO.
Konsumsi memakai FIFO/FEFO (kedaluwarsa terdekat dulu; kedaluwarsa dilewati).
Halaman: data via `GET /resto/ingredients/batches`; UI kelola batch
menyusul (saat ini via receiving/purchase + API).

## Waste (`food_wastages` + items)
Alasan wajib (spoiled/overcooked/expired/customer_return/prep_waste),
pencatat wajib, mengurangi stok + biaya. UI ringkas di halaman resep
tahap berikut; backend + model siap.

## Dipakai ulang
PO/receiving (`purchase_orders`), retur supplier, transfer antar outlet,
opname, bin, unit conversion, minimum stock & alert existing.
