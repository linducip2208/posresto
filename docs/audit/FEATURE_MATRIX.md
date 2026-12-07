# FEATURE MATRIX — POS RESTO v2.24.0

Legenda: A lengkap terverifikasi · B butuh peningkatan · C parsial ·
D hilang · E rusak · F duplikat/obsolete · G risiko keamanan · H risiko kinerja.
Skor 0–10 + bukti (file/tes).

## Kasir & Order (9)
- Checkout channel resto + modifier + SC/tip + snapshot — A (CheckoutService, RestaurantPagesTest, RestoSplitTest)
- Idempotency client_uuid + sync-batch — A (RestaurantApiTest)
- Split bill warisan resto + SC pro-rata — A (RestoSplitTest)
- Batal item + kembalikan stok — A (CancelItemTest)
- Batal order → tiket KDS cancel — A (RestoSplitTest)
- Edit qty item pending — A (ContinuousBatchTest; web + API, tiket KDS sinkron)
- Reprint receipt — A (pos-receipt, existing)

## Meja (9)
- Area/meja/sesi/transfer/merge/close — A (TableSessionTest, lock+retry)
- Reservasi + deposit catat + guard overbooking — A/B (deposit lunas via kasir; tercatat)
- Waiting list + seat — A (RestaurantPagesTest)
- QR call waiter + minta bill + anti-spam — A (WaiterCallTest)
- Denah drag-and-drop — A (ContinuousBatchTest; editor + simpan massal)
- Reservasi ke sesi meja otomatis (ConnectionTest; tolak bila meja dipakai)
- Kombo memakai resep komponen (ConnectionTest)

## KDS (9)
- Routing multi-stasiun + parsial + recall + delayed — A (KitchenFlowTest)
- Cancel-otomatis saat order batal — A (RestoSplitTest)
- KOT print fisik — D (boundary `kitchen_printer_settings` siap; butuh printer)

## Menu (8)
- Modifier/kombo/channel/availability/sold-out CRUD — A (RestoCatalogTest, AvailabilityComboTest)
- Enforcement saat checkout — A (AvailabilityComboTest)
- Impor massal menu (CSV + template + baris gagal tercatat) — A (MenuImportTest)

## Resep (9)
- Header/versi/bahan/approve/costing — A (RecipeCostingTest, RestoCatalogTest)
- Sub-resep + ledakan konsumsi — A (SubRecipeTest)
- Batch FIFO/FEFO + waste — A (BatchWasteTest)

## Inventori/Purchasing (8)
- Ledger ganda + opname + transfer (produk) — A (suite existing)
- Batch/expiry bahan — A (BatchWasteTest)
- Transfer bahan antar outlet — A (ContinuousBatchTest; kode unik per outlet)

## Delivery (8)
- Ongkir flat + kurir + status + fulfillment — A (DeliveryFlowTest)
- Zona tarif + provider eksternal — D (sengaja; adapter bila kredensial ada)

## Keuangan/Laporan (8)
- Jurnal + SC/tip/refund + tips distribusi — A
- Laporan resto (channel/jam/menu/pelayan/dapur/turnover/food cost) — A (BatchWasteTest render)
- P&L konsolidasi — C (laporan finance existing parsial)

## QR (8)
- Menu + modifier + order + call + bill — A (WaiterQrTest, WaiterCallTest)
- Tracking real-time — B (polling status dapur + bayar di halaman sukses QR; tanpa websocket)

## Keamanan (9)
- Outlet isolation web+API — A (ApiOutletIsolation, RestoSplitTest lintas-outlet)
- PIN waiter + throttle — A (WaiterPinTipTest)
- CSRF/XSS/mass-assignment — A (tidak ada temuan baru)

## Kinerja (8)
- Cap 93 hari, paginasi, lock — A. Uji beban — D (butuh staging).

## Komersial (7)
- Lisensi v3 + PWA + docs — A. QA browser + perangkat — D (butuh fisik).
