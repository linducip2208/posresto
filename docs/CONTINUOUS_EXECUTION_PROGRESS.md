# Continuous Execution Progress — POS RESTO

Transformasi Retail → Restaurant POS. File ini checkpoint agar eksekusi
dapat dilanjutkan tanpa mengulang pekerjaan.

## Status
- [x] Phase 1: Repository & architecture audit (2026-12-05)
- [x] Phase 2: Database design + safe migration strategy (3 migrasi, 140 tabel, commit dbc956f)
- [x] Phase 3: Menu and catalog (modifier/kombo/channel price/availability + UI + API menu)
- [x] Phase 4: Table and reservation management (sesi/transfer/merge/reservasi/antrean + UI + API)
- [x] Phase 5: Order and cashier POS (CheckoutService resto: channel, modifier, service charge, tip, snapshot)
- [x] Phase 6: Waiter application (floor + sesi + order waiter + QR publik + shortcut PWA + PIN perangkat)
- [x] Phase 7: Kitchen Display System (routing multi-stasiun, parsial, recall, delayed + UI + API + scheduler)
- [x] Phase 8: Recipe and ingredient costing (header/versi/batch/FIFO/waste + UI + API)
- [x] Phase 9: Inventory and procurement (reuse + ledger bahan baru + batch/expiry)
- [x] Phase 10: Payments and finance (reuse + service charge/tip tercatat + distribusi tip)
- [x] Phase 11: Delivery and customer management (delivery terintegrasi + kurir + UI; reuse loyalty)
- [x] Phase 12: Reports and analytics (laporan resto channel/jam/menu/pelayan + reuse laporan existing)
- [x] Phase 13: Navigation and UI/UX overhaul (menu Resto desktop+mobile, 10 halaman fungsional)
- [x] Phase 14: API and mobile compatibility (16 endpoint resto + order aditif, kontrak lama utuh)
- [x] Phase 15: Security and permission audit (outlet check di semua aksi web+API, validasi server-side)
- [x] Phase 16: Full automated testing (454 hijau — lihat docs/audit/EXECUTION_PROGRESS.md)
- [x] Phase 17: Bug fixing and regression testing (relasi-basi, race lock, validasi — suite tetap hijau)
- [x] Phase 18: Documentation and finalization (audit set + panduan komersial + FINAL_RELEASE_REPORT)

## Checkpoint lanjutan (2026-12-16, POS Resto v2.38.0)
- [x] FIFO/FEFO bahan baku: batch opening, batch purchase, transfer antar
  outlet, waste, opname, stok manual web/API; HPP memakai biaya batch aktual.
- [x] API mobile aditif untuk penerimaan batch, transfer, waste, dan ledger mutasi.
- [x] PO campuran produk + bahan baku web/API; penerimaan PO otomatis
  memperbarui stok, membuat batch, menulis ledger/jurnal, idempoten via
  `stock_received_at`.
- [x] `pos:auto-po` membuat draft untuk produk dan bahan baku di bawah
  minimum; item yang sudah tercakup PO terbuka tidak diduplikasi.
- [x] Migrasi baru lokal sudah diterapkan: `2026_12_16_000001_add_raw_material_items_to_purchase_orders`.
- [x] Tes penuh terakhir: 564/564 hijau, 2773 assertions.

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
