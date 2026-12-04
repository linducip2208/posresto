# Restaurant Data Migration — POS RESTO

Strategi upgrade aman untuk instalasi lama (pos_retail maupun posresto awal).

## Prinsip
- Semua migrasi resto BERSIFAT TAMBAHAN (CREATE TABLE / ADD COLUMN dengan
  guard `Schema::hasTable`/`hasColumn`). Tidak ada DROP, tidak ada rename,
  tidak ada edit migrasi lama.
- Histori drop 2026_10_04 (`tables`, `table_areas`, `kitchen_tickets`,
  `reservations`, kolom `orders.table_id`) DIBIARKAN sebagai fakta sejarah.
  Domain baru memakai nama berbeda (`dining_*`, `kitchen_*` recreate,
  `reservations` recreate) sehingga upgrade dari DB lama maupun fresh
  install menghasilkan skema akhir yang sama.
- Data lama (produk, order, stok, jurnal) TIDAK DISENTUH. Kolom baru
  nullable/default sehingga baris lama tetap valid.

## Urutan migrasi resto
1. `2026_12_05_000001` fondasi (dining, reservasi, modifier, kombo,
   availability, kitchen, perluasan orders/order_items/products) — 28 tabel.
2. `2026_12_05_000002` resep & costing (headers, versions, preparations,
   batches, locations, wastage + kolom raw_materials/recipe_items).
3. `2026_12_05_000003` ingredient_movements (ledger bahan; stock_movements
   produk tidak diubah karena `product_id` NOT NULL historis).

## Seeder (idempotent, aman dijalankan ulang)
- `RestaurantStarterSeeder`: 4 stasiun + 3 area/12 meja per outlet,
  4 grup modifier contoh, merge tipe order resto
  (walk_in, dine_in, takeaway, pickup, delivery, qr, counter, waiter, online),
  `service_charge_percent` default 5. Terdaftar di `DatabaseSeeder`.

## Rollback
Setiap migrasi punya `down()` lengkap (drop tabel baru, drop kolom baru).
Rollback hanya untuk darurat; data transaksi resto yang sudah berjalan
ikut terhapus — backup dulu (`mysqldump`).
