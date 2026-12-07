# Audit Keamanan & Kinerja — POS Resto (Laravel)

> **Scope:** repo `D:\project laravel\posresto`, audit READ-ONLY kecuali file ini.
> **Tanggal:** 2026-12-06. **Metode:** baca statis (controller, service, model, route, middleware, view, migrasi).
> **Bagian A = Keamanan** (auth/authz, IDOR, CSRF, XSS, mass assignment, upload, throttle, webhook).
> **Bagian B = Kinerja** (N+1, laporan tanpa batas/cap 93 hari, query dalam loop, indeks).
> Format tiap temuan: `file:baris` + tingkat + bukti + rekomendasi. Tidak ada kode yang diubah.

**Ringkasan eksekutif:** fondasi sudah kuat — `authorizeOutlet` fail-closed, `outletOrFail`, `denyGroup`,
`ensurePosAbility`, `OutletScope` fail-closed (`whereRaw 1=0`), harga server-side (anti price-tampering),
idempotency `client_uuid`, `lockForUpdate`, throttle berlapis, verifikasi signature webhook, blokir SVG di
`MediaService`. Sisa risiko terbesar: (1) **bypass logika `ensurePosAbility`** (selalu lolos), (2) **IDOR retur
web + summary loyalitas + `recipes()` tanpa scope**, (3) **export web tanpa cap tanggal/limit** (OOM),
(4) **N+1 di checkout & `restoReports`**, (5) **tanpa cache permission/outlet** (query berulang),
(6) **SVG logo/favicon + `notes` tanpa validasi**.

---

## BAGIAN A — KEAMANAN

### A1. AuthN/AuthZ — yang SUDAH BAIK (pertahankan)

| Lokasi | Bukti |
|---|---|
| `app/Http/Controllers/Controller.php:13-27` | `authorizeOutlet()` fail-closed: outlet kosong ditolak bila `$required`, cek `getAccessibleOutletIds()`, abort 403. |
| `app/Http/Controllers/Api/V1/RestaurantController.php:32-45` | `outletOrFail()` fail-closed: default ke outlet pertama user, abort 422/403. Dipakai konsisten di meja/sesi/tiket/bahan (baris 118,127-139,180,189,199,209,233,265). |
| `app/Http/Controllers/Api/V1/Concerns/ShopApi.php:15-22` | `denyGroup($request,'modul','aksi')` → 403. Dipakai di hampir semua controller inventori/transaksi/laporan. |
| `app/Scopes/OutletScope.php:12-36` | Global scope fail-closed: tanpa auth → lolos (untuk webhook/CLI); user tanpa outlet → `whereRaw('1=0')`; non-`*` difilter `whereIn`. |
| `app/Traits/HasRoles.php:28-64` | `owner` fallback + `'*'` superadmin; `canAccess($group,$action)` → slug `{$action}-{$group}`. |
| `app/Models/User.php:135-152,156-163` | `getAccessibleOutletIds()` / `accessibleOutlets()` / `isSuperAdmin()`. |
| `app/Http/Controllers/Api/V1/OrderController.php:81-84,167-180,204-218,225-235,268-291,356-359` | Cek outlet eksplisit di `store/today/history/show/syncBatch/split` + idempotency `client_uuid` lintas scope (93-104,147-155,276-286). |
| `app/Http/Controllers/Api/V1/PaymentGatewayController.php:59-68` | `withoutGlobalScope` lalu bedakan 404 vs 403 + nominal dari sisa tagihan server (70-80, anti amount-tampering). |
| `app/Services/CheckoutService.php:53-56,133-238,323-328,664-674` | Validasi outlet/meja/sesi/channel/delivery, harga server, `lockForUpdate`, otorisasi outlet di `splitBill`, anti IDOR item (`$foreign` diff, 671-674). |
| `app/Http/Controllers/Api/V1/ReturController.php:67-70` | `Order::findOrFail` + cek `outletIds` → 403 (contoh benar; kontras dengan A3). |
| `app/Http/Controllers/Api/V1/HeldCartController.php:51-72` | `resume/destroy` cek pemilik + outlet. |
| `app/Http/Controllers/Api/V1/CustomerController.php:49-59,79-87` | `show/update` cek relasi order di outlet user. |
| `app/Http/Controllers/Portal/PortalController.php:61-70,79-82,94` | Order di-scope `where('customer_id',…)` sebelum `findOrFail` — pola benar anti IDOR. |
| `app/Http/Controllers/QrMenuController.php:75-82,115-125` | Produk difilter outlet + `is_menu_item`/`sold_out`; `success/status` cek `outlet_id`. Harga dari server. |

