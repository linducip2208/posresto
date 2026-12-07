# DB Deep Audit — POS Resto (database/migrations + kesesuaian Model)

Tanggal audit: 2026-12-06 (UTC)
Ruang lingkup: READ-ONLY terhadap `database/migrations/**` dan `app/Models/**`.
Satu-satunya file yang ditulis: `docs/audit/DB_DEEP_AUDIT.md` (file ini).
Tidak ada migrasi, model, atau file lain yang diubah.

Fokus khusus (sesuai permintaan):
`dining_*`, `kitchen_*`, `modifier_*`, ekstensi `orders`,
`ingredient_*`, `tip_distributions`, `waiter_calls`,
`delivery_zones`, `raw_materials.product_id` / `code` unik.

Legenda tingkat:
- P0 = data-loss / migrasi gagal total / rollback merusak — perbaiki dulu.
- P1 = bug nyata / inkonsistensi tulis-baca / rollback gagal pada driver umum.
- P2 = risiko integritas / drift MySQL-vs-SQLite / index ganda / cast hilang.
- P3 = hardening / kejanggalan kecil / gaya & ketahanan skema.

---

## 1. Ringkasan eksekutif

1. Arsitektur resto 2026-12-0x pada dasarnya sehat: tabel anak memakai
   `cascadeOnDelete`, referensi audit memakai `nullOnDelete`, kolom aditif
   dijaga `Schema::hasColumn`, dan komentar status enum konsisten di migrasi.
2. Satu temuan P0: urutan `down()` fondasi resto menjatuhkan
   `table_sessions` selagi FK `orders.table_session_id` masih menunjuk ke sana
   → rollback `migrate:rollback` gagal di MySQL (FK constraint).
3. Temuan P1 utama: (a) duplikat prefix nama migrasi `2026_12_05_000001_*`
   (dua file); (b) `tip_distributions.user_id` memakai `cascadeOnDelete`
   sehingga hapus user menghapus histori tip; (c) `shifts.status`
   (`active/closed`) vs query aplikasi `status = 'open'` sehingga shift aktif
   tidak pernah ketemu; (d) `down()` `raw_materials` code-unik tidak aman bila
   data per-outlet sudah ganda; (e) beberapa `down()` memakai
   `dropColumn`/`dropForeign` yang gagal di SQLite sehingga `migrate:fresh`
   / test berbasis SQLite rapuh.
4. Tidak ditemukan `code`/`product_id` yang hilang: `menu_combos.product_id`
   (2026-12-05-000005), `raw_materials.product_id` (2026-12-06-000002), dan
   unique `(outlet_id, code)` (2026-12-06-000003) semuanya ada dan model
   `MenuCombo`/`RawMaterial` sudah memuatnya di `$fillable`.

---

## 2. Cakupan & metode

Dibaca penuh (baris-per-baris):
- `database/migrations/2026_12_05_000001_create_restaurant_foundation_tables.php`
- `database/migrations/2026_12_05_000002_create_recipe_costing_tables.php`
- `database/migrations/2026_12_05_000003_create_ingredient_movements_table.php`
- `database/migrations/2026_12_05_000004_create_tip_distributions_table.php`
- `database/migrations/2026_12_05_000005_link_combo_product.php`
- `database/migrations/2026_12_05_000001_add_parent_order_id_to_orders_table.php`
- `database/migrations/2026_12_06_000001_create_waiter_calls_table.php`
- `database/migrations/2026_12_06_000002_add_product_link_to_raw_materials.php`
- `database/migrations/2026_12_06_000003_raw_material_code_per_outlet.php`
- `database/migrations/2026_12_06_000004_create_delivery_zones_table.php`

Dibaca sebagai konteks: `2026_05_31_000012` (orders), `000013` (order_items),
`000017` (stock_movements), `000027` (order features), `000028`
(table/recipe/discount/installment), `000029` (hold/shift/audit),
`000030` (softdeletes raw_materials), `2026_06_27_121025` (stock bigint),
`2026_07_19_000007` (multicurrency), `2026_10_04_000001` (retail cleanup),
`2026_10_06_000001/000002` (client_uuid, shift nullable),
ditambah model: `Order`, `OrderItem`, `RawMaterial`, `Product`,
`OrderItemModifier`, `KitchenTicket`, `KitchenTicketItem`, `RecipeHeader`,
`RecipeVersion`, `RecipeItem`, `IngredientBatch`, `IngredientMovement`,
`TipDistribution`, `WaiterCall`, `Reservation`, `TableSession`,
`DeliveryZone`, `WaitingList`.

---

## 3. Temuan bernomor (file:baris + bukti)

### F-01 — P0 — `down()` fondasi menjatuhkan `table_sessions` sebelum FK `orders` dilepas
- File: `database/migrations/2026_12_05_000001_create_restaurant_foundation_tables.php:475` vs `:485-499`.
- Bukti: baris 475 `Schema::dropIfExists('table_sessions')` berjalan SEBELUM
  blok `Schema::table('orders')` baris 485 yang baru melepas
  `dining_table_id`/`table_session_id`. Saat rollback, MySQL menolak drop
  karena `orders.table_session_id → table_sessions.id` (`nullOnDelete`,
  baris 309) masih ada.
