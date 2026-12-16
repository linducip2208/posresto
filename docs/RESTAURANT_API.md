# Restaurant API — POS RESTO (v1, aditif)

Base: `/api/v1` (auth `auth:api`, throttle 120/mnt). Semua endpoint resto
memakai isolasi outlet: `outlet_id` tidak valid/asing → 403.

## Order (diperluas, kompatibel mundur)
- `POST /orders` + field resto opsional: `order_channel`
  (walk_in/dine_in/takeaway/pickup/delivery/qr/counter/waiter/online),
  `dining_table_id`, `table_session_id`, `guest_count`,
  `service_charge_percent`, `tip_amount`,
  `items[].item_notes`, `items[].modifiers[]` (`modifier_option_id`, `quantity`).
- `POST /orders/sync-batch` mendukung field resto yang sama per entri.
- Respons order kini memuat `order_channel`, `service_charge_amount`,
  `tip_amount`, `dining_table_id`, `table_session_id`, snapshot item.

## Resto
- `GET /resto/menu?outlet_id=&channel=dine_in` — menu aktif + harga channel,
  modifier per item, stasiun dapur, flag sold-out.
- `GET /resto/modifiers?outlet_id=`
- `GET /resto/tables?outlet_id=` — area + meja + status.
- `POST /resto/sessions/open` — `dining_table_id`, `guest_count?`.
- `POST /resto/sessions/{id}/close`, `POST /resto/sessions/{id}/transfer`.
- `GET /resto/reservations?outlet_id=&date=`
- `GET /resto/kitchen/stations?outlet_id=`
- `GET /resto/kitchen/tickets?outlet_id=&station_id=&status=`
- `POST /resto/kitchen/tickets/{id}/advance` (`to`: accepted/preparing/ready/served/cancelled)
- `POST /resto/kitchen/tickets/{id}/recall`
- `GET /resto/recipes`, `POST /resto/recipes/versions/{id}/calculate`
- `POST /resto/recipes`, `POST /resto/recipes/items`
- `GET /resto/ingredients?outlet_id=`, `GET /resto/ingredients/batches?outlet_id=&raw_material_id=&status=`
- FIFO/FEFO otomatis (butuh izin `inventori/view|create|edit`):
  - `POST /resto/ingredients/batches` — terima batch
    `{raw_material_id*, quantity*, unit_cost*, received_date?, expiry_date?, batch_number?, notes?}`.
  - `POST /resto/ingredients/transfer` — transfer antar outlet
    `{raw_material_id*, to_outlet_id*, quantity*, notes?}`; batch, expiry,
    dan biaya layer FEFO/FIFO ikut pindah.
  - `POST /resto/ingredients/waste` — catat waste
    `{raw_material_id*, quantity*, waste_date*, reason*, notes?}`; biaya aktual batch.
  - `GET /resto/ingredients/movements?outlet_id=&raw_material_id=&type=&limit=` —
    riwayat mutasi per batch dengan `ingredient_batch_id`, `unit_cost`, `total_cost`.
- Total 21 endpoint resto (lihat `route:list --path=resto`).

## Web UI
- `/app/floor-plan`, `/app/waiter`, `/app/kitchen-display` (refresh 60 dtk),
  `/app/reservations`, `/app/menu-modifiers`, `/app/recipes`,
  `/app/resto-reports`, `/app/ingredient-batches`, `/app/food-wastage`.
- Aksi tulis: `POST/DELETE /app/resto/*` (26 aksi tulis + 2 halaman waiter,
  session auth + outlet check), termasuk PIN waiter, distribusi tip,
  isi kombo, sold-out, harga channel, jadwal tampil, batch/waste, merge sesi.
- Publik tanpa login: `/qr/{outlet}/{meja?}` + order (throttle ketat).

## Kontrak yang TIDAK berubah
Endpoint retail/Flutter lama (products, orders, payments, inventory,
purchase, loyalty, reports) tetap sama; field resto semuanya opsional.