### A2. [TINGGI] `ensurePosAbility` tidak pernah memblokir (logika selalu lolos)

- **File:** `app/Http/Controllers/Api/V1/OrderController.php:20-32` + `app/Http/Controllers/Api/V1/AuthController.php:32`
- **Bukti:**
  ```php
  // AuthController.php:32 — setiap token baru SELALU membawa ability role user:
  $token = $user->createToken($deviceName, ['pos-access', $user->role ?? 'kasir']);
  // OrderController.php:27 — cek kedua selalu benar untuk token hasil login:
  if ($token->can('pos-access') || ($user->role && $token->can($user->role))) return null;
  ```
  Karena token pasti `can($user->role)`, syarat kedua selalu `true` → `store/syncBatch/split`
  (baris 36,240,344) tidak pernah dapat 403 dari fungsi ini, termasuk token yang seharusnya
  tanpa `pos-access` (mis. token integrasi/lama).
- **Rekomendasi:** hapus fallback `|| $token->can($user->role)` sehingga hanya `pos-access` yang
  diterima; atau buat ability per-peran yang eksplisit (`kasir-access`, `waiter-access`) dan
  migrasi token lama; tambah test: token tanpa `pos-access` → 403 di `POST /api/v1/orders`.

### A3. [TINGGI] IDOR retur penjualan web — order lintas outlet bisa diretur

- **File:** `app/Http/Controllers/SalesController.php:42,78-82` (bandingkan API yang aman `Api/V1/ReturController.php:67-70`)
- **Bukti:**
  ```php
  // returnCreate:42 — tanpa cek outlet sama sekali:
  $order = Order::with('orderItems.product')->find($request->integer('order_id'));
  // returnStore:78 — hanya findOrFail + permission create-transaksi, tanpa authorizeOutlet:
  $order = Order::findOrFail($data['order_id']);
  ```
  User outlet A dengan izin `create-transaksi` bisa menebak `order_id` outlet B lalu membuat retur
  (stok/jurnal ikut bergerak via event model). `supplierReturnStore:172` sudah memanggil
  `$this->authorizeOutlet()`, jadi ini inkonsistensi.
- **Rekomendasi:** tambah `$this->authorizeOutlet($order->outlet_id);` setelah `findOrFail` di
  `returnCreate`/`returnStore`, atau pindah ke pola API (`whereIn outletIds` + 403).

### A4. [TINGGI] `LoyaltyController@summary` tanpa authz — intip poin customer mana pun

- **File:** `app/Http/Controllers/Api/V1/LoyaltyController.php:18-34`
- **Bukti:** `summary()` hanya `validate(customer_id exists)` lalu `Customer::findOrFail` +
  `sum()` poin — tanpa `denyGroup` (seperti `redeem:47-49`) dan tanpa cek outlet
  (seperti `CustomerController@show:52`). Kasir outlet A bisa membaca `total_points/total_spent`
  customer outlet B / customer tanpa order di outletnya.
- **Rekomendasi:** samakan dengan `show/update`: `denyGroup($request,'transaksi')` +
  tolak bila `!$customer->orders()->whereIn('outlet_id', $ids)->exists()` (kecuali `*`).

### A5. [SEDANG] `RestaurantController@recipes` (API) tanpa scope outlet

