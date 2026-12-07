# ARCHITECTURE AUDIT — Backend Laravel POS Resto

Tanggal: 2026-12-06 · Scope: `app/Http/Controllers` (+ `Api/V1`), `app/Models`, `app/Services` (Checkout/Kitchen/Table/Recipe), middleware/auth, validasi, events/listeners, jobs/schedule, error handling, konsistensi transaksi (`DB::transaction` + `lockForUpdate`).
Metode: baca statis kode. Tidak ada perubahan kode. Satu-satunya file yang ditulis adalah laporan ini.

## Ringkasan eksekutif

Arsitektur umum sudah benar: **validasi harga di server** (client `unit_price` diabaikan), **idempotency `client_uuid`**, **throttle per rute**, **lisensi ganda web+api**, dan **pola transaksi + `lockForUpdate`** di jalur kritis (checkout, split, refund, jurnal). Namun ada cacat struktural yang nyata:

1. **Jurnal diposting terlalu dini via model event** — `Order::created` memanggil `JournalService::postOrderRevenue` saat `orderItems` belum ada, sehingga HPP = 0 dan idempotency mengunci jurnal yang salah selamanya (P0).
2. **Kegagalan jurnal ditelan** (`return null`) — penjualan tetap sukses tanpa jejak ledger (P0).
3. **Nomor dokumen & cek stok tidak atomik** — `count()`/`exists()`-lalu-`create` di banyak tempat; `decrement()` tanpa guard `>= qty` memungkinkan stok negatif dan voucher over-redeem (P0).
4. **Batal order (`reverseOrderCancel`) berjalan tanpa transaksi** — belasan efek samping bisa parsial (P0).
5. **Otorisasi tidak konsisten** — `OrderController` tidak memakai grup permission `transaksi`, `PosExtraController::refund` memakai `$user->can('delete', $order)` tanpa Policy yang ditemukan (P1).
6. **`ReturController::store` menerima `unit_price` dari client** untuk menghitung `total_amount` refund (P1, price-tampering refund).
7. **Webhook pembayaran tanpa transaksi/lock** + replay-guard parsial (P1).
8. **Tidak ada Listener/Queue khusus domain** — semua efek samping di model events (sinkron, di dalam transaksi) (P1).
9. Selebihnya P2/P3: state-machine dapur/meja longgar, schedule tanpa `withoutOverlapping`, `OutletScope` mati saat tanpa auth (job/queue).

---

## P0 — Kritis (data/money integrity)

### P0-1. Jurnal pendapatan diposting saat `orderItems` belum ada → HPP selalu 0 di jalur checkout
- `app/Models/Order.php:38-45` — `static::created` memanggil `JournalService::postOrderRevenue($order)` + `ReferralService::awardIfEligible($order)` segera setelah `Order::create`.
- `app/Services/CheckoutService.php:333-361` (`Order::create`) lalu `369-398` (baru `OrderItem::create` per baris). Saat event `created` menyala, `orderItems` kosong.
- `app/Services/JournalService.php:53-56` menghitung `$totalCOGS` dari `$order->orderItems`; kosong → 0. Jurnal HPP tidak pernah ditulis untuk order ini.
- `app/Services/JournalService.php:351-356` idempotency `where(reference_type='order', reference_id)` mengembalikan jurnal yang sama — koreksi kemudian tidak pernah dibuat.
- Bukti penguat komentar kode sendiri mengakui masalah timing relasi: `app/Events/OrderCreated.php:20-22` ("orderItems saat dispatch masih kosong").
- Rekomendasi: **jangan posting jurnal dari model event**. Pindahkan ke service eksplisit di akhir `CheckoutService::checkout` setelah semua item+payment ditulis (sudah ada titiknya di `CheckoutService.php:498-502`), atau dispatch job `PostOrderJournal` after-commit dengan `order->fresh('orderItems.product')`. Tambahkan test: buat order completed via checkout → assert jurnal punya 5 baris termasuk HPP.

### P0-2. Kegagalan jurnal disembunyikan — penjualan sukses tanpa ledger
- `app/Services/JournalService.php:388-403` — `catch (QueryException)` dan `catch (Throwable)` hanya `Log::error` lalu `return null`. Pemanggil (`Order.php:42,49`, `Payment.php:19`, `Expense.php:18`, `PurchaseOrder.php:19`, `Retur.php:185`) tidak memeriksa `null`.
- Dampak: ketidakseimbangan debit/kredit (`340-344` return null) atau duplikat nomor jurnal juga hilang diam-diam.
- Rekomendasi: kembalikan `throw` atau minimal beri penanda `journal_posted=false` di order + job retry. Untuk ketidakseimbangan, lempar `LogicException` (bug), bukan null. Tambahkan monitor: query `orders completed` tanpa `journal_entries where reference_type='order'`.

