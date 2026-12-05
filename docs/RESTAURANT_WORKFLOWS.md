# Restaurant Workflows — POS RESTO

## Dine-in (waiter)
1. Floor plan → Buka sesi (tamu, jumlah) → status meja occupied.
2. POS/API order `order_channel=dine_in` + `table_session_id` (+ modifier,
   catatan item) → bayar penuh/sebagian (pending bila QR).
3. Checkout otomatis: snapshot harga, tiket KDS per stasiun, konsumsi resep
   (bila completed), audit status.
4. KDS: accept → preparing → ready → served (parsial per item didukung).
5. Tutup sesi (ditolak bila masih ada order aktif) → meja available.

## Takeaway / Delivery / QR
- Channel `takeaway/pickup/delivery/qr/online`; harga channel khusus
  (`menu_channel_prices`) dipakai otomatis bila ada.
- Delivery: `order_fulfillments` + modul `deliveries` existing (driver, status).
- QR: order `pending` tanpa bayar, bayar belakangan (idempotent via client_uuid).

## Kasir
- Service charge % (setting `service_charge_percent`, override per order),
  tip tercatat terpisah, pajak existing, voucher/promo existing tetap jalan.
- Split bill existing (`parent_order_id`) + warisan channel/meja/sesi +
  service charge pro-rata dua sisi + merge/transfer meja tercatat.
- Checkout menolak menu habis & jadwal blokir. Kombo terjual sebagai produk.
- Refund butuh permission + tercatat `order_refunds` + audit; stok bahan
  matang TIDAK dikembalikan otomatis. Tip bisa dibagikan per pelayan.

## Dapur
- Satu order → N tiket (satu per stasiun; item tanpa stasiun → stasiun default).
- Status tiket independen dari status bayar. Recall bila komplain.
- SLA: `KitchenService::flagDelayed($outletId, 15)` menandai tiket terlambat.

## Resep & stok
- Resep: header → versi → item + persiapan; costing = Σ(qty×(1+waste)×cost)
  ×(1+susut) / yield. Tombol "Hitung ulang" di /app/recipes + API.
- Konsumsi: FIFO/FEFO batch (kedaluwarsa dilewati), guard stok minus
  kecuali `allow_negative`; ledger `ingredient_movements` + audit.
- Waste: alasan + pencatat wajib; mengurangi stok, tercatat biaya.