- **File:** `app/Http/Controllers/Api/V1/RestaurantController.php:216-222`
- **Bukti:**
  ```php
  $rows = RecipeHeader::with(['product', 'versions' => fn ($q) => $q->latest()->take(3)])
      ->latest()->take(200)->get();   // tanpa outletOrFail / where outlet
  ```
  Semua endpoint lain di file ini memanggil `outletOrFail`; hanya `recipes()` (dan
  `storeRecipe/calculateRecipe` yang hanya cek produk/bahan, bukan header) yang lolos.
  `RecipeHeader` kemungkinan tidak pakai `HasOutletScope` (tidak ada di daftar grep scope),
  jadi ini kebocoran struktur resep/HPP lintas outlet.
- **Rekomendasi:** filter via relasi produk (`whereHas('product', outlet/global)`) atau
  `outletOrFail` + `where outlet`; tambah `HasOutletScope`/kolom outlet bila resep per-outlet.

### A6. [SEDANG] `ProductController@index/show/byBarcode` tanpa filter outlet + `cost_price` terekspos

- **File:** `app/Http/Controllers/Api/V1/ProductController.php:17-76`
- **Bukti:** `index` hanya `where('active',true)` + paginate; `show(Product $product)` (54-59)
  dan `byBarcode` (61-76) tidak cek outlet — mengandalkan `OutletScope` yang hanya aktif bila
  model memakai trait (perlu verifikasi `Product` memakai `HasOutletScope`; produk pusat
  `outlet_id=null` memang sengaja terlihat semua). Respons `show` mengembalikan seluruh kolom
  termasuk `cost_price` (HPP) ke token kasir mana pun.
- **Rekomendasi:** (a) pastikan `Product::isOutletNullable()=true` agar pusat tetap terlihat tapi
  outlet lain tersaring; (b) sembunyikan `cost_price/supplier` via `$hidden`/Resource untuk
  non-`view-finance`; (c) tambah test IDOR `GET /products/{id-outlet-lain}`.

### A7. [SEDANG] `CustomerController@store` tanpa izin & tanpa scope

- **File:** `app/Http/Controllers/Api/V1/CustomerController.php:61-77`
- **Bukti:** `store` langsung `validate` + `create` — tidak ada `denyGroup`/cek permission
  (padahal `SupplierController@store` memakai `denyGroup('master-data','create')`), dan customer
  tidak punya `outlet_id` sehingga customer fiktif/duplikat bisa dibuat siapa pun berautentikasi.
- **Rekomendasi:** tambah `denyGroup($request,'transaksi','create')` (atau grup CRM bila ada);
  pertimbangkan validasi `phone unique` + normalisasi.

### A8. CSRF — [BAIK, pertahankan] hanya `qr/*` yang exempt

- **File:** `bootstrap/app.php:42`, `routes/web.php:690-695`
- **Bukti:** `$middleware->validateCsrfTokens(except: ['qr/*'])`; komentar (39-41) menegaskan
  `/pos/checkout` sudah tidak exempt (klien kirim `X-CSRF-TOKEN`). Rute publik
  `POST /qr/{outlet}/order` (throttle 30,1) dan `POST /qr/{outlet}/call` (throttle 20,1)
  memang tanpa token karena tamu tanpa sesi — risiko diterima + dimitigasi throttle,
  validasi ketat (`QrMenuController.php:51-61`, max 20 item), harga server.
- **Rekomendasi:** jangan tambah exempt baru; pertimbangkan Turnstile/captcha bila spam QR naik;
  pastikan `success/status` tetap GET read-only (sudah).

### A9. XSS output — [RENDAH-SEDANG] sebagian besar aman, 3 titik raw perlu sanitasi

- **Sudah baik:** mayoritas Blade memakai `{{ }}`; `blog/show.blade.php:18` `{!! json_encode($schema) !!}`
  aman (JSON); `strip_tags($post->content, '<allowlist>')` di `blog/show:64` & `pseo/generic:91`
  membuang `<script>`/atribut event; `components/ti.blade.php:3` memakai `TablerIcons::svg()`
  (ada `Support/SvgSanitizer.php`); badge `active` di tabel master hanya string statis.