- Dampak: `php artisan migrate:rollback` gagal di tengah; database setengah
  di-rollback.
- Rekomendasi (tanpa mengubah file saat ini): pindahkan blok alter
  `orders`/`order_items`/`products` ke ATAS `down()` sebelum semua
  `dropIfExists`, atau lepas FK `orders.table_session_id` dulu.

### F-02 — P1 — Duplikat prefix migrasi `2026_12_05_000001_*` (dua file)
- File:
  `database/migrations/2026_12_05_000001_create_restaurant_foundation_tables.php:1`
  dan `database/migrations/2026_12_05_000001_add_parent_order_id_to_orders_table.php:1`.
- Bukti: dua nama file berbeda berbagi timestamp `2026_12_05_000001`.
  Laravel mengurutkan by nama file penuh sehingga
  `..._add_parent_...` (`a`) jalan SEBELUM `..._create_restaurant_...` (`c`).
  Fungsional hari ini, tetapi rapuh untuk cherry-pick, re-run parsial, dan
  audit batch (`migrations` mencatat keduanya dalam batch yang sama/tetangga).
- Rekomendasi: jangan rename file yang sudah jalan di produksi tanpa rencana;
  untuk rilis berikut hindari reuse prefix; catat urutan di CHANGELOG.

### F-03 — P1 — `tip_distributions.user_id` `cascadeOnDelete` menghapus histori audit
- File: `database/migrations/2026_12_05_000004_create_tip_distributions_table.php:18`
  (`$table->foreignId('user_id')->constrained()->cascadeOnDelete();`).
- Bukti: baris 16-17 `outlet_id cascade` wajar, tetapi penerima tip
  (`user_id`) ikut cascade — hapus/nonaktifkan user (umum: waiter resign)
  menghapus baris distribusi tip. Bandingkan kolom audit lain yang benar:
  `distributed_by` baris 21 memakai `nullOnDelete`.
- Dampak: laporan tip/payroll kehilangan jejak; inkonsisten dengan
  `order_cancellations.cancelled_by nullOnDelete`,
  `order_refunds.approved_by nullOnDelete`.
- Rekomendasi: `user_id → nullOnDelete` (butuh kolom nullable) atau
  `restrictOnDelete`.

### F-04 — P1 — `shifts.status` (`active`) vs query aplikasi (`open`) tidak pernah cocok
- File migrasi: `database/migrations/2026_05_31_000029_create_hold_shift_tier_return_ap_audit.php:40`
  (`$table->string('status')->default('active')->comment('active, closed')`).
- File aplikasi (bukti baca): `app/Models/Order.php:124-127`
  `Shift::where('outlet_id', ...)->where('status', 'open')->latest(...)`.
- Bukti: tidak ada migrasi yang mengubah default/komentar shifts menjadi
  `open`; satu-satunya mutasi shifts adalah
  `2026_10_06_000002_nullable_shift_on_cash_drawer.php` (nullable, bukan enum).
- Dampak: pencarian "shift terbuka" selalu null → refund/cancel menulis
  `cash_drawer_transactions.shift_id = null`. Tidak 500 (kolom kini nullable),
  tetapi tautan kas-shift hilang diam-diam.
- Rekomendasi: samakan salah satu sisi (migrasi konversi `active→open` atau
  ubah query ke `active` / `whereIn(['active','open'])`).

### F-05 — P1 — `down()` code-unik `raw_materials` tidak aman bila data sudah per-outlet
- File: `database/migrations/2026_12_06_000003_raw_material_code_per_outlet.php:33-41`.
- Bukti: `up()` memecah `unique(code)` → `unique(outlet_id, code)` (baris 25-30).
  `down()` membalik tanpa pengecekan (baris 35-40 `dropUnique` lalu
  `$table->unique('code')`). Bila setelah `up()` ada dua outlet memakai code
  sama (kondisi yang justru difasilitasi migrasi ini), `down()` gagal MySQL
  error 1062 dan rollback berhenti.
- Rekomendasi: di `down()`, cek duplikat dulu seperti `up()` (baris 16-23)
  dan abort dengan pesan jelas, atau jadikan `down()` no-op terdokumentasi.

### F-06 — P1 — `reservations.customer_phone` NOT NULL vs `waiting_lists.customer_phone` nullable
- File: `database/migrations/2026_12_05_000001_create_restaurant_foundation_tables.php:87-88`
  (`customer_name` + `customer_phone` tanpa `->nullable()`), vs `:115`
  (`customer_phone` nullable di waiting list).
- Bukti: reservasi memaksa telepon walau `customer_id` sudah terisi
  (baris 86 nullable) — tamu dine-in yang datanya sudah di `customers`
  tetap wajib isi telepon ulang. Tidak konsisten dengan waiting list.
- Dampak: validasi/form harus mengarang nilai (`-`, `0`) → kualitas data turun.
- Rekomendasi: jadikan `customer_phone` nullable (migrasi baru), atau
  dokumentasikan sebagai aturan bisnis yang disengaja.

