# Restaurant Database Architecture — POS RESTO

Tanggal: 2026-12-05. Database aktif: `posresto` (dicopy dari `pos_retail`, 104 tabel).

## 1. Prinsip
- Forward-only: tidak ada `drop` tabel historis, tidak ada edit migrasi lama.
- Tabel resto yang pernah di-drop (`tables`, `table_areas`, `kitchen_tickets`,
  `reservations` oleh `2026_10_04_000001`) TIDAK dihidupkan ulang dengan nama lama
  kecuali `kitchen_tickets` yang dibuat ulang dengan skema lebih kaya
  (nama domain baru: `dining_*` agar histori drop tetap bermakna).
- Reuse: `products` = menu items, `categories` = kategori menu,
  `raw_materials` = ingredients, `recipe_items` = resep, `unit_conversions` = konversi,
  `orders/order_items/payments/shifts` = fondasi transaksi (diperluas, bukan diganti).
- Setiap transaksi menyimpan snapshot (harga/pajak/diskon/modifier) — immutable.
- Semua perubahan stok lewat `stock_movements` ledger. Tidak ada update stok diam-diam.

## 2. Domain A — CORE (reuse)
`users`, `roles`, `permissions` (via `role_permission`), `outlets`, `user_outlet`,
`business_settings` → `system_settings`, `audit_logs`. Outlet isolation via
`HasOutletScope` + `authorizeOutlet()` tetap berlaku.

## 3. Domain B — MENU
Baru: `modifier_groups`, `modifier_options`, `menu_item_modifier_groups`,
`menu_combos`, `menu_combo_items`, `menu_channel_prices`, `menu_availability`.
Reuse + perluasan: `products` (+kolom resto), `product_variants` (=varian menu),
`categories`, `units`, `discount_templates`.

## 4. Domain C — TABLE
Baru: `dining_areas`, `dining_tables`, `table_sessions`, `table_status_events`,
`reservations` (baru, skema resto penuh), `reservation_guests`, `waiting_lists`,
`table_merges`. Aturan: satu meja hanya 1 sesi `open` aktif (unique partial
ditegakkan di aplikasi + index); transfer/merge tercatat, riwayat tidak hilang.

## 5. Domain D — ORDER
Perluasan `orders`: `dining_table_id`, `table_session_id`, `order_channel`
(dine_in/takeaway/pickup/delivery/qr/counter/waiter/online),
`service_charge_amount`, `tip_amount`, price/tax snapshot tetap.
Perluasan `order_items`: `item_notes`, `production_status`, snapshot
(`product_name`, `unit_price_snapshot`, `tax_snapshot`, `discount_snapshot`).
Baru: `order_item_modifiers`, `order_status_events`, `order_fulfihments`
(delivery/pickup), `order_cancellations`, `order_refunds`, `order_adjustments`.

## 6. Domain E — KITCHEN (KDS)
Baru: `kitchen_stations`, `menu_item_stations`, `kitchen_tickets` (recreate kaya),
`kitchen_ticket_items`, `kitchen_ticket_events`, `kitchen_station_users`,
`kitchen_printer_settings`. Flow: NEW → ACCEPTED → PREPARING → READY → SERVED.
Satu order → N tiket (per stasiun). Status tiket independen dari status bayar.

## 7. Domain F — RESEP & FOOD COST
Reuse: `raw_materials` (+kolom batch/expiry/valuation), `recipe_items` (+yield/loss),
`unit_conversions`. Baru: `recipe_headers`, `recipe_versions`, `recipe_preparations`,
`ingredient_batches` (FIFO/FEFO), `food_wastages`, `food_wastage_items`.
Contoh resep: ayam geprek, nasi goreng, kopi susu, es teh, burger, pizza, pasta.

## 8. Domain G — INVENTORY
Reuse: `stock_movements` (ledger), `stock_opnames`, `stock_transfers`,
`products/current_stock` sebagai cache (sumber kebenaran = ledger).
Baru: `inventory_locations`, `stock_reservations` (opsional tahap 2).
Konsumsi resep tercatat sebagai `stock_movements` tipe `recipe_consume`.

## 9. Domain H–M
Reuse penuh: purchasing (`suppliers/purchase_orders/receiving/payables`),
payment/shift (`payments/shifts/cash_drawer_transactions`), delivery
(`deliveries`), customer/loyalty (`customers/loyalty_points/tiers/coupons`),
staff (`users/roles/rosters/attendances`), finance (`journal_*/expenses/budgets`).

## 10. Urutan migrasi resto
1. `2026_12_05_000001` fondasi resto: dining + reservations + modifier + combo +
   availability + kitchen + perluasan orders/order_items.
2. `2026_12_05_000002` recipe & costing: recipe headers/versions, ingredient
   batches, wastage + perluasan raw_materials/recipe_items.
3. Tahap berikut ( bila diperlukan ): fulfillment, channel prices seed, index tuning.