- **Perlu perhatian:**
  1. `resources/views/app/partials/rte.blade.php:28` — `<div …>{!! $value !!}</div>` (konten RTE mentah).
  2. `resources/views/pages/cms-article.blade.php:43`, `pages/cms-page.blade.php:35` — `{!! $article->content !!}` / `{!! $page->content !!}` mentah.
  3. `resources/views/marketing.blade.php:277` — `{!! $landingTitle !!}`.
- **Rekomendasi:** lewatkan semua konten CMS/RTE melalui `Support/HtmlSanitizer.php` saat simpan
  (allowlist tag + strip atribut `on*`/`javascript:`), CSP `script-src 'self'`; tambah test stored-XSS
  (`<img onerror>`, `<svg onload>`, `<a href="javascript:">`).

### A10. Mass assignment — [BAIK, 2 catatan]

- **Baik:** hampir semua model memakai `$fillable` eksplisit; `User.php:29-36` hanya
  `name,email,password,role,commission_percent,active` (tanpa `outlets/permissions`);
  `HasApiTokens` + `password='hashed'` + `$hidden password/remember_token`.
- **Catatan 1 — [SEDANG]:** `app/Models/BlogPost.php:12`, `BlogCategory.php:11` memakai
  `protected $guarded = ['id'];` → semua kolom lain mass-assignable (mis. `is_published`,
  `published_at`, `slug`). Bila controller CMS memakai `create($request->all())`/validasi longgar,
  kontributor bisa menerbitkan/mengubah slug. Rekomendasi: ganti ke `$fillable` eksplisit.
- **Catatan 2 — [RENDAH]:** `PortalController.php:96-111` meneruskan `$request->notes`
  (tanpa aturan validasi, hanya `amount` divalidasi) ke `PaymentProof::create()`.
  Rekomendasi: tambah `'notes' => 'nullable|string|max:1000'` di validate + pastikan
  `PaymentProof::$fillable` tidak memuat `status/order_id` yang bisa diotak-atik.

### A11. Upload — [BAIK dengan 1 celah SVG]

- **Baik:** produk `mimes:jpeg,png,webp max:5120` + base64 regex ketat + cap 5 MB biner
  (`ProductController.php:166-217`); `MediaService::ALLOWED_MIMES` **sengaja mengecualikan SVG**
  karena stored-XSS (`MediaService.php:26-35`), nama file digenerasi (`Ymd-His-random.ext`),
  folder disanitasi, downscale GD; `WebsiteController@mediaUpload:626` memblokir
  `x-php/x-sh/text/html`; bukti portal `mimes:jpg,jpeg,png,pdf max:5120` (`PortalController:97`).
- **Celah [SEDANG]:** `WebsiteController.php:66-68` mengizinkan `logo/secondary_logo/favicon`
  berekstensi `svg` (`mimes:png,jpg,jpeg,svg,webp`), dan `mediaUpload:612-615` validasi
  `file|max:5120` generik sebelum `MediaService::store` — bila logo disimpan langsung
  (bukan via `MediaService`), SVG ber-JS bisa tersaji dari `/storage`. Rekomendasi: samakan
  dengan `MediaService` (tolak `image/svg+xml`, atau sanitasi via `SvgSanitizer` + serve
  `Content-Security-Policy: script-src 'none'` untuk aset brand).

### A12. Throttle — [BAIK]

- **Bukti:** login `throttle:10,1` (`routes/api.php:14`, `routes/web.php:120-122,303`);
  grup API `throttle:120,1` (`api.php:19`); webhook `throttle:30,1` (`api.php:182-183`);
  POS `throttle:120,1` (`web.php:43-45`); QR `60/30/20` (`web.php:691-694`);
  waiter PIN `30,1` (`web.php:617-618`); password `20,1` (`web.php:711,734`).
- **Rekomendasi:** pertahankan; pertimbangkan throttle khusus `POST /orders/sync-batch`
  (batch 50 order berat) mis. `throttle:10,1` + validasi ukuran payload Nginx.

### A13. Webhook — [BAIK dengan catatan non-prod]

- **Bukti:** `PaymentGatewayController.php:26-28` menolak signature invalid (401) via
  `PaymentGatewayService::verifyWebhookSignature`; `MarketplaceWebhookController.php:21-27`
  memakai `hash_equals` + **fail-closed 503 di production bila token kosong**.