### F-07 — P1 — Beberapa `down()` gagal di SQLite (`dropForeign`/`dropColumn` multi)
- File contoh:
  - `2026_12_05_000001_create_restaurant_foundation_tables.php:477-483,486-505,507-513`
    (`dropColumn` di dalam `Schema::table`, `dropForeign` by array).
  - `2026_12_05_000002_create_recipe_costing_tables.php:157-184`.
  - `2026_05_31_000027_add_order_features_and_attendance.php:47-50`
    (`dropColumn([...8 kolom...])` sekaligus).
  - `2026_05_31_000029_create_hold_shift_tier_return_ap_audit.php:149-158`.
- Bukti: SQLite (driver test/default) tidak mendukung `DROP FOREIGN KEY` /
  `DROP COLUMN` sembarang via grammar lama; pola ini hanya aman di MySQL.
  Satu-satunya migrasi yang menyediakan jalur SQLite adalah
  `2026_10_06_000002_nullable_shift_on_cash_drawer.php:33-56`
  (rebuild tabel). Migrasi resto tidak punya jalur setara.
- Dampak: `migrate:rollback` / `migrate:fresh` pada SQLite (CI/tests) gagal.
- Rekomendasi: bungkus `down()` non-MySQL dengan rebuild-tabel atau
  `Schema::dropIfExists` + recreate minimal seperti pola
  `2026_10_04_000001_remove_restaurant_tables_and_columns.php:46-114`.

### F-08 — P1 — `down()` 2026-10-06-000002 tidak reversibel (terdokumentasi tapi berisiko)
- File: `database/migrations/2026_10_06_000002_nullable_shift_on_cash_drawer.php:59-62`
  (`down()` kosong dengan komentar jujur).
- Bukti: komentar mengakui baris `shift_id null` melanggar NOT NULL lama.
  Ini benar secara teknis, tetapi berarti rantai rollback resto
  (`tip_distributions.shift_id → shifts`) tidak bisa turun penuh melewati
  titik ini pada database yang sudah punya data null.
- Rekomendasi: pertahankan sebagai "irreversible point" yang
  terdokumentasi; jangan mengandalkan rollback penuh lintas titik ini di runbook.

### F-09 — P2 — Index ganda: FK `foreignId` + `index()` eksplisit pada kolom sama
- File:
  - `database/migrations/2026_12_05_000001_add_parent_order_id_to_orders_table.php:17-22`
    (`foreignId(...)->constrained()` sudah membuat index, lalu baris 22
    `$table->index('parent_order_id')` menambah index kedua).
  - `2026_12_05_000001_create_restaurant_foundation_tables.php:237-257,369,375,390`
    (`kitchen_tickets.order_id`, `order_item_modifiers.order_item_id`,
    `order_status_events.order_id`, `order_fulfillments` dst. punya FK-index
    plus `index()` eksplisit).
- Bukti: `foreignId()->constrained()` di Laravel membuat indeks FOREIGN
  (`..._foreign`) sekaligus indeks kolom; `index()` tambahan membuat
  `..._index` kedua pada kolom yang sama → dua B-tree identik.
- Dampak: tulis sedikit lebih berat, skema berisik; bukan bug fungsional.
- Rekomendasi: untuk migrasi baru, pilih salah satu; yang sudah jalan
  biarkan (drop index ganda butuh migrasi khusus + ukuran tabel).

### F-10 — P2 — `ticket_number` / `session_number` / `reservation_number` unik global, bukan per-outlet
- File:
  - `2026_12_05_000001_create_restaurant_foundation_tables.php:57` (`session_number` unique),
    `:83` (`reservation_number` unique), `:239` (`ticket_number` unique).
- Bukti: semua nomor bersifat global-unique padahal tiket/sesi/reservasi
  selalu dalam konteks `outlet_id`. Generator nomor harus koordinasi
  lintas-outlet atau berisiko tabrakan sequencing per-outlet
  (`OUTLET-A/0001` vs `OUTLET-B/0001`).
- Dampak: hari ini aman bila generator memakai prefix/global sequence;
  rapuh bila tiap outlet punya sequence sendiri.
- Rekomendasi: pertahankan unique global (lebih kuat), pastikan generator
  nomor global; atau ubah ke unique `(outlet_id, nomor)` bila numbering
  memang per-outlet (migrasi baru + backfill).

### F-11 — P2 — `ingredient_batches` tanpa unique `(raw_material_id, outlet_id, batch_number)`
- File: `database/migrations/2026_12_05_000002_create_recipe_costing_tables.php:95-111`.
- Bukti: hanya ada index `:109-110`, tidak ada `unique()`. Kolom
  `batch_number` (baris 99) NOT NULL tanpa default. Batch ganda dengan nomor
  sama untuk bahan+outlet yang sama bisa masuk dua kali → `quantity_remaining`
  terbelah dan costing FIFO rancu.
- Bandingkan: `inventory_locations` benar punya `unique(outlet_id, code)`
  (baris 121); `kitchen_station_users` punya unique gabungan (baris 289).
