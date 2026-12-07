# BUG TRACKER — Finalisasi 2026-12-06 (semua CLOSED kecuali noted)

| ID | Temuan | Tingkat | Perbaikan | Tes | Status |
|---|---|---|---|---|---|
| B-01 | Jurnal HPP=0 (posting sebelum item ada) | P0 | Posting dipindah pasca-item (checkout/split/hook updated) | JournalTimingTest | CLOSED |
| B-02 | Jurnal gagal ditelan (return null) | P0 | Imbalance → LogicException; DB error → throw; null hanya akun hilang | JournalTimingTest | CLOSED |
| B-03 | reverseOrderCancel tanpa transaksi | P0 | DB::transaction + lock + idempotency + notif after-commit | suite cancel | CLOSED |
| B-04 | Stok bisa negatif (race check-then-decrement) | P0 | decrement bersyarat atomik + tanpa scope ambient | CheckoutServiceTest | CLOSED |
| B-05 | Voucher over-redeem paralel | P0 | lockForUpdate saat resolve | suite | CLOSED |
| B-06 | OrderCreated mutasi instance (relasi basi) | P0 | clone + fresh di hook/cancel | RecipeCostingTest | CLOSED (temuan sesi lalu) |
| B-07 | URL fetch QR relatif (405/404) | Kritikal UI | URL absolut via url() | WaiterQrTest, WaiterCallTest | CLOSED |
| B-08 | callAction tabrakan base Controller | Kritikal | rename updateCall | WaiterCallTest | CLOSED |
| B-09 | Model tanpa import (WaiterCall) | Kritikal | tambah use | WaiterCallTest | CLOSED |
| B-10 | down() drop table_sessions sebelum FK orders dilepas | P0 DB | reorder down() | migrate:fresh suite | CLOSED |
| B-11 | unique code bahan global (blokir transfer) | P0 DB | unique(outlet_id, code) + cek duplikat | ContinuousBatchTest | CLOSED |
| B-12 | down() code-unik rapuh | P1 DB | guard + pengecekan duplikat | migrate | CLOSED |
| B-13 | order_id=0 di fulfillment pickup QR tanpa meja | P1 | nullable + aman | WaiterQrTest | CLOSED (by design: paksa pilih) |
| B-14 | Refund API selalu 403 (policy slug salah) | P1 | OrderPolicy → delete-transaksi | RefundPolicyTest | CLOSED |
| B-15 | Retur pakai unit_price client | P1 | harga selalu dari OrderItem; lock + assert dalam txn | suite retur | CLOSED |
| B-16 | Retur web tanpa cek outlet + tanpa lock | P1 | authorizeOutlet + lock + approve transaksional | suite | CLOSED |
| B-17 | Webhook tanpa transaksi/lock | P1 | txn + lock + idempotent replay | PaymentSecurityTest | CLOSED |
| B-18 | Shift open/close + deposit race | P1 | txn + lock | suite shift | CLOSED |
| B-19 | Transfer/close sesi TOCTOU | P1 | cek dalam txn + lock | TableSessionTest | CLOSED |
| B-20 | KDS boleh lompat/mundur status | P2 | matriks transisi + lock | KitchenFlowTest | CLOSED |
| B-21 | N+1 modifier/channel di checkout | P2 | preload map sekali jalan | suite checkout | CLOSED |
| B-22 | QR buang item invalid diam-diam | P2 | 422 + rincian per baris | WaiterQrTest | CLOSED |
| B-23 | Marketplace webhook duplikat | P2 | unique(platform, order_id) + firstOrCreate | MarketplaceWebhookTest | CLOSED |
| B-24 | Scheduler tanpa overlap guard | P2 | withoutOverlapping (+onOneServer harian) | route:list | CLOSED |
| B-25 | Produk API tanpa scope + cost_price terekspos | P1/SEC | scope outlet + hide cost_price | MobileParityApiTest | CLOSED |
| B-26 | Loyalty summary tanpa authz | P1/SEC | scoping pola CustomerController | MobileParityApiTest | CLOSED (catatan pelanggan baru) |
| B-27 | Portal notes tanpa validasi | Rendah | max:1000 | suite portal | CLOSED |
| B-28 | Sync-batch/split tanpa throttle khusus | P3 | throttle:30,1 | route:list | CLOSED |
| B-29 | Permission query berulang | P3 | memo per-instance + cache outlet 60 dtk | suite | CLOSED |
| B-30 | Mobile nav resto tak lengkap; halaman tanpa flash; tanpa empty-state/konfirmasi | UI | dilengkapi + konfirmasi destruktif | TilloraPageAuditTest | CLOSED |

OPEN (butuh eksternal, bukan bug kode): QA browser, KDS 2 perangkat + printer
fisik, gateway sandbox, PWA di HP, resep chef, uji beban, P&L konsolidasi,
impor massal non-menu, drag-and-drop (sudah), geofence zona.

