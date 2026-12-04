# Restaurant Kitchen — POS RESTO

## Layar
`/app/kitchen-display` — filter stasiun + status, refresh otomatis 60 detik,
badge TERLAMBAT (SLA via `KitchenService::flagDelayed($outletId, 15)` —
disarankan dipanggil dari scheduler tiap 5 menit).

## Aturan (teruji di KitchenFlowTest)
- Satu order → satu tiket per stasiun pemakai (`menu_item_stations`);
  item tanpa stasiun → stasiun default outlet.
- Flow: new → accepted → preparing → ready → served; batal kapan saja
  sebelum served; recall served → preparing.
- Item parsial: `completed_quantity` + status per item
  (`POST /app/resto/kitchen-items/{id}`).
- Status tiket INDEPENDEN dari status bayar; order dianggap tersaji penuh
  hanya bila SEMUA tiket served (cek manual via daftar tiket per order).
- Stasiun terisolasi per outlet; user-stasiun (`kitchen_station_users`)
  siap dipakai untuk filter "tiket saya" tahap berikut.

## API
`GET /resto/kitchen/stations`, `GET /resto/kitchen/tickets`,
`POST .../advance`, `POST .../recall` (outlet-checked).