- Rekomendasi: tambah `unique(['raw_material_id','outlet_id','batch_number'])`
  via migrasi baru setelah dedup data.

### F-12 — P2 — Ketidakcocokan presisi qty: `order_items.quantity` INT vs kitchen/ingredient DECIMAL
- File:
  - `database/migrations/2026_05_31_000013_create_order_items_table.php:16`
    (`integer quantity`).
  - `2026_12_05_000001_create_restaurant_foundation_tables.php:265-266`
    (`kitchen_ticket_items.quantity decimal 15,2`, `completed_quantity`).
  - `2026_12_05_000003_create_ingredient_movements_table.php:22`
    (`quantity decimal 15,4`); `recipe_items.quantity decimal 15,4` (via 000028).
- Bukti: dapur/bahan mendukung fraksi (0,5 porsi, 0,250 kg), tetapi
  `order_items.quantity` integer memaksa pembulatan di POS. Split parsial
  (`completed_quantity`) juga desimal melawan induk integer.
- Rekomendasi: putuskan kontrak: bila resto butuh fraksi, migrasi
  `order_items.quantity → decimal(15,3/4)` + penyesuaian
  `OrderItem` casts (lihat F-20); bila tidak, dokumentasikan pembulatan.

### F-13 — P2 — Kontrak `order_type` divergen per-driver (MySQL `dine_in`, SQLite `walk_in`)
- File:
  - `2026_12_05_000001_create_restaurant_foundation_tables.php:326-331`
    (hanya MySQL: `MODIFY order_type ... DEFAULT 'dine_in'`).
  - `2026_10_04_000001_remove_restaurant_tables_and_columns.php:41-43`
    (hanya MySQL: `DEFAULT 'walk_in'`).
  - `2026_05_31_000027_add_order_features_and_attendance.php:13`
    (DDL awal `default('dine_in')`).
- Bukti: cabang `DB::getDriverName() === 'mysql'` berarti instalasi SQLite
  (dev/test) mempertahankan default lama (`walk_in` pasca-cleanup), sedangkan
  MySQL produksi menjadi `dine_in`. Kolom juga tidak punya CHECK — nilai
  `order_channel` (baris 312: `walk_in`) vs `order_type` (`dine_in`) makin
  membingungkan (dua kolom mirip, default berbeda).
- Rekomendasi: samakan default lintas driver via DDL netral atau seeder;
  dokumentasikan perbedaan `order_type` vs `order_channel`.

### F-14 — P2 — Pengecekan duplikat code memakai `->count()` di atas GROUP BY
- File: `database/migrations/2026_12_06_000003_raw_material_code_per_outlet.php:16-20`.
- Bukti: rantai `->groupBy('code')->having('outlets','>',1)->count()` —
  perilaku `count()` di atas grouped query bergantung versi grammar
  (bisa menghitung baris grup pertama saja / total baris, bukan jumlah grup).
  Aman bila hasilnya 0, tetapi false-negative mungkin meloloskan duplikat lalu
  `dropUnique` + `unique(outlet_id,code)` tetap jalan dan duplikat antar-outlet
  yang sama code+outlet? (tidak) — risiko utama: migrasi tidak abort padahal
  ada code dipakai >1 outlet, lalu unique baru tetap sukses (karena pasangan
  beda) sehingga kondisi kotor lolos tanpa peringatan.
- Rekomendasi: ganti pola hitung dengan `->get()->count()` / `exists()`
  pada migrasi berikutnya bila pola dipakai ulang; untuk yang sudah jalan,
  verifikasi manual via query audit.

### F-15 — P2 — `raw_materials.product_id` (sub-recipe) tanpa guard siklus
- File: `database/migrations/2026_12_06_000002_add_product_link_to_raw_materials.php:16`
  (`product_id nullable nullOnDelete`), model `app/Models/RawMaterial.php:17,42-45`.
- Bukti: tidak ada unique (`product_id` boleh ganda — benar untuk dipakai
  banyak bahan), tidak ada check anti-siklus (produk A → bahan B →
  `product_id` = A). Skema mengizinkan rantai/sub-recipe, tetapi juga
  mengizinkan loop.
- Dampak: loop resep → `RecipeService::consumeForOrder` rekursi/infinite.
- Rekomendasi: validasi di service (bukan DB): tolak `product_id` yang
  menutup siklus; tambah test.

### F-16 — P2 — `menu_channel_prices` unique `(product,variant,channel)` vs `variant_id` nullable
- File: `database/migrations/2026_12_05_000001_create_restaurant_foundation_tables.php:200`
  (`unique(['product_id','product_variant_id','channel'])`).
- Bukti: MySQL menganggap NULL ≠ NULL sehingga banyak baris
  `(produk, NULL, 'dine_in')` lolos unique — harga channel tanpa varian bisa
  ganda. SQLite/Postgres berperilaku sama (NULL distinct).
- Dampak: harga channel ambigu; aplikasi harus memilih salah satu.
- Rekomendasi: bila satu harga per channel untuk produk non-varian, tegakkan
  di aplikasi (query `order by id limit 1` + validasi) atau normalisasi
  (`product_variant_id = 0` / tabel terpisah).