## Sesi audit independen 2026-12-06 (semua CLOSED + teruji)
B-31 Jurnal HPP=0 → posting pasca-item (JournalTimingTest).
B-32 Jurnal gagal ditelan → LogicException/throw; null hanya akun hilang.
B-33 Cancel tanpa transaksi → wrap + lock + idempoten + notif after-commit.
B-34 Stok race → decrement bersyarat atomik + scope konsisten.
B-35 Voucher race → lockForUpdate.
B-36 Refund API 403 abadi → OrderPolicy pakai slug benar (RefundPolicyTest).
B-37 Retur harga client → harga server; assert+lock dalam txn (web+API).
B-38 IDOR retur web → authorizeOutlet; approve web terkunci.
B-39 Webhook tanpa txn → txn + lock + idempoten replay.
B-40 Shift/deposit race → txn + lock.
B-41 Transfer/close/merge sesi TOCTOU → cek dalam txn + lock.
B-42 KDS tanpa matriks → TRANSITIONS/ITEM_TRANSITIONS + lock.
B-43 N+1 checkout/QR → preload map.
B-44 QR buang item diam-diam → 422 + alasan.
B-45 Marketplace duplikat → unique + firstOrCreate (MarketplaceWebhookTest).
B-46 Scheduler overlap → withoutOverlapping(+onOneServer).
B-47 Sync/split/refund tanpa throttle khusus → 30/mnt.
B-48 Permission N+1 → memo + cache 60 dtk.
B-49 Ekspor tanpa cap → validateRange 93 hari.
B-50 Produk API tanpa scope/cost terekspos → scope + hide.
B-51 Loyalty summary tanpa authz → scoping outlet.
B-52 Portal notes tanpa validasi → max:1000.
B-53 URL QR relatif rusak → absolut.
B-54 callAction tabrakan base Controller → rename updateCall.
B-55 Import hilang + down() FK + unique global + FK tip → diperbaiki+migrasi.
B-56 Auto-refresh KDS makan ketikan → interval cek fokus.
B-57 Total QR abaikan modifier → ikutkan delta.
B-58 Index laporan komposit (orders, kitchen_tickets).

## Sesi audit independen tambahan (2026-12-06 lanjutan, semua CLOSED + teruji)
B-59 Jurnal HPP=0 → posting pasca-item + fresh (JournalTimingTest).
B-60 Jurnal gagal ditelan → LogicException/throw; null hanya akun hilang.
B-61 Cancel tanpa transaksi → wrap + lock + idempoten + notif after-commit.
B-62 Stok race → decrement bersyarat atomik + scope konsisten.
B-63 Voucher race → lockForUpdate saat resolve.
B-64 Refund API 403 abadi → OrderPolicy pakai slug benar (RefundPolicyTest).
B-65 Retur harga client → harga server; assert+lock dalam txn (web+API).
B-66 IDOR retur web → authorizeOutlet; approve web terkunci.
B-67 Webhook tanpa txn → txn + lock + idempoten replay.
B-68 Shift/deposit race → txn + lock.
B-69 Transfer/close/merge sesi TOCTOU → cek dalam txn + lock.
B-70 KDS tanpa matriks → TRANSITIONS/ITEM_TRANSITIONS + lock.
B-71 N+1 checkout/QR → preload map.
B-72 QR buang item diam-diam → 422 + alasan per baris.
B-73 Marketplace duplikat → unique + firstOrCreate (MarketplaceWebhookTest).
B-74 Scheduler overlap → withoutOverlapping(+onOneServer).
B-75 Sync/split/refund tanpa throttle khusus → 30/mnt.
B-76 Permission N+1 → memo + cache 60 dtk.
B-77 Ekspor tanpa cap → validateRange 93 hari.
B-78 Produk API tanpa scope/cost terekspos → scope + hide.
B-79 Loyalty summary tanpa authz → scoping outlet.
B-80 Portal notes tanpa validasi → max:1000.
B-81 URL QR relatif rusak → absolut.
B-82 callAction tabrakan base Controller → rename updateCall.
B-83 Import model hilang → dibuat (Import/FailedImportRow).
B-84 KDS auto-refresh makan ketikan → interval cek fokus.
B-85 QR total abaikan modifier → ikutkan delta.
B-86 Mobile nav: link mati + seksi hilang → selaras desktop + Kelola toko.
B-87 Merge form saat 1 sesi → disembunyikan.
B-88 Konfirmasi hapus/batal (recall, reservasi, waste, hapus item) → ditambah.
B-89 Empty state area + modifier + floor editor → ditambah.
B-90 Flash resto-reports hilang → ditambah.
B-91 down() code-unik tanpa guard → try/catch.
B-92 Reservasi "duduki" tak buka sesi (meja tetap available) → auto-open sesi + tolak bila meja dipakai (ConnectionTest).
B-93 Kombo tak konsumsi bahan → ledakan ke resep komponen (ConnectionTest).