### P0-3. Pembatalan order bukan transaksi — bisa pulihkan stok tapi gagal jurnal (atau sebaliknya)
- `app/Models/Order.php:65-68` (`updated` → `reverseOrderCancel`) dan `71-211` (`reverseOrderCancel`): ~10 efek (kitchen cancel, `increment current_stock`, `StockMovement::create`, loyalty, `reversePaymentReceived` + `CashDrawerTransaction`, installment, tax void, payment proof, delivery, marketplace, gift card, deposit, `reverseOrderRevenue`, `updateQuietly`, WA + email) — **tanpa satu pun `DB::transaction`**.
- Diperparah: dipicu dari model event `updated`, sehingga bisa jalan di luar transaksi pemanggil manapun.
- Rekomendasi: bungkus seluruh `reverseOrderCancel` dalam `DB::transaction`, keluarkan notifikasi (WA/email) ke `afterCommit`/queue. Tambahkan idempotency (cek `payment_status==='refunded'` di awal, return dini).

### P0-4. Stok bisa negatif — cek-lalu-`decrement` tanpa guard atomik
- `app/Services/CheckoutService.php:180-189`: cek `current_stock < qty` setelah `lockForUpdate` + `refresh()` (refresh justru query ulang **tanpa lock**), lalu `417-420` `$variant->decrement(...)` / `$product->decrement(...)` tanpa syarat. Dua checkout paralel yang sama-sama lolos cek akan men-defisitkan stok.
- Pola sama di `cancelOrderItem`/`updateOrderItemQty` (`536-538`, `601-604` increment — aman arahnya) dan `Order.php:94-96`, `Retur.php:153`.
- Rekomendasi: gunakan update bersyarat atomik, mis. `Product::whereKey($id)->where('current_stock','>=',$qty)->decrement(...)` dan abort bila `affected===0`; atau pertahankan `lockForUpdate` **tanpa `refresh()` tanpa-lock** dan lakukan cek+decrement pada instance yang sama di dalam transaksi.

### P0-5. Voucher/gift-card bisa over-redeem paralel
- `app/Services/CheckoutService.php:297-299` `resolveVoucher` → `GiftCard::where('code',...)->first()` **tanpa lock**; pemakaian `441-447` (`decrement remaining_balance`, `increment used_count`, cek `used_count >= max_usage → used`) non-atomik. Dua request bersamaan lolos `isValid()` lalu dua-duanya decrement.
- Rekomendasi: `lockForUpdate()` gift card di dalam transaksi checkout sebelum validasi + update bersyarat (`where remaining_balance >= discount`).

### P0-6. Nomor antrean duplikat — `count()` bukan pengunci
- `app/Services/CheckoutService.php:323-328`: `->lockForUpdate()->count()` — `COUNT` tidak mengunci gap; dua transaksi bersamaan dapat `todayCount` sama → `queueNumber` sama.
- Rekomendasi: tabel counter harian (`outlet_daily_counters` dengan `lockForUpdate` + increment) atau kolom unique `(outlet_id, date, queue_number)` + retry.

### P0-7. Generator nomor dokumen lain juga balap
- `app/Services/CheckoutService.php:821-828` (`uniqueOrderNumber` do-while `exists`), `app/Services/KitchenService.php:207-220` (`nextTicketNumber` count+exists), `app/Services/TableService.php:144-159` (`nextSessionNumber`), `app/Models/Retur.php:40-49` (`generateNumber` max+1). Hanya jurnal yang punya retry (`JournalService.php:358-404`).
- Rekomendasi: kolom UNIQUE di DB + retry (contoh pola jurnal), atau counter atomik. Minimal tambahkan unique index `order_number`, `ticket_number`, `session_number`, `return_number` bila belum ada, dan uji paralel.

## P1 — Tinggi (race, auth, validasi uang)

### P1-1. `TableService::transferSession` / `closeSession` cek-di-luar-transaksi (TOCTOU)
- `app/Services/TableService.php:55-60`: cek konflik meja tujuan **sebelum** `DB::transaction`. Dua transfer ke meja sama bersamaan lolos cek lalu dua-duanya pindah.
- `app/Services/TableService.php:111-120`: hitung `openOrders` di luar transaksi; order baru bisa masuk setelah cek, sesi ditutup dengan order aktif.
- `openSession` sudah benar (cek di dalam transaksi + lock, `25-30`) — jadikan pola untuk semua.
- Rekomendasi: pindahkan cek ke dalam transaksi dengan `lockForUpdate()` pada kedua sesi/meja.