### F-17 — P2 — Inkonsistensi `shifts` vs `cash_drawer_transactions.payment_method` type
- File: `database/migrations/2026_05_31_000029_create_hold_shift_tier_return_ap_audit.php:51`
  (`payment_method` string nullable) vs `app/Models/Order.php:134`
  menulis `$payment->payment_method_id` (id) ke kolom string tersebut.
- Bukti: kolom kas bertipe string menampung id numerik. Lolos di MySQL/SQLite
  (coercion), tetapi join/filter ke `payment_methods.id` menjadi string-compare.
- Rekomendasi: samakan tipe (FK `payment_method_id` nullable) atau
  dokumentasikan bahwa kolom kas menyimpan label, bukan id.

### F-18 — P2 — `down()` fondasi tidak melepas FK `dining_tables`/`products` yang dibuat migrasi lain
- File: `database/migrations/2026_12_05_000001_create_restaurant_foundation_tables.php:448-516`.
- Bukti: `down()` melepas kolom `orders.*` dan `products.*` yang ia tambah,
  tetapi TIDAK menyentuh `menu_combos.product_id`
  (dibuat `2026_12_05_000005_link_combo_product.php:16`) dan
  `raw_materials.product_id` (dibuat `2026_12_06_000002`). Urutan rollback
  LIFO menyelamatkan hari ini (keduanya turun lebih dulu), tetapi `down()`
  fondasi tidak mandiri bila dijalankan selektif (`migrate:rollback --step=1`
  setelah squashing / `--path`).
- Rekomendasi: dokumentasikan ketergantungan urutan; jangan jadikan
  `down()` fondasi sebagai operasi mandiri.

### F-19 — P2 — `stock_movements.quantity` INT vs `ingredient_movements.quantity` DECIMAL(15,4)
- File: `database/migrations/2026_05_31_000017_create_stock_movements_table.php:17`
  (`integer quantity`) vs
  `2026_12_05_000003_create_ingredient_movements_table.php:22`
  (`decimal 15,4`).
- Bukti: komentar migrasi baris 9 menyatakan pemisahan ledger disengaja
  (produk vs bahan) — keputusan benar. Namun satuan presisi berbeda membuat
  agregasi lintas-ledger harus cast eksplisit.
- Rekomendasi: pertahankan pemisahan; dokumentasikan kontrak satuan di
  header kedua migrasi (sudah ada, tinggal tambah presisi).

### F-20 — P2 — Cast Model hilang vs kolom baru (bukan blocker tulis, tapi baca rancu)
- `app/Models/Product.php:213-228` — casts tidak memuat `is_menu_item`,
  `is_sold_out`, `is_combo` (boolean), `preparation_time` (integer),
  `menu_type` (string) padahal kolom ada di
  `2026_12_05_000001_create_restaurant_foundation_tables.php:430-445` dan
  fillable sudah benar (`Product.php:160`). Akibat: `is_sold_out` terbaca
  `0/1` int, bukan bool.
- `app/Models/RecipeVersion.php:13-16` — casts tidak memuat
  `yield_quantity` (decimal:4), `version_number` (integer),
  `suggested_price`/`gross_margin_percent` (decimal) padahal skema
  `2026_12_05_000002_create_recipe_costing_tables.php:29-45` menyediakannya.
- `app/Models/OrderItem.php:22-33` — `quantity` di-cast `integer` (sesuai DDL
  integer) tetapi snapshot (`unit_price_snapshot`, `tax_snapshot`,
  `discount_snapshot`) dan `production_status` tanpa cast → perbandingan
  desimal vs string di PHP.
- `app/Models/Reservation.php:16-19` — `time_slot` (time) tanpa cast `datetime/H:i`;
  `deposit_status`/`status` string OK.
- Rekomendasi: lengkapi casts (perubahan model, di luar izin audit ini).

### F-21 — P3 — Unique/Code yang longgar atau hilang
- `dining_areas.code` nullable tanpa unique
  (`2026_12_05_000001_create_restaurant_foundation_tables.php:24`): dua area
  bisa berkode sama dalam satu outlet. Bandingkan `dining_tables`
  `unique(outlet_id, code)` (baris 47) dan `kitchen_stations`
  `unique(outlet_id, code)` (baris 226) yang sudah benar.
- `modifier_groups.code` nullable tanpa unique (baris 141); duplikat kode
  grup modifier per-outlet mungkin.
- `menu_combos` tanpa unique `(outlet_id, name)` (baris 172-180) — kombo
  "Paket Hemat" ganda per-outlet lolos.
- `menu_combo_items` tanpa unique `(menu_combo_id, product_id,
  product_variant_id)` (baris 182-190) — item ganda dalam satu kombo lolos.
- `order_cancellations` tanpa unique `order_id` (baris 393-402): satu order
  bisa punya N baris cancel. Mungkin disengaja (riwayat), tetapi
  `stock_restored` boolean per-baris (baris 399) rawan double-restore.
- `order_refunds` tanpa unique `(order_id, payment_id)` (baris 404-415):
  refund ganda untuk payment sama lolos di DB (harus dijaga aplikasi).
