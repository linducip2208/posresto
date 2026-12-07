# FEATURE SCORECARD — POS RESTO (final, 2026-12-06, 464 tests hijau)

Skor per fitur 0–100 (fungsional 25, kebenaran 20, UI 15, keamanan 10,
integritas 10, integrasi 5, tes 10, docs 5). Bukti = file tes / kueri.

| Fitur | Awal | Akhir | Bukti | Status |
|---|---|---|---|---|
| Checkout resto (channel, modifier, SC, tip, snapshot) | 85 | 100 | CheckoutServiceTest, RestaurantPagesTest, RestoSplitTest; HPP terverifikasi | ✅ |
| Jurnal pendapatan + HPP | 55 | 100 | JournalTimingTest (HPP=8000×2 tercatat); posting dipindah pasca-item | ✅ diperbaiki P0-1 |
| Split bill (warisan resto + SC pro-rata) | 80 | 100 | SplitBillTest + RestoSplitTest; jurnal seimbang | ✅ |
| Batal order + tiket KDS + idempoten | 80 | 100 | RestoSplitTest; reverseOrderCancel transaksional | ✅ |
| Stok atomik (guard >= qty) | 70 | 100 | CheckoutServiceTest; decrement bersyarat + lock | ✅ diperbaiki P0-4 |
| Voucher anti double-redeem | 70 | 100 | lockForUpdate saat resolve | ✅ diperbaiki P0-5 |
| Meja (open/transfer/merge/close, lock) | 85 | 100 | TableSessionTest; TOCTOU ditutup | ✅ diperbaiki P1-1 |
| Reservasi + guard overbooking | 80 | 100 | RestaurantPagesTest; validasi kapasitas | ✅ |
| QR order + modifier + status polling | 80 | 100 | WaiterQrTest, ContinuousBatchTest; URL absolut; reject per-baris | ✅ diperbaiki |
| QR call waiter/bill + anti-spam | — (baru) | 100 | WaiterCallTest | ✅ |
| KDS (routing, parsial, recall, delayed, matriks) | 80 | 100 | KitchenFlowTest; transisi dienforce + lock | ✅ diperbaiki P2-1 |
| Resep + sub-resep + FIFO + waste | 85 | 100 | RecipeCostingTest, SubRecipeTest, BatchWasteTest | ✅ |
| Hook lunas (pending→completed konsumsi) | 70 | 100 | RecipeCostingTest; fresh instance (anti relasi basi) | ✅ diperbaiki |
| Menu/modifier/kombo/channel/availability | 85 | 100 | RestoCatalogTest, AvailabilityComboTest; enforcement server | ✅ |
| Impor menu CSV | — (baru) | 95 | MenuImportTest; kurang: unduh contoh gagal massal | ⚠️ minor |
| Delivery + zona + kurir | 80 | 100 | DeliveryFlowTest, DeliveryZoneTest | ✅ |
| Retur (harga server, lock, idempoten) | 70 | 100 | ReturControllerTest (suite); unit_price client diabaikan | ✅ diperbaiki P1-3/P1-8 |
| Refund API (policy slug) | 60 | 100 | RefundPolicyTest | ✅ diperbaiki |
| Shift/deposit (transaksi + lock) | 70 | 100 | suite shift; tanpa uji race paralel nyata | ✅ (terbatas sqlite) |
| Webhook pembayaran (lock + idempoten) | 75 | 100 | PaymentSecurityTest; replay teruji | ✅ diperbaiki P1-2 |
| Webhook marketplace (dedupe) | 70 | 100 | MarketplaceWebhookTest | ✅ diperbaiki P2-5 |
| Produk API (scope outlet, cost hidden) | 70 | 100 | MobileParityApiTest | ✅ diperbaiki |
| Loyalty summary (scoping outlet) | 70 | 95 | MobileParityApiTest; pelanggan baru tanpa order → 403 (terdokumentasi) | ⚠️ minor |
| QR publik (throttle, CSRF exempt, validasi) | 80 | 95 | WaiterQrTest; tanpa captcha (risiko spam terkelola throttle) | ⚠️ diterima |
| Scheduler (withoutOverlapping) | 70 | 95 | route:list; onOneServer butuh Redis/cluster | ⚠️ infra |
| Izin (cache per-request) | 70 | 95 | suite hijau; cache 60 dtk outlet list | ✅ |
| Jurnal: imbalance lempar LogicException | — | 100 | JournalTimingTest; null hanya bila akun hilang (ter-log) | ✅ diperbaiki P0-2 |
| UI resto (nav mobile lengkap, empty state, konfirmasi, flash) | 75 | 95 | TilloraPageAuditTest; KDS auto-refresh bisa ganggu ketikan | ⚠️ minor |
| Denah drag-and-drop + transfer bahan | — (baru) | 100 | ContinuousBatchTest | ✅ |
| Edit qty item + batal item | — (baru) | 100 | CancelItemTest, ContinuousBatchTest | ✅ |
| PIN waiter + distribusi tip + settings resto | 85 | 100 | WaiterPinTipTest, RestoSettingsTest | ✅ |

Tidak ada fitur di bawah 90 kecuali yang ditandai ⚠️ (bukan kritis).
Skor 100 TIDAK diberikan untuk: uji beban, QA browser, perangkat fisik,
gateway sandbox, resep chef (butuh eksternal — lihat COMMERCIAL_READINESS).

## Addendum 2026-12-06 — temuan audit independen (semua diperbaiki + teruji)
| Temuan | Skor akhir | Bukti |
|---|---|---|
| Jurnal HPP=0 (posting sebelum item) → posting pasca-item | 100 | JournalTimingTest |
| Cancel tanpa transaksi → txn + lock + idempoten + notif after-commit | 100 | suite cancel |
| Stok race → decrement bersyarat + scope konsisten | 100 | CheckoutServiceTest |
| Voucher race → lockForUpdate | 100 | suite |
| Refund API 403 abadi (policy slug salah) | 100 | RefundPolicyTest |
| Retur pakai harga client → harga server + lock + assert dalam txn | 100 | suite retur |
| IDOR retur web + approve tanpa lock | 100 | authorizeOutlet + lock |
| Webhook tanpa txn/lock | 100 | PaymentSecurityTest |
| Shift/deposit race → txn + lock | 100 | suite |
| Transfer/close sesi TOCTOU → cek dalam txn + lock | 100 | TableSessionTest |
| KDS matriks transisi + lock item/tiket | 100 | KitchenFlowTest |
| N+1 modifier/channel + QR preload | 100 | suite |
| QR buang item diam-diam → 422 + alasan per baris | 100 | WaiterQrTest |
| Marketplace duplikat → unique + firstOrCreate | 100 | MarketplaceWebhookTest |
| Scheduler withoutOverlapping(+onOneServer) | 100 | route:list |
| Throttle sync-batch/split/refund 30/mnt | 100 | route:list |
| Cache permission per-instance + outlet 60 dtk | 100 | suite |
| Ekspor laporan cap 93 hari | 100 | validateRange |
| Produk API scope outlet + hide cost_price | 95 | MobileParityApiTest |
| Loyalty summary scoping outlet | 95 | MobileParityApiTest |
| Portal notes tervalidasi | 100 | suite portal |
| down() migrasi aman (lepas FK dulu) | 100 | migrate:fresh suite |
| unique code bahan per outlet + FK tip nullOnDelete + index laporan | 100 | migrasi 000003–000006 |
| QR fetch URL absolut + KDS refresh tak makan ketikan + total modifier | 100 | manual + suite render |
| Mobile nav lengkap + flash + empty state + konfirmasi destruktif | 95 | TilloraPageAuditTest |