### P1-2. Webhook pembayaran tanpa transaksi/lock
- `app/Services/PaymentGatewayService.php:179-239` (`processWebhook`): `Payment::whereHas(...)->latest()->first()` tanpa lock, `update status` + `order->update(payment_status)` tanpa transaksi. Replay-guard terminal (`213-223`) bagus tapi tidak atomik — dua webhook bersamaan bisa dua-duanya lolos.
- Rekomendasi: `DB::transaction` + `lockForUpdate()` pada payment (dan order), idempotency key dari provider (`transaction_id`), simpan event webhook mentah.

### P1-3. Refund menerima `unit_price` dari client
- `app/Http/Controllers/Api\V1/ReturController.php:57-65` validasi `items.*.unit_price nullable|numeric`, dipakai di `81-87` dan `99-100` untuk menghitung `total_amount` refund. Berbeda dengan order yang tegas anti price-tampering (`OrderController.php:45-47`, `CheckoutService.php:191-195`).
- Rekomendasi: hapus `unit_price` dari request; selalu ambil dari `OrderItem` server. Tambahkan test tampering refund.

### P1-4. Otorisasi API tidak satu pola; refund pakai Policy yang tidak ada
- `OrderController.php:20-32` (`ensurePosAbility`) + cek outlet manual `81-84` — **tanpa** `denyGroup($request,'transaksi',...)` yang dipakai controller lain (`ReturController.php:18,54`, `ShopApi.php:15-22`). Artinya izin modul transaksi tidak berlaku untuk buat order.
- `PosExtraController.php:38` `$user->can('delete', $order)` — tidak ditemukan `OrderPolicy` di `app/` (hanya `HasRoles::canAccess(group,action)`). Tanpa policy, `can` default false → refund selalu 403, atau bila ada Gate global, tak terdokumentasi.
- Rekomendasi: definisikan `OrderPolicy` / `ReturPolicy` eksplisit, daftarkan di provider, dan samakan semua controller API ke helper `denyGroup` + cek outlet. Audit `grep -rn "->can(" app` untuk menemukan pemakaian yatim lain.

### P1-5. Tidak ada Listener/Job domain — semua di model event sinkron
- Satu-satunya event adalah `app/Events/OrderCreated.php:13` (`ShouldBroadcast`, bukan queued listener). Seluruh efek (jurnal, referral, konsumsi resep, WA/email) dipanggil langsung dari `booted` (`Order.php:38-68`, `Payment.php:17-21`, `Expense.php:17-18`, `PurchaseOrder.php:17-19`, `Retur.php:33-37`).
- Akibat: (a) efek jalan **di dalam** transaksi checkout (broadcast + query jurnal memperlama lock), (b) `consumeForOrder` di `Order.php:55-62` di-`catch` lalu warning — stok bahan kurang **tidak menggagalkan pembayaran**, (c) `Payment::created → postPaymentReceived` di dalam transaksi checkout yang sama (double tulis jurnal dalam satu transaksi besar).
- Rekomendasi: pindahkan ke Listener queued + `ShouldDispatchAfterCommit` / observer `afterCommit`. Exception di listener harus retry, bukan ditelan.

### P1-6. Shift & deposit balap
- `PosExtraController.php:114-126` (`openShift`): `exists open` lalu `create` tanpa transaksi/lock → dua shift terbuka.
- `PosExtraController.php:132-164` (`closeShift`): agregat `sum` + `update` tanpa transaksi/lock.
- `PosExtraController.php:182-202` (`deposit`): `increment/decrement` lalu `balance_after = fresh()` tanpa transaksi — riwayat bisa salah urut.
- Rekomendasi: transaksi + `lockForUpdate` pada shift/customer; unique partial index `shifts(outlet_id) where status='open'`.

### P1-7. `OutletScope` mati saat tanpa auth; `getAccessibleOutletIds` boros
- `app/Scopes/OutletScope.php:14-16`: `if (!Auth::check()) return;` — di job/console/queue tanpa auth, **semua data lintas outlet terlihat**. `User.php:135-142` memanggil `Outlet::pluck('id')` tiap cek (dipanggil puluhan kali per request, mis. `OrderController`).
- Rekomendasi: fail-closed untuk job (wajib `withoutGlobalScope` eksplisit + filter outlet dari payload), cache `accessibleOutletIds` per-request.