- `delivery_zones` tanpa unique `(outlet_id, name)`
  (`2026_12_06_000004_create_delivery_zones_table.php:14-24`) — zona
  "Dalam Kota" ganda per-outlet lolos.

### F-22 — P3 — `menu_availability` tanpa CHECK/waktu-valid
- File: `database/migrations/2026_12_05_000001_create_restaurant_foundation_tables.php:203-214`.
- Bukti: `day_of_week` string nullable bebas (komentar `mon..sun`), tanpa
  CHECK; `start_time`/`end_time` boleh `end < start` (lewat tengah malam tidak
  terdefinisi); tidak ada unique `(product_id, outlet_id, day_of_week,
  start_time)` sehingga slot tumpang tindih lolos.
- Rekomendasi: validasi di FormRequest/service + test overlap.

### F-23 — P3 — Enum status string bebas ( Contract implisit )
- File (contoh): `dining_tables.status` default `available` (baris 40);
  `table_sessions.status` (baris 58); `kitchen_tickets.status/priority`
  (baris 244-245); `order_fulfillments.status` (baris 382);
  `order_cancellations.stage` (baris 397); `tip_distributions` tanpa kolom
  status (hanya tanggal) — by design.
- Bukti: semua enum berupa string + komentar, tanpa CHECK. Konsisten dengan
  gaya repo lama (`orders.order_status`, `shifts.status`), jadi bukan regresi.
- Rekomendasi: pertahankan; bila ingin ketat, tambah CHECK MySQL 8.0.16+
  via migrasi baru (perhatikan SQLite tidak mendukung CHECK bernama sama).

### F-24 — P3 — `food_wastage_items` mengizinkan kedua FK null bersamaan
- File: `database/migrations/2026_12_05_000002_create_recipe_costing_tables.php:137-147`
  (`raw_material_id` nullable + `product_id` nullable, tanpa CHECK salah-satu-wajib).
- Bukti: baris sampah (kedua null) lolos DB; aplikasi harus menolak.
- Rekomendasi: validasi `required_without` di request/service.

### F-25 — P3 — `delivery_zones.fee/min_order` default 0 tidak terbedakan dari "gratis"
- File: `database/migrations/2026_12_06_000004_create_delivery_zones_table.php:18-19`.
- Bukti: kedua kolom NOT NULL default 0. Zona "belum diatur" vs "gratis"
  tampil sama (0). Model `DeliveryZone.php:17` meng-cast decimal — baca OK.
- Rekomendasi: dokumentasikan 0 = gratis; bila butuh bedakan, pakai nullable
  + default null pada migrasi baru.

---

## 4. Matriks FK / unique / index ( focusing resto )

| Tabel → kolom | FK (onDelete) | Unique | Index tambahan | Nilai |
|---|---|---|---|---|
| `dining_areas.outlet_id` | → outlets cascade | — | `(outlet_id, active)` ✓ | OK |
| `dining_tables.outlet_id / dining_area_id / code` | cascade / nullOnDelete | `(outlet_id, code)` ✓ | `(outlet_id, status)` ✓ | OK; `code` NOT NULL — generator wajib isi |
| `table_sessions.dining_table_id` | cascade | `session_number` global | `(dining_table_id, status)` ✓ | Nomor global (lihat F-10) |
| `table_merges.target/source_session_id` | cascade keduanya | — | — | Hapus session induk menghapus jejak merge (by design?) |
| `reservations.dining_table_id/customer_id/created_by` | nullOnDelete semua | `reservation_number` global | `(outlet_id, date, status)` ✓ | `customer_phone` NOT NULL (F-06) |
| `modifier_groups.outlet_id` | nullOnDelete | — | `(outlet_id, active)` ✓ | `code` longgar (F-21) |
| `modifier_options.modifier_group_id` | cascade | — | `index(group)` ✓ | OK |
| `menu_item_modifier_groups` | cascade keduanya | `(product, group)` ✓ | — | OK |
| `menu_combos.outlet_id/product_id` | nullOnDelete keduanya | — | — | `product_id` dari 000005 ✓; nama ganda lolos (F-21) |
| `menu_channel_prices` | cascade product; variant nullOnDelete | `(product, variant, channel)` | — | NULL-loophole (F-16) |
| `menu_item_stations` | cascade keduanya | `(product, station)` ✓ | — | OK |
| `kitchen_stations.outlet_id` | cascade | `(outlet_id, code)` ✓ | — | OK |
| `kitchen_tickets.order/outlet/station/session` | cascade/cascade/null/null | `ticket_number` global | `(outlet,status)`, `(station,status)`, `order_id` | Index ganda order_id (F-09) |
| `kitchen_ticket_items.ticket/order_item/product` | cascade semua | — | `index(ticket)` ✓ | `product` cascade: hapus produk gagal bila tiket ada (aman) |
| `order_item_modifiers.order_item` | cascade | — | `index(order_item)` ✓ | OK; `modifier_option_id` terinferensi ke `modifier_options` ✓ |
| `order_status_events / fulfillments / cancellations / refunds / adjustments` | cascade order; user nullOnDelete | — | index order ✓ | Refund/cancel ganda lolos DB (F-21) |
| `recipe_headers.product_id` | cascade | — | `index(product)` ✓ | Satu produk bisa N header (versi活 di `recipe_versions`) — by design |
| `recipe_versions.header` | cascade | `(header, version_number)` ✓ | — | OK |
| `recipe_items.recipe_version_id/unit_id` | nullOnDelete | — | — | Versi dihapus → item yatim versi (null) tetapi `product/raw` tetap — by design |
| `ingredient_batches.raw/outlet/po/supplier` | cascade/cascade/null/null | — | `(raw,outlet,status)`, `(outlet,expiry)` ✓ | Tanpa unique batch (F-11) |
| `ingredient_movements.raw/outlet/batch/created_by` | cascade/cascade/null/null | — | `(raw,outlet)`, `(ref_type,ref_id)` ✓ | `balance_after` nullable — rekonsiliasi di aplikasi |
| `food_wastages.outlet/recorded_by` | cascade/null | — | `(outlet, waste_date)` ✓ | OK |
| `tip_distributions.outlet/shift/user/distributed_by` | cascade/null/**cascade**/null | — | `(outlet, date)` ✓ | `user_id` cascade = F-03 |
| `waiter_calls.outlet/table/session/order/handled_by` | cascade/null/null/null/null | — | `(outlet, status)` ✓ | Semua referensi non-outlet nullOnDelete — benar |
| `delivery_zones.outlet_id` | cascade | — | `(outlet, active)` ✓ | Nama ganda lolos (F-21) |
| `orders.parent_order_id` | self nullOnDelete | — | FK-index + `index()` ganda | F-09; relasi `parent/children` di Model ✓ |
| `orders.dining_table_id/table_session_id` | nullOnDelete | — | (FK-index) | Kolom dari fondasi ✓; Model fillable+casts ✓ |
| `raw_materials.product_id` | nullOnDelete | — | (FK-index) | F-15; Model fillable+relasi ✓ |
| `raw_materials.code` | — | `(outlet_id, code)` pasca-000003 | — | F-05, F-14 |

