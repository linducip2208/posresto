# Backend Mobile Compat — patch kasir Flutter (v3.01)

Tujuan: menutup kesenjangan kontrak antara aplikasi kasir
(`posrestoflutter`, `ApiConfig.baseUrl → /api/v1`) dan backend ini,
tanpa mengubah perilaku web yang sudah berjalan. Semua perubahan aditif.

## Patch A — open-bill + alias resto (`OrderController`)
- `POST /orders` & `POST /orders/sync-batch`: `payments` boleh kosong
  (`nullable`) → order `pending` (dapur tetap di-route via `KitchenService`).
- Flag `kitchen_fire` diterima (boolean, informasional).
- Alias dinormalisasi sebelum validasi: `table_id`/`table_number` →
  `dining_table_id`; `modifiers.*.modifier_id` → `modifier_option_id`;
  `items.*.note`/`kitchen_note` → `item_notes`.
- Field baru diterima: `waiter_name` (digabung sebagai tag di `order_notes`),
  `note` (fallback `order_notes`), `order_notes` per entry sync-batch.
- Default `SystemSetting::getOrderTypes()` kini mencakup tipe resto
  (`dine_in/takeaway/delivery/online/...`), selaras `RestaurantStarterSeeder`.

## Patch B — meja + dapur
- `GET /api/v1/tables?outlet_id=` → `RestaurantController@tablesFlat`:
  `[{id, number, name, capacity, status, current_order_id}]`
  (`cleaning` dipetakan ke `dirty` untuk kontrak mobile).
- `POST /api/v1/tables/{id}/status {status}` → `setTableStatus`
  (via `TableService::setTableStatus` + event audit).
- `POST /api/v1/orders/{order}/kitchen-status {kitchen_status: new|cooking|ready|served}`
  → `OrderController@kitchenStatus`: tiket terbuka dilangkahkan setahap
  demi setahap mengikuti matriks `KitchenService::FLOW`; item disinkronkan.

## Patch C — resep alias (`RestaurantController`)
- `GET /api/v1/recipes?product_id=` → `recipeLookup`
  (`{product_id, product_name, items[]}`, 404 bila belum ada).
- `POST /api/v1/recipes {product_id, items[]}` → `recipeSave`
  (header + versi aktif + item, hitung HPP).

## Patch D — kecil
- `POST /api/v1/raw-materials`: `code`/`unit_id` opsional; kode dibuat
  otomatis (`BB-yymmdd-XXXX`) bila kosong (+ migrasi nullable).
- `POST /api/v1/held-carts`: `items.*.qty` diterima sebagai alias `quantity`.
- `GET /api/v1/attendances/history` (milik sendiri; owner filter bebas).
- `GET /api/v1/reports/purchases` (agregat PO per status + top supplier).

## Patch E — gambar (foto produk, logo)
- Produk: `GET /api/v1/resto/menu` & `GET /api/v1/products` selalu membawa
  `image_url` ABSOLUT (`https://<domain>/products/<slug>.jpg`,
  fallback `/storage/...` untuk upload CMS). Jangan pakai field `image`
  (path relatif) dan JANGAN hardcode path lama (`/assets/posretail/...`
  sudah dihapus dari repo).
- `GET /api/v1/brand` → `logo_url`, `secondary_logo_url`, `favicon_url`
  (absolut) untuk splash/login/header.
- Aturan tampil: pakai `image_url`; bila null/kosong → placeholder lokal;
  WAJIB `errorBuilder` (URL rusak tidak boleh jadi blank).
- HTTPS wajib — Android memblokir `http://` (cleartext).
- Disarankan cache disk (cached_network_image) + preload halaman kasir.

## Migrasi
- `2026_12_08_000001_nullable_raw_material_code_unit.php` (raw SQL; tanpa dbal).

## Test
- `tests/Feature/ApiTest.php`: 10 test baru (open-bill, alias, sync-batch,
  kitchen-status, tables flat+status, recipe alias, raw-material auto-code,
  held-cart qty, purchases+history) + koreksi 1 test usang.
- `tests/Feature/MasterDataApiTest.php`: kontrak raw-material tanpa code/unit
  diperbarui (201 + kode otomatis).