### P1-8. Validasi kumulatif retur di luar kunci (jalur API)
- `ReturController.php:72-79` `assertCumulativeQty` sebelum `DB::transaction` `81-111`; `approve` (`135`) hanya `update status` tanpa lock. Dua approve/store paralel bisa over-refund. `Retur::applyReturn` (`135-188`) sudah lock order + cek ulang — bagus — tapi jalur `store` tetap menciptakan dua retur pending yang keduanya bisa di-approve.
- Rekomendasi: lakukan assert di dalam transaksi dengan `lockForUpdate` pada order + `OrderItem`, atau kunci via `Retur::where order_id lockForUpdate`.

## P2 — Sedang

### P2-1. State machine dapur tidak ditegakkan
- `KitchenService.php:21` `FLOW`, tapi `advanceTicket` (`94-104`) hanya menolak status tak dikenal + terminal; lompatan `new→served` / mundur `ready→new` diizinkan. `updateTicketItem` (`139-157`) menerima `status` bebas tanpa validasi. `recallTicket` (`163-165`) cek `served` di luar transaksi.
- Rekomendasi: matriks transisi eksplisit (`new→accepted→preparing→ready→served`, `*→cancelled` dengan izin), validasi di dalam transaksi + lock tiket.

### P2-2. Konsumsi resep hanya untuk `completed`; bahan bisa minus diam-diam
- `CheckoutService.php:500-502` konsumsi hanya bila `order_status==='completed`; order pending→completed kemudian mengandalkan `Order::updated` (`47-63`) yang menelan error stok. `RecipeService::deductMaterial` (`196-198`) melempar bila `!allow_negative`, tapi pemanggilnya menelan.
- Rekomendasi: kebijakan eksplisit (blokir completed bila bahan kurang vs backorder) + antrean konsumsi after-commit dengan retry.

### P2-3. N+1 dan query di loop
- `CheckoutService.php:217-253`: `ModifierOption::with('group')->find` + `ModifierGroup::find` per modifier per item; `JournalService.php:53-56,103-105` `$item->product` per baris tanpa eager load (di `postOrderRevenue` dari event, relasi belum di-load).
- Rekomendasi: preload `ModifierOption::whereIn(...)->with('group')` sekali; `postOrderRevenue($order->fresh('orderItems.product'))`.

### P2-4. QR publik: produk invalid diam-diam dibuang; atribusi staff acak
- `QrMenuController.php:80-89`: produk tidak valid di-`continue` lalu `abort_if(empty)` — pelanggan membayar total berbeda dari yang dipilih tanpa penjelasan baris mana yang dibuang. `92`: fallback staff = user aktif sembarang bila outlet tak punya user.
- Rekomendasi: kembalikan per-baris `accepted/rejected + reason`; tolak bila ada baris invalid; wajibkan staff/system-user per outlet.

### P2-5. Webhook marketplace tanpa idempotency/validasi
- `MarketplaceWebhookController.php:31-43`: `MarketplaceOrder::create` langsung, tanpa cek duplikat `platform_order_id`, tanpa transaksi, `items` mentah dari mapping. Token opsional bila env kosong di non-production (`21-27`) — baik ada fail-closed production (`23-24`).
- Rekomendasi: unique `(platform, platform_order_id)` + `firstOrCreate`, validasi skema items, simpan + proses asinkron.

### P2-6. Error handling API baik tapi belum merata
- Positif: `bootstrap/app.php:43-96` (`shouldRenderJson` untuk `api/*|pos/*`, mapping `22003/22001/23000`, `request_id` di log + respons).
- Kurang: pesan 500 generik tanpa `code` konsisten; tidak ada handler khusus `ValidationException`/auth yang memperkaya `request_id`; `QrMenuController` (web) melempar 422/404 HTML di rute publik.
- Rekomendasi: sertakan `request_id` di semua respons error API + kontrak error terpusat (`message/code/request_id`).

### P2-7. Schedule tanpa proteksi tumpang-tindih
- `routes/console.php:11-25`: hanya `seo:*` pakai `withoutOverlapping` (`20-21`). `pos:backup-database`, `pos:auto-po` (`AutoGeneratePurchaseOrder.php:100` punya transaksi per outlet — bagus), `pos:archive-data`, `pos:cloud-backup` bisa tumpang-tindih bila eksekusi > interval.
- Rekomendasi: `withoutOverlapping()` + `onOneServer()` untuk semua job harian, tambah `onFailure` notifikasi.

## P3 — Rendah / hardening