---

## 5. Nullable vs NOT NULL yang berisiko (ringkas)

1. `reservations.customer_name/phone` NOT NULL (F-06) — paling berisiko
   untuk alur cepat kasir/QR.
2. `order_item_modifiers.group_name_snapshot/option_name_snapshot` NOT NULL
   (baris 359-360) — benar sebagai snapshot, tetapi insert harus selalu kirim
   keduanya; bila option dihapus, histori aman (snapshot string), FK null —
   desain sudah tepat, tinggal pastikan writer selalu mengisi.
3. `kitchen_ticket_items.product_name_snapshot` NOT NULL (baris 264) — sama:
   tepat untuk audit, writer wajib isi.
4. `ingredient_batches.batch_number/quantity_received/quantity_remaining/unit_cost`
   NOT NULL tanpa default — benar (batch harus eksplisit), tetapi import CSV
   harus divalidasi dulu.
5. `food_wastage_items.quantity` NOT NULL tanpa default; `unit_cost/total_cost`
   default 0 — campur aduk; pastikan service menghitung `total_cost`.
6. `delivery_zones.fee/min_order` NOT NULL default 0 (F-25).
7. `orders.guest_count` default 1 (baris 321) — untuk takeaway/delivery angka 1
   menyesatkan agregasi okupansi; pertimbangkan 0/nullable untuk non-dine-in
   (perilaku, bukan DDL darurat).

---

## 6. Rollback `down()` — hasil audit per file

| Migrasi | `down()` | Status |
|---|---|---|
| `..._create_restaurant_foundation_tables` | Urutan salah untuk `table_sessions` vs FK `orders` (F-01); `dropColumn` multi rapuh di SQLite (F-07) | **P0+P1 — perbaiki** |
| `..._create_recipe_costing_tables` | Urutan sudah benar (FK dilepas dulu); `dropColumn` rapuh di SQLite | P1 ringan |
| `..._create_ingredient_movements_table` | `dropIfExists` murni | OK |
| `..._create_tip_distributions_table` | `dropIfExists` murni | OK |
| `..._link_combo_product` | Lepas FK dalam try/catch lalu drop kolom | OK (MySQL; SQLite butuh rebuild bila ada data — minor) |
| `..._add_parent_order_id_to_orders_table` | `dropConstrainedForeignId` (tak ada di fondasi versi lama Laravel? — di sini konsisten) | OK |
| `..._create_waiter_calls_table` | `dropIfExists` murni | OK |
| `..._add_product_link_to_raw_materials` | try/catch + drop kolom | OK |
| `..._raw_material_code_per_outlet` | Balikan tanpa cek duplikat (F-05) | P1 |
| `..._create_delivery_zones_table` | `dropIfExists` murni | OK |
| `2026_10_06_000002_nullable_shift_on_cash_drawer` | Sengaja kosong | P1 terdokumentasi (F-08) |

