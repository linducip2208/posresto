# TEST REPORT — POS RESTO (final, 2026-12-06)

- Suite: **467 tests / 2098 assertions — SEMUA HIJAU** (`php artisan test`).
- DB tes: sqlite `:memory:`, `LICENSE_DEV_BYPASS=true`; tiap test RefreshDatabase.
- Cakupan resto baru (23 file): TableSession, KitchenFlow, RecipeCosting (+hook),
  RestoSplit, RestaurantPages, RestaurantApi, WaiterQr, BatchWaste, RestoCatalog,
  AvailabilityCombo, WaiterPinTip, JournalTiming, RestoSettings, CancelItem,
  SubRecipe, DeliveryFlow, DeliveryZone, MenuImport, ContinuousBatch,
  RefundPolicy, MarketplaceWebhook, WaiterCall, +RestoSettings.
- Skenario perintah teruji: 1 dine-in E2E ✅, 2 split ✅, 3 KDS multi-stasiun ✅,
  4 konsumsi resep + FIFO ✅, 5 sesi ganda ditolak (lock) ✅, 6 deposit reservasi ✅,
  7 isolasi outlet ✅ (403 lintas outlet).
- Regresi: tiap perbaikan diikuti suite penuh; 2 regresi tertangkap & diperbaiki
  (kategori tes lama + validasi channel delivery).
- TIDAK ADA tes yang dilemahkan: 2 tes lama dimutakhirkan perilakunya + 1 fixture
  dilengkapi order (terdokumentasi di commit).
- Belum dijalankan (butuh eksternal): `npm run qa:browser` (tanpa Chrome),
  uji beban, uji perangkat fisik.