- **Catatan [RENDAH]:** di non-production token kosong = endpoint terbuka (spam `MarketplaceOrder`).
  Tidak ada `unique(platform, platform_order_id)` terlihat → duplikat/proto-spam.
  Rekomendasi: wajibkan token di semua env (kecuali test), tambah unique + idempotency key,
  log IP + alert anomali, verifikasi ulang ke API marketplace bila tersedia.

### A14. Proteksi tambahan yang sudah ada (jangan dilepas)

- `RequirePair`/`RequirePairApi` (lisensi) + pengecualian webhook di middleware; `RequestId`;
  render `QueryException` → pesan generik + `request_id` (`bootstrap/app.php:50-96`);
  proteksi hapus diri/owner terakhir (`User::booted:114-127`); `JournalService::postOrderSplit`
  penyeimbang split-bill; nomor order unik + retry `client_uuid` (`CheckoutService:821-828`).

---

## BAGIAN B — KINERJA

### B0. Cap 93 hari — status

- **Sudah ada (API):** `Api/V1/ReportController.php:28-30` (`period()`), `OrderController@history:200-202`
  + `limit(500)`. **Pertahankan.**
- **Belum ada (web export & beberapa service):** lihat B1/B2/B6 — ini sumber OOM utama.

### B1. [TINGGI] Export web tanpa batas & tanpa cap tanggal → `->get()` seluruh tabel

| Lokasi | Bukti |
|---|---|
| `ReportExportController.php:177-184` (`exportSalesCsv`), `:280-285` (`exportSalesXlsx`) | `Order::with(…)->whereBetween(…)->latest()->get()` — tanpa validasi rentang, tanpa limit/chunk. |
| `ReportExportController.php:224-236`, `:314-326` (items) | `OrderItem::with(…)->…->join(orders)->…->get()` seluruh item periode. |
| `ReportExportController.php:356-363` (financial), `:430-435` (cancelled), `:481-486` (receivables) | `->get()` semua order/piutang; `receivables` bahkan tanpa filter tanggal. |
| `ReportExportController.php:756-771,788-864` (`profit/stockSlow/cashflow/payables/tax/customers/promo`) + `AdvancedReportService.php:49-82,150-193,247-261,275-306,320-365` | Meneruskan `$start/$end` mentah tanpa cap 93 hari; `profitRows/promoRows/rfmRows` `->get()` + agregasi PHP. `comprehensiveXlsx:867-891` memanggil **6 laporan sekaligus**. |
| `ReportPdfService.php:19,50,74,111` + loop `87` | `->get()` lalu `foreach ($order->payments …)` — pastikan eager `payments`. |

- **Rekomendasi:** (1) samakan cap 93 hari di semua export (`abort 422` bila lewat, seperti API);
  (2) ganti `->get()` → `chunkById/cursor + streaming CSV` (`response()->stream`) dan XLSX via
  job antrean + unduhan sementara; (3) `receivables` wajib paginate + filter outlet/tanggal;
  (4) `comprehensiveXlsx` jadikan job terjadwal, bukan request sinkron.

### B2. [TINGGI] `RestaurantData::restoReports` — agregasi PHP atas seluruh order + N+1 resep

- **File:** `app/Services/Retail/RestaurantData.php:140-239`
- **Bukti:**
  - Cap 93 hari ada (147-149, baik) tetapi `154-157` `Order::…->get()` memuat **semua order**
    + `groupBy/sum` di PHP (159-183).
  - `197-206` `KitchenTicket::…->get()` + `groupBy` PHP; `209-213` `TableSession::…->get()`;
    `230-234` `IngredientMovement::with('rawMaterial')->…->get()` + `sum` PHP.
  - `222-229`: loop `$soldItems` (hasil `OrderItem::…->with('product.recipeHeaders.versions')->get()`, baris 222)
    lalu per item travers `recipeHeaders->versions` di memori — setara N+1 logis untuk ratusan item.
