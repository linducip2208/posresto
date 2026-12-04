# Continuous Execution Progress — POS RESTO

Transformasi Retail → Restaurant POS. File ini checkpoint agar eksekusi
dapat dilanjutkan tanpa mengulang pekerjaan.

## Status
- [x] Phase 1: Repository & architecture audit (2026-12-05)
- [x] Phase 2: Database design + safe migration strategy (3 migrasi, 139 tabel, commit dbc956f)
- [ ] Phase 3: Menu and catalog
- [ ] Phase 4: Table and reservation management
- [ ] Phase 5: Order and cashier POS
- [ ] Phase 6: Waiter application
- [ ] Phase 7: Kitchen Display System
- [ ] Phase 8: Recipe and ingredient costing
- [ ] Phase 9: Inventory and procurement
- [ ] Phase 10: Payments and finance
- [ ] Phase 11: Delivery and customer management
- [ ] Phase 12: Reports and analytics
- [ ] Phase 13: Navigation and UI/UX overhaul
- [ ] Phase 14: API and mobile compatibility
- [ ] Phase 15: Security and permission audit
- [ ] Phase 16: Full automated testing
- [ ] Phase 17: Bug fixing and regression testing
- [ ] Phase 18: Documentation and finalization

## Audit findings (Phase 1)
- Laravel 13, PHP ^8.3, MySQL, Tillora UI (Blade+Tailwind4+Alpine), Vite.
- 72 migrations, 88 models, 52 controllers, 209 blade views, 78 test files.
- Restaurant tables DIHAPUS oleh `2026_10_04_000001_remove_restaurant_tables_and_columns`:
  drop `table_areas`, `tables`, `kitchen_tickets`, `reservations`, kolom `orders.table_id`,
  default `orders.order_type` diubah `dine_in` → `walk_in`.
- Struktur resto yang TETAP ADA dan dipakai ulang: `raw_materials`, `recipe_items`,
  `unit_conversions`, `discount_templates`, `installments`, `shifts`,
  `cash_drawer_transactions`, `payments`, `deliveries`, `customers/loyalty`,
  `purchase_orders`, `stock_movements/opnames/transfers`, `journal_*`, `audit_logs`.
- `orders` saat ini: parent_order_id (split bill), client_uuid (idempotency),
  queue_number, order_notes, deposit/remaining/installment. BELUM ada:
  table/session link, service_charge, tips, channel, snapshot historis.
- `order_items` BELUM ada: modifier snapshot, notes per item, status produksi,
  harga snapshot (hanya unit_price/discount).
- Nav saat ini retail: Dashboard/POS/Sales/Catalog/Purchasing/People/Reports/
  Marketing/Website/Tools/Admin. Perlu jadi nav resto (Overview/Sales/Floor/
  Kitchen/Menu/Inventory/Purchasing/Customers/Delivery/Finance/HR/Reports/System).
- Aturan eksekusi: forward-only migrations, jangan hapus API retail Flutter,
  KDS harus multi-station + partial, resep harus ada costing/satuan/yield/waste.

## Decisions
- Tabel resto baru pakai nama `dining_*` / `kitchen_*` / `modifier_*` / `menu_*`
  agar tidak bentrok dengan histori drop `tables/table_areas/kitchen_tickets/reservations`.
- `products` = menu items (reuse + kolom resto tambahan), `raw_materials` =
  ingredients (reuse + kolom batch/expiry/valuation), `recipe_items` reuse + costing.
- Setiap transaksi simpan snapshot harga/pajak/diskon/modifier (immutable history).
- Stok berbasis `stock_movements` ledger; tidak ada perubahan stok tanpa ledger.
