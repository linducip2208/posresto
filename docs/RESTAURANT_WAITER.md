# Restaurant Waiter — POS RESTO

Status: API + halaman operasional SIAP; aplikasi waiter PWA khusus belum
dibangun (dilanjutkan Phase 6 penuh).

## Yang sudah bisa dipakai waiter hari ini
- `/app/floor-plan` (responsif tablet): lihat status meja, buka/tutup/pindah sesi.
- `/app/reservations`: booking, duduki, waiting list panggil→duduki.
- API untuk aplikasi waiter/QR (token `auth:api`):
  `GET /resto/tables`, `POST /resto/sessions/open|close|transfer`,
  `GET /resto/menu?channel=`, `POST /orders` (`order_channel=waiter|qr`,
  `table_session_id`, modifier, item_notes),
  `GET /resto/kitchen/tickets` (pantau status saji).

## Batasan jujur
Belum ada: tampilan waiter mobile khusus (mode pelayan dengan PIN),
QR menu publik untuk tamu (browse + submit tanpa login), tracking order
tamu. Endpoint backend untuk ketiganya sudah tersedia; tinggal bangun UI.