Catatan: `down()` 10_04 (retail cleanup) merekonstruksi `kitchen_tickets`
versi LAMA (kolom `items` JSON, tanpa station/session) — bila rollback
melewati titik itu lalu maju lagi ke fondasi baru, definisi KDS bertabrakan
secara konseptual. Tidak disentuh (di luar fokus resto), tetapi dicatat agar
runbook tidak mengandalkan turun-naik lintas 10_04 ↔ 12_05.

---

## 7. Konsistensi skema vs Model (`$fillable` / `casts` / relasi)

| Model | Skema | Hasil |
|---|---|---|
| `Order` (`Order.php:228-261`) | `parent_order_id`, `dining_table_id`, `table_session_id`, `order_channel`, `service_charge_amount`, `tip_amount`, `guest_count`, `currency`, `exchange_rate` | **Cocok.** Fillable + casts + relasi `parent/children/diningTable/tableSession` lengkap. Satu catatan: `Shift` status `open` vs `active` (F-04) berada di method model, bukan fillable. |
| `OrderItem` (`OrderItem.php:14-33`) | `item_notes`, `production_status`, `*_snapshot` | Fillable lengkap; casts kurang untuk snapshot (F-20). |
| `Product` (`Product.php:152-228`) | `is_menu_item`, `menu_type`, `preparation_time`, `is_sold_out`, `is_combo` | Fillable lengkap; casts hilang untuk kelimanya (F-20). |
| `RawMaterial` (`RawMaterial.php:16-30`) | `product_id`, `category`, `is_semi_finished`, `valuation_method`, `track_batch`, `track_expiry`, `allow_negative`, `deleted_at` (via 000030) | **Cocok.** SoftDeletes model ↔ `softDeletes()` migrasi 000030 ✓. |
| `MenuCombo` (`MenuCombo.php:11`) | `product_id` (000005) | Cocok (`outlet_id, product_id, name, description, combo_price, active`). |
| `RecipeHeader/Version/Item`, `IngredientBatch/Movement`, `FoodWastage(+Item)`, `InventoryLocation` | Kolom 000002/000003 | Fillable cocok; `RecipeVersion` casts kurang (F-20). |
| `TipDistribution` | Kolom 000004 | Fillable cocok (`shift_id`, `distributed_by` ada). |
| `WaiterCall` | Kolom 000001 (12-06) | Fillable cocok. |
| `DeliveryZone` | Kolom 000004 (12-06) | Fillable + casts cocok. |
| `DiningArea/DiningTable/TableSession/Reservation(+Guest)/WaitingList/TableMerge/TableStatusEvent/Modifier*/Menu*/Kitchen*` | Kolom fondasi | Fillable cocok (spot-check semua ada). |
| `KitchenTicketItem` | `completed_quantity`, `status` | Fillable cocok; tidak ada `product_variant_id` di item tiket — varian hanya jejak via `order_item_id` (by design, catat). |

---

## 8. Daftar aksi yang disarankan (urut prioritas, tanpa mengubah kode di audit ini)

1. (P0) Perbaiki urutan `down()` fondasi (F-01) — migrasi baru korektif atau
   revisi sebelum rilis bila belum masuk produksi.
2. (P1) Ubah `tip_distributions.user_id` ke `nullOnDelete`/restrict (F-03)
   + backfill kebijakan hapus-user (soft-delete).
3. (P1) Samakan kontrak `shifts.status` (F-04).
4. (P1) Amankan `down()` code-unik (F-05) + dokumentasikan irreversible point
   cash-drawer (F-08).
5. (P1) Putuskan `reservations.customer_phone` nullable atau wajib (F-06).
6. (P2) Tambah unique batch (F-11); selesaikan kontrak qty desimal (F-12);
   samakan default `order_type` lintas driver (F-13); perbaiki pola
   `count()`-group-by (F-14); guard siklus sub-recipe (F-15); kebijakan harga
   channel NULL (F-16); tipe `payment_method` kas (F-17); lengkapi casts
   (F-20).
7. (P3) Unique tambahan (F-21), validasi availability/waktu (F-22), CHECK
   stage bila diinginkan (F-23), validasi wastage salah-satu-FK (F-24),
   dokumentasi fee=0 (F-25).

---

## 9. Lampiran: perintah verifikasi (baca saja, tidak dijalankan di sini)

```bash
# Struktur
php artisan migrate:status | grep -E "12_05|12_06"
php artisan db:table orders --columns 2>/dev/null || php artisan tinker --execute="var_dump(Schema::getColumnListing('orders'));"
# Duplikat code bahan antar outlet (harus 0 sebelum/sesudah 000003)
# SELECT code, COUNT(DISTINCT outlet_id) c FROM raw_materials GROUP BY code HAVING c>1;
# Batch ganda
# SELECT raw_material_id, outlet_id, batch_number, COUNT(*) FROM ingredient_batches GROUP BY 1,2,3 HAVING COUNT(*)>1;
# Shift aktif yang tak ketemu aplikasi
# SELECT * FROM shifts WHERE status='active' LIMIT 5;
```

Audit selesai. File ini satu-satunya artefak tulis; seluruh temuan
menunjuk ke `file:baris` agar bisa diverifikasi tanpa mempercayai ringkasan.