- **Rekomendasi:** agregasi (`SUM/COUNT/AVG`) di SQL (`selectRaw + groupBy`), batasi kolom
  (`select(id,total_amount,…)`), paginate tabel `tipRows`, cache 60-300 dtk per `(outlet,from,to)`.

### B3. [TINGGI] Query dalam loop — checkout & QR

| Lokasi | Bukti | Rekomendasi |
|---|---|---|
| `CheckoutService.php:133-277` loop items (maks 200) | Per item: `Product::…lockForUpdate` (151-156) + `refresh()` (186) + `ProductVariant` (173-179) + `MenuAvailability::blocksNow` (166) + `MenuChannelPrice::value` (197-201) + `ModifierOption::with('group')->find` (225) + `ModifierGroup::find` per grup (242) + `SerialNumber::exists` per SN (847-851). 200 item ≈ 800-1500 query dalam 1 transaksi → lambat + lock lama. | Bulk-fetch: `whereIn(product/variant/modifier/channel)` sekali; `blocksNow` batch; validasi SN `whereIn(serial_number)` sekali; pertimbangkan batas item lebih kecil untuk mobile. |
| `QrMenuController.php:73-89` | `foreach ($data['items']) { Product::where(…)->first(); }` (maks 20) | `whereIn('id',…)` sekali lalu petakan. |
| `SalesController.php:86-89,102-103` + `Api/V1/ReturController.php:83-100` | `OrderItem::where(order,product)->value('unit_price')` **2× per item** (hitung total + simpan) | Ambil sekali (`pluck(product_id→unit_price)`) lalu pakai ulang. |
| `RecipeService.php:87,105,136` + `KitchenService.php:36,185` | `foreach orderItems` + query bahan/tiket | Eager `with()` + `whereIn`. |

### B4. [SEDANG] Tanpa cache: `HasRoles::permissions()` & `getAccessibleOutletIds()` dipanggil berulang

- **File:** `app/Traits/HasRoles.php:20-26`, `app/Models/User.php:135-142`, `app/Scopes/OutletScope.php:27-31`
- **Bukti:** tiap `hasPermission()/canAccess()/need()/denyGroup()` menjalankan
  `roles()->with('permissions')->get()->pluck()->flatten()->unique()` (2 query). Satu request
  halaman/API bisa memanggilnya puluhan kali (middleware + `need` + scope + `outletIds`).
  Owner: tiap `getAccessibleOutletIds()` = `Outlet::pluck('id')` (full scan) — dipanggil di
  setiap `authorizeOutlet/outletOrFail/outletIds/scope`.
- **Rekomendasi:** memoize per-request (`$this->cachedPermissions ??= …`, `$this->accessibleOutletIds ??= …`)
  + invalidasi saat `syncRoles/assignRole`; atau `Cache::remember("user-perms:{id}", 300, …)`.
  Dampak: mengurangi puluhan query per request menjadi 2-3.

### B5. [SEDANG] Endpoint tanpa paginasi/limit

| Lokasi | Bukti | Rekomendasi |
|---|---|---|
| `OrderController@today:163-183` | `->get()->map()` seluruh order hari ini, tanpa `limit` (padahal `history` ada `limit(500)`) | `limit(500)` + paginate/`cursor`. |
| `RestaurantController@menu:53-59`, `QrMenuController@menu:36-43` | `take(300-500)` + 3 relasi nested eager — masih berat untuk HP kentang | Proyeksi kolom (`select id,name,price,…`), cache menu per `(outlet,channel)` 60-120 dtk + invalidasi saat produk berubah. |
| `RestaurantData::floorPlan/kitchenDisplay/reservations/*:47-87` | Banyak `->get()` + `take(50-200)`; `stats` menghitung 4 query terpisah (80-83) + `deliveries:280-283` 3 query status global tanpa outlet | Gabung jadi 1 agregasi `GROUP BY status`; semua stats wajib filter outlet. |

### B6. [SEDANG] `AdvancedReportService::promoRows/cashflowRows` — 2 query ganda + loop PHP

