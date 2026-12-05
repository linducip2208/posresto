# API AUDIT — POS RESTO v2.22.0

Base `/api/v1`, auth `auth:api`, throttle 120/mnt (login 10/mnt).

## Kompatibilitas: UTUH
- Semua endpoint retail lama tidak berubah; field resto di orders/sync-batch
  100% opsional. Flutter lama tetap jalan (kontrak di docs/API.md +
  API_CONTRACT_MOBILE_PARITY.md).

## Endpoint resto (17, outlet-checked)
menu, modifiers, tables, sessions open/close/transfer, reservations,
kitchen stations/tickets/advance/recall, recipes, recipes store/items,
calculate, ingredients, batches, order-items cancel.

## Verifikasi
- 200/201 envelope `{data}` konsisten; error 403/422 berpesan jelas.
- Idempotency `client_uuid` teruji (tanpa double-charge/stok).
- Pagination: envelope `{data, meta?}` mengikuti pola existing per controller.
- Rate limit: standar; QR 30/20 mnt; PIN 30/mnt.

## Sisa
- Dokumentasi OpenAPI formal belum ada (kontrak tertulis di RESTAURANT_API.md).
- Versioning: aditif di v1; breaking change wajib v2 (belum diperlukan).