- **P3-1. Throttle tidak seragam**: login `10,1` (`api.php:14`), grup auth `120,1` (`19`), webhook `30,1` (`182-183`), QR `60/30/20,1` (`web.php:691-693`) — baik. `syncBatch` 50 order/request tanpa throttle khusus; pertimbangkan `throttle:10,1` untuk `orders/sync-batch` dan `split`.
- **P3-2. `HasRoles::permissions()` (`HasRoles.php:22-26`) query tiap panggil** — `hasPermission('*')` dipanggil berkali-kali per request. Cache per-instance/request.
- **P3-3. `Product::booted` (`Product.php:39-50`) generate SKU/barcode via `orderBy sku desc +1`** — balap di import paralel. Pakai sequence/unique+retry.
- **P3-4. `PaymentGatewayService::verifyWebhookSignature` (`269-284`)**: fallback dev-bypass bila secret kosong hanya di local/testing — benar; pastikan secret wajib di staging/production (sudah fail-closed untuk marketplace, `MarketplaceWebhookController.php:23-24`).
- **P3-5. `Order::saving` komisi (`Order.php:25-36`)** memakai `$order->user` lazy-load per save — pastikan `user` di-eager-load di checkout massal.
- **P3-6. `CustomerController.php:22-23,52,85`** memfilter lewat `whereHas orders` — pelanggan tanpa order tak terlihat kasir; pertimbangkan filter `outlet_id` langsung bila ada kolomnya.

---

## Lampiran A — Cakupan file yang diaudit (jalur kunci)

- Controllers web: `PosController`, `RestaurantController` (`616,658,700,1005,1060` transaksi), `SupplyController` (`97,127,418,444,487,553,596,638,676`), `SalesController` (`84,135,174,216`), `FinanceController` (`176,207,221,569,617`), `PromoController` (`290,316`), `QrMenuController` (`48-110`), `RetailStoreController` (`317`).
- API V1: `OrderController` (`34-161,238-339,342-365`), `AuthController` (`14-38` login Sanctum + ability `pos-access`), `PosExtraController` (`25-98` refund, `101-164` shift, `167-205` deposit), `ReturController`, `PaymentGatewayController` (`15-34` webhook, `36-96` create), `MarketplaceWebhookController`, `RestaurantController`, `PurchaseOrder/StockTransfer/StockOpname/Payable/Loyalty/Report/Inventory*` + `Concerns/ShopApi.php`.
- Services: `CheckoutService.php` (checkout 52-506, cancel 523-572, qty 579-645, split 649-819), `KitchenService.php` (route 26-59, advance 106-134, item 139-158, recall 167-179, ticket number 207-220), `TableService.php` (open 25-47, transfer 60-74, merge 90-109, close 120-128, number 144-159), `RecipeService.php` (cost 23-69, consume 79-119, deduct 159-221), `JournalService.php` (post/reverse 34-324, create 335-407 + retry), `PaymentGatewayService.php` (webhook 179-239, signature 269-284).
- Models: `Order.php` (events 38-68, cancel 71-211), `Payment.php` (17-21), `Retur.php` (33-37, 91-123, 129-189), `Product.php` (23-110), `User.php` (96-180), `JournalEntry.php` (`50-63` `generateNextNumber(withLock)`), `SupplierReturn.php` (`72`).
- Middleware/auth: `bootstrap/app.php` (15-42 middleware + license prepend, 43-96 exception JSON), `RequirePair.php`, `RequirePairApi.php`, `Concerns/ChecksLicenseBypass.php`, `RequestId.php`, `OutletScope.php`, `HasOutletScope.php`, `HasRoles.php`, `config/auth.php` (guard `api=sanctum`).
- Schedule/jobs: `routes/console.php` (11 perintah), `Console/Commands/*` (20 command; tanpa Listener/Job queued khusus domain — efek via model events).

## Lampiran B — Rekomendasi konkret berurutan (usulan eksekusi)

1. Pindahkan posting jurnal keluar dari model events ke service after-commit (P0-1, P0-2, P1-5).
2. Bungkus `reverseOrderCancel` dalam transaksi + notifikasi after-commit (P0-3).
3. Stok/voucher atomik: guard `>= qty`, lock gift card, counter antrean/nomor via unique+retry (P0-4 s.d. P0-7).
4. Kunci transfer/close sesi, webhook, shift, deposit (P1-1, P1-2, P1-6, P1-8).
5. Samakan otorisasi API + buat Policy yang hilang; hapus `unit_price` dari refund (P1-3, P1-4).
6. Harden QR/marketplace/schedule/error-contract (P2).
