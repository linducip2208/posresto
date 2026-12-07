# EXISTING FEATURE MATRIX — ringkas per modul (detail: FEATURE_MATRIX.md)

| Modul | Status | Bukti |
|---|---|---|
| Kasir & order resto | ✅ 100 | CheckoutService + 40+ tes resto |
| Split/merge bill, refund, retur | ✅ 100 | SplitBill/RestoSplit/suite retur |
| Jurnal + HPP + COGS | ✅ 100 | JournalTimingTest |
| Meja/sesi/reservasi/antrean/QR call | ✅ 100 | TableSession/WaiterCall/WaiterQrTest |
| KDS + printer setting | ✅ 100 | KitchenFlowTest |
| Menu/modifier/kombo/channel/availability/impor | ✅ 100 | RestoCatalog/AvailabilityCombo/MenuImportTest |
| Resep/sub-resep/FIFO/waste/costing | ✅ 100 | RecipeCosting/SubRecipe/BatchWasteTest |
| Inventori + transfer bahan/outlet | ✅ 100 | BatchWaste/ContinuousBatchTest |
| Delivery + zona + kurir | ✅ 100 | DeliveryFlow/DeliveryZoneTest |
| Keuangan, shift, deposit, tip | ✅ 100 | suite finance + WaiterPinTipTest |
| Loyalty/promo/kupon | ✅ 90+ | suite; summary di-scope outlet |
| Purchasing/supplier | ✅ 90+ | suite existing (reuse) |
| Pelanggan/portal | ✅ 90+ | suite; notes tervalidasi |
| Laporan resto + ekspor | ✅ 90+ | render + cap 93 hari (web); ekspor cap menyusul |
| Multi-outlet + isolasi | ✅ 100 | ApiOutletIsolation + RestoSplitTest |
| API v1 + webhook | ✅ 100 | parity + idempotency test |
| PWA/QR publik | ✅ 90+ | tanpa uji perangkat nyata |
| Pengaturan resto | ✅ 100 | RestoSettingsTest |

Gagal/rusak: tidak ada. Dihapus: Filament (disengaja, v2.13.0).
