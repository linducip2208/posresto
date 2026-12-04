# Restaurant ERD — POS RESTO

Legenda: (PK), (FK), * reuse retail, + baru resto.

```
outlets * ─┬─ dining_areas + ── dining_tables + ─┬─ table_sessions + ── orders *
           │       │                             │     └─ table_status_events +
           │       └─ (area_type indoor/outdoor/vip, floor)
           ├─ kitchen_stations + ─┬─ menu_item_stations + ── products *
           │       │              └─ kitchen_tickets + ─┬─ kitchen_ticket_items +
           │       │                                   └─ kitchen_ticket_events +
           │       └─ kitchen_station_users + / kitchen_printer_settings +
           ├─ reservations + ── reservation_guests +
           ├─ waiting_lists + / table_merges +
           ├─ modifier_groups + ── modifier_options +
           │       └─ menu_item_modifier_groups + ── products *
           ├─ menu_combos + ── menu_combo_items + ── products *
           ├─ menu_channel_prices + / menu_availability + ── products *
           ├─ raw_materials * ─┬─ recipe_items * ── products *
           │       │           ├─ ingredient_batches + (FIFO/FEFO, expiry)
           │       │           └─ ingredient_movements + (ledger bahan)
           │       └─ food_wastages + ── food_wastage_items +
           ├─ recipe_headers + ── recipe_versions + ── recipe_preparations +
           ├─ orders * ─┬─ order_items * ─┬─ order_item_modifiers + (snapshot)
           │            │                 └─ production_status (new/preparing/ready/served)
           │            ├─ order_status_events + / order_fulfillments +
           │            ├─ order_cancellations + / order_refunds + / order_adjustments +
           │            ├─ payments * / shifts * / deliveries * (reuse)
           │            └─ dining_table_id + table_session_id + order_channel +
           │               service_charge_amount + tip_amount (semua di orders)
           └─ inventory_locations + / stock_movements * (ledger produk, tak diubah)
```

Aturan kunci: satu meja = maks 1 sesi open; satu order = N tiket (per stasiun);
order served hanya bila semua tiket served; konsumsi resep idempotent per order;
bahan matang tidak kembali ke stok; histori harga snapshot di order_items.
