# Restaurant Testing — POS RESTO

Suite: PHPUnit 12, sqlite :memory:, `LICENSE_DEV_BYPASS=true`.

## Hasil terakhir
428 tests / 1900 assertions — SEMUA HIJAU (42 detik).

## Tes resto baru (17)
- `TableSessionTest` (3): buka sesi, tolak sesi ganda, transfer+merge,
  tolak tutup saat order aktif.
- `KitchenFlowTest` (3): routing multi-stasiun, flow + recall, idempotency.
- `RecipeCostingTest` (2): costing + konsumsi FIFO, tolak stok kurang.
- `RestaurantPagesTest` (3): render 5 halaman, aksi web, checkout resto
  end-to-end (meja + modifier + service charge + KDS + resep + snapshot).
- `RestaurantApiTest` (3): isolasi outlet menu, alur meja→order→KDS via API,
  idempotency client_uuid (tanpa double potong stok).
- `PosP3Test` (diperbarui, 2 asersi): KDS terbentuk tiap checkout; tabel
  legacy tetap hilang, domain baru ada.

## Perintah
- `php artisan test` — full suite.
- `php artisan test tests/Feature/RestaurantApiTest.php` — API resto.
- `php artisan test tests/Feature/KitchenFlowTest.php` — KDS.
- QA browser: `npm run qa:browser` (butuh Chrome + server lokal).
- Aset: `npm run build`, `php artisan view:cache`, `node --check public/sw.js`.
