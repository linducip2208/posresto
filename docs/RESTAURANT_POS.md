# Restaurant POS — POS RESTO

Kasir cepat untuk resto (web `/pos` existing + `/app/pos*`).

## Alur resto di POS
- Pilih channel: walk_in/dine_in/takeaway/pickup/delivery/qr/counter/waiter/online.
- Bila dine_in: pilih sesi meja open (validasi server: sesi open + outlet sama).
- Item: catatan per item (`item_notes`), modifier tervalidasi
  (grup wajib, maks pilih, outlet sama, harga dari server).
- Harga: harga channel khusus otomatis bila ada (`menu_channel_prices`).
- Total = (subtotal − diskon) + pajak + service charge; tip tercatat terpisah.
- Setiap checkout: snapshot harga/nama/pajak/diskon per item,
  audit `order_status_events`, tiket KDS per stasiun, konsumsi resep
  (bila completed, idempotent).
- Idempotency: `client_uuid` (tunggal + sync-batch) mencegah order ganda
  saat retry/offline; stok tidak terpotong dua kali (teruji).

## Yang dipakai ulang
Promo/voucher, pajak, deposit, cicilan, gift card, serial, shift/drawer,
jurnal, WhatsApp/email notifikasi, struk.
