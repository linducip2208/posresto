# API REFERENCE — POS RESTO v1

Rujukan otoritatif ringkas; kontrak penuh: `docs/API.md`,
`docs/RESTAURANT_API.md`, `docs/API_CONTRACT_MOBILE_PARITY.md`.

Base `/api/v1`, auth Sanctum `auth:api`, throttle 120/mnt.

## Retail (kontrak lama, tetap kompatibel)
Auth, products, categories, orders (+split, sync-batch), payments, shifts,
inventory, purchasing (PO produk + PO bahan baku), loyalty, reports,
deliveries, webhooks.

## Resto (aditif, outlet-checked)
- `GET /resto/menu?outlet_id=&channel=` — menu + modifier + harga channel.
- `GET /resto/modifiers`
- `POST /orders` + `order_channel`, `table_session_id`, `dining_table_id`,
  `service_charge_percent`, `tip_amount`, `items[].modifiers`,
  `items[].item_notes`, `delivery_address`, `delivery_zone_id` — respons memuat snapshot.
- `POST /orders/sync-batch` — field resto yang sama per entri.
- Meja: `GET /resto/tables`, `POST /resto/sessions/open|{id}/close|transfer`.
- Dapur: `GET /resto/kitchen/stations|tickets`,
  `POST .../tickets/{id}/advance|recall`.
- `POST /resto/reservations` (baca) — tulis reservasi via web.
- Resep: `GET /resto/recipes`, `POST /resto/recipes|items|calculate`.
- `DELETE /resto/order-items/{id}` — batal item (order aktif saja).
- `PATCH /resto/order-items/{id}` — ubah qty item (order aktif saja).
- Bahan baku FIFO/FEFO: `GET /resto/ingredients/batches`,
  `POST /resto/ingredients/batches|transfer|waste`,
  `GET /resto/ingredients/movements` (izin `inventori/view|create|edit`).
- PO API menerima baris produk lama atau `{type:"raw_material",
  raw_material_id, quantity, unit_price, batch_number?, expiry_date?}`.
  Penerimaan otomatis membuat batch FIFO dan memperbarui stok bahan.

Semua angka uang desimal string "15.00"; waktu ISO-8601 Asia/Jakarta.