- **File:** `app/Services/AdvancedReportService.php:150-193` (`cashflowRows` query `in` dan `inCount`
  hampir identik, baris 151-169), `:320-355` (`promoRows` `->get()` semua order lalu bucket PHP).
- **Rekomendasi:** gabung jadi 1 `selectRaw('SUM, COUNT') groupBy tgl`; promo via
  `selectRaw CASE WHEN … END AS bucket … GROUP BY bucket` di SQL.

### B7. Indeks — [SEDANG] resto baru baik, tabel lama minim composite

- **Baik (pertahankan):** `2026_12_05_000001` (`index[outlet_id,active/status/reservation_date]`,
  `unique[outlet_id,code]`), `2026_12_05_000002` (`index[raw_material_id,outlet_id,status]`,
  `[outlet_id,expiry_date]`, `[outlet_id,waste_date]`), `2026_10_04_000001`,
  `serial_numbers(status,outlet_id)`, `orders_client_uuid_unique`.
- **Hilang/rentan:**
  - `database/migrations/2026_05_31_000012_create_orders_table.php:13-15` — hanya
    `unique(order_number)`; **tanpa indeks `(outlet_id, created_at, order_status)`** padahal semua
    laporan filter ketiganya (`ReportController:37-39`, `ReportExportController:180-183`).
  - `foreignId('outlet_id')` membuat indeks FK tunggal, tetapi tidak ada composite untuk
    `(outlet_id, order_status, created_at)`, `(outlet_id, payment_status)`;
    `order_items(order_id)`, `payments(order_id,status,created_at)`,
    `kitchen_tickets(outlet_id,status,created_at)`, `stock_movements(product_id,outlet_id,created_at)`
    perlu diverifikasi/ditambah (cek `EXPLAIN` sebelum/tambah).
  - `CustomerController@index:28-33`, `ProductController@index:30-34`,
    `SupplierController@index:28` memakai `LIKE %term%` (tak memakai indeks B-tree) — untuk
    katalog besar pertimbangkan fulltext (`FULLTEXT(name,sku,barcode)`) atau batasi prefix.
- **Rekomendasi:** migrasi indeks composite di atas secara aditif (`->index()` tanpa ubah kolom);
  ukur dengan `EXPLAIN ANALYZE` pada query B1/B2 sebelum-sesudah.

### B8. Caching & pola baca — [RENDAH, quick wins]

- `SystemSetting::getValue/getDefaultOrderType` dipanggil di setiap checkout (`CheckoutService:67,117`);
  `BrandService::get` di `MediaService::references:146-150` — pastikan ada cache 5-60 mnt.
- `RestaurantData::kitchenDisplay:70` `KitchenStation::orderBy()->get()` tanpa filter outlet —
  kecil, tapi samakan dengan pola `applyOutlet`.
- `ReportExportController::exportStockCsv:895-899` `with(category,brand,unit,outlet)` baik (eager),
  tinggal tambah cap + streaming (B1).

---

## Prioritas perbaikan (usulan urutan)

| # | Temuan | Dampak | Usaha |
|---|---|---|---|
| 1 | A2 `ensurePosAbility` selalu lolos | Kritis (authz mati) | Kecil — 1 baris + test |
| 2 | B1 Export tanpa batas + B0 cap 93 hari | OOM/DoS laporan | Sedang — cap + chunk/stream/queue |
| 3 | A3 IDOR retur web, A4 loyalitas, A5 recipes | Lintas-outlet | Kecil — tambah scope/check |
| 4 | B3 query-dalam-loop checkout + B4 cache permission/outlet | Latensi checkout & semua request | Sedang |
| 5 | B2 `restoReports` agregasi SQL + B7 indeks composite | Laporan resto | Sedang |
| 6 | A11 SVG logo, A10 `$guarded` blog, A13 unique webhook, A6 HPP | Hardening | Kecil-Sedang |
| 7 | B5 paginasi `today`/menu + B6/B8 quick wins | UX & beban DB | Kecil |

*Catatan: semua nomor baris merujuk ke isi file saat audit; verifikasi ulang bila file berubah
(`git pull --rebase` dulu sebelum kerja, sesuai AGENTS.md).*
