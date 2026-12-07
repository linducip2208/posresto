# UI Audit — Halaman Resto `/app/*` + QR + Settings

Tanggal: 2026-12-06 · Repo: `D:\project laravel\posresto` · Cakupan: `resources/views/app/pages/{floor-plan, floor-editor, waiter, waiter-session, waiter-pin, kitchen-display, reservations, menu-modifiers, recipes, resto-reports, ingredient-batches, food-wastage, delivery-orders, settings-general}` + `app/partials/nav.blade.php` + `app/partials/mobile-nav.blade.php` + `qr/menu.blade.php` + `qr/success.blade.php`.

Metode: baca statis tiap Blade + silang ke `routes/web.php` (grup `Route::prefix('/app/resto')`, L615–664; QR L691–695; catch-all `RetailPageController@show` L671) dan `bootstrap/app.php` L42 (CSRF except `qr/*`). Tidak ada kode diubah.

Legenda tingkat: **Kritikal** = fungsi utama mati/rusak · **Tinggi** = alur rusak pada kondisi nyata · **Sedang** = UX/validasi/konfirmasi kurang · **Rendah** = kosmetik/a11y/minor.

Ringkasan eksekutif: QR self-order rusak total (2 fetch salah alamat → 405/404), 3 form punya aksi mati pada kondisi kosong (`recipes recalc` tanpa versi, `transfer` tanpa meja tersedia, `merge` dengan 1 sesi), `resto-reports` satu-satunya halaman resto tanpa blok error/sukses, nav mobile kehilangan 5 link resto, dan 6 aksi destruktif tanpa `confirm()`.

---

## 1. `floor-plan.blade.php` — `/app/floor-plan`

Form/aksi (semua aksi valid, terdaftar di `web.php` L622–631):
- Buka sesi `POST /app/resto/sessions/open` (L47) — OK.
- Tutup sesi `POST /app/resto/sessions/{id}/close` (L45) — OK.
- Pindah `POST .../transfer` (L76), Gabung `POST .../merge` (L82) — OK.
- Panggilan `POST /app/resto/calls/{id}` action=ack/done (L110–111) — OK (`calls.update`, L622).

Validasi/error: OK — `session(success|error)` + `$errors->any()` (L18–20).

Empty state: OK untuk sesi open (L91) — tapi:
- **F-01 [Sedang]** `floor-plan.blade.php:29` — `@foreach($areas as $area)` tanpa `@empty`. Outlet tanpa area → halaman hanya KPI + tabel "Sesi open" kosong, tanpa pesan "belum ada area/meja". Bukti: tidak ada `@forelse/@empty` di blok area (bandingkan L68 `@forelse($openSessions...)` yang benar).

Tombol mati/dead-link:
- **F-02 [Tinggi]** `floor-plan.blade.php:76-81` — form Pindah selalu dirender per sesi open; `<select required>` diisi dari `$tables->where('status','available')`. Jika tidak ada meja available → `<select>` kosong + `required` → tombol "Pindah" tidak pernah bisa submit (browser блокир "Please select an item") tanpa penjelasan. Kondisi nyata: resto penuh.
- **F-03 [Tinggi]** `floor-plan.blade.php:82-85` — form Gabung: `<select>` diisi `$openSessions->where('id','!=',$s->id)`. Jika hanya 1 sesi open → select kosong + `required` → tombol "Gabung" mati total dengan pesan browser generik. Kondisi nyata: 1 sesi open (sangat umum).
- **F-04 [Rendah]** `floor-plan.blade.php:45` vs L86 — inkonsistensi: "Gabung" pakai `onclick="return confirm('Gabung sesi?')"` tapi "Tutup sesi" (L45), "Pindah" (L80), "Terima/Selesai" panggilan (L110–111) tanpa konfirmasi. Tutup sesi = destruktif (menutup tagihan meja) tanpa confirm.

Responsivitas: OK — KPI `col-6 col-xl-3` (L23–26), meja `col-6 col-md-4 col-xl-3` (L35), tabel memakai `.table-responsive` (L65). Catatan minor: form transfer+merge `d-inline-flex` di `<td>` tabel 6 kolom bisa meluap di 360px (tidak ada `flex-wrap`).

A11y minor: input `guest_count` (L49) hanya punya `title`, tanpa `<label>` — pembaca layar lemah.

## 2. `floor-editor.blade.php` — `/app/floor-editor`

Form: `POST /app/resto/tables/positions` (L22) + `@csrf` — valid (`tables.positions`, `web.php:623`). Hidden input dibangun JS saat submit (L43–51). Breadcrumb `/app/floor-plan` (L10) valid; halaman terdaftar di `RetailPageController` (`floor-editor`, cek `RetailPageController.php:115,260`).

Validasi/error: **parsial** — ada `session('success')` + `$errors` (L19–20) tapi tidak ada `session('error')` (semua halaman resto lain punya; bandingkan `floor-plan` L19).

Empty state:
- **E-01 [Sedang]** `floor-editor.blade.php:24-28` — jika `$tables` kosong, canvas hanya kotak dashed kosong tanpa pesan "belum ada meja — tambah di master meja dulu". Tombol "Simpan posisi" (L30) tetap aktif dan POST tabel kosong.

Tombol mati: tidak ada link mati. Drag memakai Pointer Events + `touch-action:none` (L24, L39–41) — OK untuk sentuh.

Responsivitas:
- **E-02 [Sedang]** `floor-editor.blade.php:24` — canvas `height:480px`, koordinat JS clamp `x max 940` (L40) vs render clamp `min(pos_x,900)` (L26), `overflow:hidden`. Di layar 360px meja terpotong/tidak terjangkau (tidak ada scroll/zoom, tidak ada skala responsif). Fungsional di desktop, sulit dipakai dari HP.

Konfirmasi destruktif: tidak ada aksi destruktif di halaman ini — OK. Namun tidak ada tombol "kembali tanpa simpan"/reset —导航 hanya via breadcrumb.

## 3. `waiter.blade.php` — `/app/waiter`

Form/aksi (valid, `web.php` L616–620, L628):
- Buka sesi `POST /app/resto/sessions/open` + `via=waiter` + opsional `waiter_pin` (L47–55) — OK.
- Kartu sesi → link `/app/resto/waiter/sessions/{id}` (L35) — OK (`waiter.session`, L619; prefix `/app/resto` + `get('/waiter/sessions/{id}')`).
- Set PIN `POST /app/resto/waiter/pin/set` (L68) — OK.
- Link "floor plan" di alert panggilan (L23) → `/app/floor-plan` — OK.

Validasi/error: OK — success/error/`$errors` (L18–20). PIN salah dari `unlockWaiterPin` tampil di sini/global — OK.

Empty state:
- **W-01 [Sedang]** `waiter.blade.php:26` — `@foreach($areas as $area)` tanpa `@empty` (sama seperti F-01). Outlet tanpa area → hanya judul + statistik + (mungkin) kartu PIN, tanpa panduan.

Tombol mati:
- Tidak ada select kosong seperti floor-plan (tidak ada transfer/merge di sini) — OK.
- **W-02 [Rendah]** `waiter.blade.php:70` — select outlet `required` + `@foreach($outlets...)`; jika `$outlets` kosong (dan `$canManagePin` true) → select kosong required → tombol "Simpan" mati. Edge case jarang, tapi pola sama dengan F-02/F-03.

Responsivitas: OK — grid `col-6 col-md-4 col-xl-3` (L33), form buka `flex-column` + `d-flex gap-1` (L47–53) muat di kartu sempit.

Konfirmasi: tidak ada aksi destruktif — OK.

Catatan: status gembok `🔒` (L39) hanya indikator; proteksi PIN ditegakkan server (`waiter-pin` gate) — benar.

## 4. `waiter-session.blade.php` — `/app/resto/waiter/sessions/{id}`

Form/aksi (valid, `web.php` L629, L637–638, L620):
- Tutup sesi (L18), ubah qty `PATCH /app/resto/order-items/{id}` (L40), batal item `DELETE` (L41), tambah item `POST /app/resto/waiter/sessions/{id}/items` (L58) — semua OK + `@csrf` (+`@method`).

Validasi/error: OK (L22–24).

Empty state: OK — "Belum ada order. Tambahkan dari menu." (L49); daftar modifier dirender per menu (L64–77).

Tombol mati:
- **WS-01 [Rendah]** `waiter-session.blade.php:59` — jika `$menu` kosong, `<select required>` hanya berisi "— pilih —" → tombol "Kirim ke dapur" tidak bisa submit tanpa penjelasan (tanpa empty state "menu kosong").
- **WS-02 [Sedang]** `waiter-session.blade.php:68-74` — grup modifier `required` hanya diberi label "(wajib)" (L69) tanpa validasi client-side; checkbox dibiarkan kosong. Jika server menolak, user baru tahu lewat `$errors`. Tidak memblokir, tapi label "wajib" tanpa enforcement menyesatkan.

Responsivitas: OK — dua kolom `col-xl-6` (L27, L54) menumpuk di mobile; tidak ada tabel lebar (list, bukan `<table>`).

Konfirmasi destruktif: OK — "Tutup sesi" confirm (L18), "batal" item confirm (L41). Ubah Qty tanpa confirm — wajar (non-destruktif).

## 5. `waiter-pin.blade.php` — PIN waiter

Form: `POST /app/resto/waiter/pin` + `session_id` hidden + `pin` (L23–26) — valid (`waiter.pin`, `web.php:617`, throttle). Breadcrumb ke `/app/waiter` (L10) — valid (rute eksplisit L667; catatan: link ini dari halaman PIN-gated — jika sesi belum unlock, klik kembali bisa loop ke PIN lagi; perilaku server, bukan bug view).

Validasi/error: OK — `$errors` (L19). Tidak ada `session('success')` — wajar (halaman lock). Tidak ada `session('error')` — flash error non-validasi (mis. sesi kedaluwarsa) tidak tampil di sini; cek controller bila perlu.

Empty state: N/A (form tunggal). Responsivitas: OK — `col-md-5` terpusat (L21). Konfirmasi: N/A.

Minor: `maxlength=8` tanpa `minlength` client-side (L25) — PIN <4 digit tetap di-POST lalu ditolak server. Tambahan `minlength="4"` menyelaraskan dengan `waiter.blade.php:70`.

## 6. `kitchen-display.blade.php` — `/app/kitchen-display`

Form/aksi (valid, `web.php` L632–635):
- Filter GET `station_id`/`status` auto-submit (L18–29) — OK.
- Tambah stasiun (L40), tambah printer (L49), advance/recall/batal tiket (L85–90) — semua OK + `@csrf`.

Validasi/error: OK (L33–35). Catatan: `<meta http-equiv="refresh" content="60">` (L5) bisa membuang isi form tambah stasiun/printer yang sedang diketik tiap 60 detik — **K-01 [Sedang]**.

Empty state: OK — "Tidak ada tiket pada filter ini." (L96).

Tombol mati: tidak ada (tombol aksi dirender kondisional per status; tidak ada select-required-kosong).

Responsivitas: OK — KPI `col-6 col-xl-3` (L60–63), tiket `col-md-6 col-xl-4` (L68), tombol `d-flex flex-wrap gap-1` (L84).

Konfirmasi destruktif — parsial:
- **K-02 [Sedang]** `kitchen-display.blade.php:90` — "Batal" punya confirm, tapi "Recall" (L89, `POST .../recall`) tanpa confirm padahal mengembalikan tiket served → aktif (mengubah status bayar/saji). "Terima/Masak/Siap/Sajikan" tanpa confirm — wajar (maju, non-destruktif).

## 7. `reservations.blade.php` — `/app/reservations`

Form/aksi (valid, `web.php` L639–643):
- Filter tanggal GET (L26), Duduki/Batal (L39–40), tambah reservasi (L79), tambah antrean (L98), panggil antrean (L61), duduki antrean + pilih meja (L62–64) — semua OK.

Validasi/error: OK (L18–20).

Empty state: OK — "Belum ada reservasi tanggal ini." (L44), "Waiting list kosong." (L68).

Tombol mati:
- **R-01 [Rendah]** `reservations.blade.php:62-64` — form "Duduki" antrean: select `dining_table_id` diisi `@foreach($tables...)` tanpa opsi fallback; jika `$tables` kosong → select kosong required → tombol mati. Edge case.

Responsivitas: OK — `col-xl-8`/`col-xl-4` (L23, L75) menumpuk di mobile; tabel dalam `.table-responsive` (L28, L52).

Konfirmasi destruktif:
- **R-02 [Sedang]** `reservations.blade.php:40` — "Batal" reservasi (`status=cancelled`) tanpa `confirm()`. Satu klik salah menghapus booking + (potensi) deposit flow. Bandingkan halaman ini tidak punya aksi hapus lain; konsisten dengan pola "Batal" tanpa confirm di `floor-plan` calls — standar halaman ini sebaiknya confirm untuk yang `cancelled`.

## 8. `menu-modifiers.blade.php` — `/app/menu-modifiers`

Form/aksi (valid, `web.php` L644–656):
- Tambah opsi (L36), pasang ke menu (L42), grup baru (L55), tambah/buat kombo + hapus item kombo (L72–87), impor CSV (L94), template (L93 → `GET /app/resto/menu/template`, ada di L648), sold-out toggle (L110), channel-price simpan/hapus (L117, L128), availability tambah/hapus (L136, L147) — semua OK.

Validasi/error: OK (L18–20). Impor memakai `enctype="multipart/form-data"` (L94) — benar.

Empty state — parsial:
- Kombo (L81–82), channel-price (L129), availability (L148): OK.
- **M-01 [Sedang]** `menu-modifiers.blade.php:24,30,107` — tiga `@foreach` tanpa `@empty`: daftar grup (L24), opsi per grup (L30 — grup baru tanpa opsi → tabel header saja), dan tabel stok menu (L107 — jika `$products` kosong, tabel kosong tanpa pesan). Grup kosong tidak menjelaskan "tambah opsi di bawah".

Tombol mati: tidak ada select-required-kosong yang fatal (semua select punya opsi placeholder; jika `$products` kosong, `required` memblokir dengan pesan browser — dapat diterima, tapi tanpa empty state di L107 user bingung kenapa select kosong).

Responsivitas: OK — `col-xl-7`/`col-xl-5` (L23, L51), `col-xl-4` ×3 (L103–133), tabel dalam `.table-responsive`. Form `d-flex gap-2` (L36, L42, L94) bisa sempit di 360px (input + tombol sebaris) — minor, masih usable.

Konfirmasi destruktif:
- **M-02 [Sedang]** `menu-modifiers.blade.php:72,128,147` — tiga hapus (`combos.items DELETE` "×", `channel-prices DELETE` "×", `availability DELETE` "×") tanpa `confirm()` dan berupa tombol "×" kecil yang mudah keklik. Terutama hapus item kombo (L72) di dalam `<li>` menu.

## 9. `recipes.blade.php` — `/app/recipes`

Form/aksi:
- Hitung ulang (L41), aktifkan draft (L42), resep baru (L55), tambah bahan (L66) — rute ada (`web.php` L660–663). Namun:
- **RC-01 [Tinggi]** `recipes.blade.php:41` — `action="/app/resto/recipes/{{ $v?->id }}/recalc"`. Bila versi tidak ada (`$v` null — header tanpa versi), URL menjadi `/app/resto/recipes//recalc` (segmen kosong → 404). Tombol memang `disabled` (`{{ $v ? '' : 'disabled' }}`), tapi form dengan action rusak tetap dirender di HTML; submit via Enter/keyboard/JS tetap bisa menembak URL mati. Perbaikan view: jangan render form sama sekali bila `$v` null.

Validasi/error: OK (L18–20).

Empty state: OK — tabel `@forelse` (L45–46), select draft/version memakai placeholder "—" (L67).

Responsivitas: OK — `col-xl-5`/`col-xl-7` (L53, L64), tabel dalam `.table-responsive` (L24).

Konfirmasi: tidak ada aksi hapus — OK. "Aktifkan" tanpa confirm — wajar (reversibel via versi).

Hitungan margin (L35–36) dijaga dari pembagi nol (`selling_price > 0 && cost > 0`) — OK.

## 10. `resto-reports.blade.php` — `/app/resto-reports`

Form: filter GET `from`/`to` (L17–21) — OK; bagi tip `POST /app/resto/tips/distribute` + hidden `outlet_id` (L78–79) — valid (`tips.distribute`, `web.php:621`).

Validasi/error:
- **RP-01 [Tinggi]** `resto-reports.blade.php:1-24` — satu-satunya halaman resto tanpa blok `session('success')`, `session('error')`, maupun `$errors`. Hasil "Catat pembagian" (sukses/gagal validasi nominal) tidak pernah terlihat di halaman ini. Bukti: grep `session(` di file ini nihil (bandingkan `recipes` L18–20 yang lengkap).

Empty state — OK dengan satu cacat markup:
- Channel/jam/pelayan/menu/tip semua `@forelse/@empty` (L37, L40, L43, L48, L91) — OK.
- **RP-02 [Rendah]** `resto-reports.blade.php:59` — baris `@empty` dapur hanya `<tr><td class="text-muted">—</td></tr>`: 1 `<td>` untuk tabel 2 kolom (tanpa `colspan`), merusak alignment saat data kosong.

Tombol mati: tidak ada.

Responsivitas:
- KPI `col-6 col-xl-2` ×6 (L26–31) → 2 kolom di HP (3 baris) — sempit tapi terbaca; nilai `Rp ...` bisa wrap — dapat diterima.
- **RP-03 [Rendah]** — filter tanggal di `.page-actions` (L16–22) tanpa label; di mobile menumpuk vertikal (form `d-inline-flex` + input date lebar penuh) — usable, minor.

Konfirmasi: tidak ada aksi destruktif — OK.

## 11. `ingredient-batches.blade.php` — `/app/ingredient-batches`

Form/aksi (valid, `web.php` L657–658):
- Terima bahan `POST /app/resto/batches` (L44), transfer antar outlet `POST /app/resto/materials/transfer` (L59) — OK.

Validasi/error: OK (L18–20).

Empty state: OK — "Belum ada batch." (L37). Transfer tidak punya daftar transfer (hanya form) — bukan bug, tapi user tidak melihat riwayat transfer di halaman ini.

Tombol mati: tidak ada (select punya placeholder "—").

Responsivitas: OK — `col-xl-8`/`col-xl-4` (L23, L42).

Konfirmasi: tidak ada aksi hapus — OK.

Minor: badge expiry `diffInDays(now())` (L33) memakai `now()` di view — benar fungsional; status badge memakai raw `$b->status` (L34) tanpa `ucfirst` (inkonsisten dengan halaman lain — kosmetik).

## 12. `food-wastage.blade.php` — `/app/food-wastage`

Form: `POST /app/resto/wastage` (L39) — valid (`wastage.store`, `web.php:659`).

Validasi/error: OK (L18–20).

Empty state: OK — "Belum ada catatan waste." (L33).

Tombol mati: tidak ada.

Responsivitas: OK — `col-xl-7`/`col-xl-5` (L23, L37).

Konfirmasi: tidak ada aksi hapus — OK (catatan waste tidak bisa dihapus/diedit dari UI — keputusan produk; pastikan disengaja karena salah catat tidak bisa dikoreksi kasir).

## 13. `delivery-orders.blade.php` — `/app/delivery-orders`

Form/aksi (valid, `web.php` L624–627):
- Filter status GET (L17–24), assign kurir (L51), maju status (L55), tambah zona (L67), hapus zona `DELETE` (L75) — semua OK.

Validasi/error: OK (L28–30).

Empty state: OK — "Tidak ada pengiriman." (L60), "Belum ada zona (pakai ongkir flat)." (L76).

Tombol mati: tidak ada (select kurir punya placeholder "Kurir...").

Responsivitas:
- **D-01 [Sedang]** `delivery-orders.blade.php:33-35` — KPI memakai `col-4` tanpa breakpoint (`col-6`/`col-md-*`). Di 360px tiga kartu KPI berdempetan (label "Menunggu/Di jalan/Terkirim" + angka) — sempit. Bandingkan semua halaman resto lain memakai `col-6 col-xl-*`. Usulan: `col-6 col-md-4` atau tumpuk vertikal.

Konfirmasi destruktif:
- **D-02 [Sedang]** `delivery-orders.blade.php:75` — hapus zona tarif ("×", `DELETE /app/resto/zones/{id}`) tanpa `confirm()`. Zona yang masih dipakai order aktif bisa terhapus satu klik (cek server-side tidak terlihat dari view).

## 14. `settings-general.blade.php` — `/app/settings-general`

Form: `POST {{ route('tillora.settings.update') }}` + `@method('PUT')` (L47–48) — valid (`tillora.settings.update`, `web.php:686`).

Validasi/error — parsial baik:
- Field `app_name` (L51–52) dan `serial_tracking_default` (L56–61) memakai `@error ... is-invalid` + pesan per-field — pola terbaik di repo ini.
- **S-01 [Sedang]** `settings-general.blade.php:20-22` — banner global hanya menampilkan `$errors->first()`. Jika 2+ field gagal, user hanya melihat 1 error. Inkonsisten dengan halaman resto (`@foreach($errors->all())`). Lebih penting: tiga field angka (L64–66) tidak punya `@error`/pesan per-field, jadi error `tax_percent`/`service_charge_percent`/`delivery_flat_fee` hanya muncul sebagai 1 baris generik di banner.
- **S-02 [Rendah]** `settings-general.blade.php:64-66` — `tax_percent`, `service_charge_percent`, `delivery_flat_fee` tanpa pesan `@error` dan tanpa `required`/`max` client-side yang selaras (hanya `min/max/step` HTML). Kosong = `null` → perilaku tergantung server (nol vs null).

Empty state: N/A (panel "Nilai saat ini" selalu terisi dari DB; `logoUrl` kondisional L29 — OK).

Tombol mati/dead-link:
- Breadcrumb "Admin" → `/app/stores-list` (L9) — halaman ada di nav (`nav.blade.php:472`). OK.
- Tidak ada link mati di halaman ini.

Responsivitas:
- **S-03 [Sedang]** `settings-general.blade.php:63-67` — tiga field pajak/SC/ongkir memakai `col-4` ×3 tanpa breakpoint (`col-12 col-md-4`). Di 360px tiga input angka berdampingan ≈110px/kolom — sulit disentuh. Pola yang benar: `col-12 col-md-4` (seperti form reservasi `col-7/col-5`, `col-6/col-6` yang menumpuk wajar).

Konfirmasi: tidak ada aksi destruktif — OK.

## 15. Navigasi desktop — `app/partials/nav.blade.php`

Cakupan resto lengkap di menu "Resto" (L18–73): floor-plan (L23), kitchen (L27), waiter (L31), reservations (L35), delivery (L39), modifiers (L46), recipes (L50), resto-reports (L54), ingredient-batches (L58), food-wastage (L62), bahan baku (L66). Semua href valid dan cocok dengan `RetailPageController` mapping.

Temuan:
- **N-01 [Sedang]** `nav.blade.php:524-526` — item "Master Data" duplikat: `<a href="/app/master/categories">` dirender untuk `brand-manage|view-website|view-sistem`, padahal link Kategori/Brand/Satuan/Pembayaran sudah ada di menu Catalog (L224–239) dan Admin (L487–502). Satu menu ganda membingungkan + label generik menunjuk ke satu sub-halaman.
- **N-02 [Rendah]** — tidak ada link ke `/app/floor-editor` di nav manapun (hanya dari tombol "Editor denah" di `floor-plan.blade.php:30`). Disengaja (editor = sub-aksi), tapi editor tidak terdaftar di permission map desktop? `RetailPageController.php:115` memetakan `floor-editor => $t` — OK, hanya observasi.
- Ikon `hasAnyPermission` guard (L16, L45) konsisten — OK.

## 16. Navigasi mobile — `app/partials/mobile-nav.blade.php`

Temuan utama — menu Resto mobile tidak paritas dengan desktop:
- **M-01 [Tinggi]** `mobile-nav.blade.php:53-62` — seksi Resto mobile hanya berisi: floor-plan (L55), waiter (L56), kitchen-display (L57), reservations (L58), modifiers (L60), recipes (L61). Hilang vs desktop (`nav.blade.php:39-66`): **delivery-orders, resto-reports, ingredient-batches, food-wastage, bahan baku (raw-materials)**. Pengguna HP (kasir/waiter — persona utama resto!) tidak bisa mencapai Delivery, Laporan resto, Batch bahan, dan Food waste tanpa mengetik URL manual.
- **M-02 [Sedang]** `mobile-nav.blade.php:20-24` — pemilih outlet mobile: setiap item `<a href="/app">` (L22) — tidak mengganti outlet, hanya kembali ke dashboard. Dead-link fungsional (tampak seperti switcher, tidak melakukan apa-apa). Bandingkan tidak ada handler JS/store-switch route.
- Paritas lain OK: Dashboard (L36–40), POS (L76–83), Sales, Catalog, Purchasing, People, Reports, Marketing, Website, Tools, Admin — semua tautan cocok dengan desktop.

## 17. QR publik — `qr/menu.blade.php` (`GET /qr/{outlet}/{table?}`)

Fungsi JS vs rute (`web.php:691-695`):
- Rute POST yang ada: `/qr/{outlet}/order` (L692, `QrMenuController@order`), `/qr/{outlet}/call` (L693, `RestaurantController@callQr`). CSRF exempt `qr/*` (`bootstrap/app.php:42`) — OK.
- **Q-01 [Kritikal]** `qr/menu.blade.php:75` — `fetch('', {method:'POST', ...})` mem-POST ke URL halaman saat ini (`/qr/{outlet}` atau `/qr/{outlet}/{table}`), padahal tidak ada rute POST untuk URL tersebut — rute order adalah `/qr/{outlet}/order`. Hasil: **tombol "Pesan" selalu gagal (405 Method Not Allowed / 404)**. Bukti silang: `web.php:691-692` hanya mendefinisikan `GET /qr/{outlet}/{table?}` dan `POST /qr/{outlet}/order`; tidak ada `POST /qr/{outlet}/{table?}`.
- **Q-02 [Kritikal]** `qr/menu.blade.php:59` — `fetch('call', ...)` relatif: dari `/qr/ABC` menjadi `/qr/call` (salah — rute butuh `/qr/ABC/call`); dari `/qr/ABC/T5` menjadi `/qr/ABC/call` (kebetulan benar hanya bila ada kode meja di URL). Akibat: tombol "Panggil pelayan / Minta bill" rusak bila QR tanpa segmen meja. Keduanya harus URL absolut memakai kode outlet.
- **Q-03 [Sedang]** `qr/menu.blade.php:57` — total footer hanya `qty × selling_price`; `price_delta` modifier diabaikan. Total tampil ("Pesan (n) • Rp t") lebih kecil dari yang ditagih bila topping berbayar dipilih — selisih membingungkan pelanggan (total final dihitung server dengan benar).
- Validasi/error: hanya `alert()` (L61–62, L74, L77–78). Error validasi server (`422` mis. item habis) ditampilkan via `j.message` — OK seadanya untuk halaman publik tanpa sesi. Tidak ada blok error inline — dapat diterima untuk QR, tapi pesan sukses/gagal bergantung penuh pada `alert()` yang diblokir di sebagian WebView.
- Empty state: **Q-04 [Sedang]** — bila `$items` kosong, `<main>` kosong melompong; footer "Pesan (0)" tetap aktif (klik → alert "Pilih menu dulu" — ditangani L74, jadi bukan mati total, tapi tanpa pesan "Menu belum tersedia").
- Responsivitas: OK — `max-width:640px`, kartu penuh, tombol qty 32px, footer fixed dengan `padding-bottom:120px` pada main (L11). Minor: tombol ± 32px di bawah rekomendasi sentuh 44px; input qty `readonly` (L42) — benar (mencegah ketik bebas, max 20 di `ch()`, L56).
- Catatan verifikasi: `table_code` dikirim dari `{{ $table?->code }}` (L59, L75) — bila QR tanpa meja, mengirim `''`; controller mentolerir (`nullable`, `QrMenuController.php:53,65-71`) — OK.

## 18. QR sukses — `qr/success.blade.php` (`GET /qr/{outlet}/sukses/{order}`)

- Polling `GET /qr/{outlet}/status/{order}` (L21) — rute ada (`web.php:695`). Interval 10s lalu 15s (L27–31), berhenti saat `kitchen_ready` — OK.
- Link "Pesan lagi" → `/qr/{outlet->code}` (L16) — valid.
- **QS-01 [Rendah]** — tidak ada state error/gagal: bila `fetch` gagal terus (offline), halaman diam di "menyiapkan..." selamanya dengan retry sunyi (L29). Tanpa tombol refresh manual atau pesan "gagal memuat status". Terima kasih/akun: tidak ada aksi destruktif — OK.
- Responsivitas: OK — kartu `max-width:420px` terpusat (L7).

---

## Daftar temuan ringkas (urut tingkat)

| ID | File:baris | Tingkat | Ringkasan |
|----|-----------|---------|-----------|
| Q-01 | `qr/menu.blade.php:75` | Kritikal | `fetch('')` POST ke URL halaman, bukan `/qr/{outlet}/order` → tombol Pesan gagal total |
| Q-02 | `qr/menu.blade.php:59` | Kritikal | `fetch('call')` relatif → `/qr/call` (404) bila URL tanpa kode meja |
| F-02 | `floor-plan.blade.php:76-81` | Tinggi | Select Pindah kosong saat resto penuh → tombol mati |
| F-03 | `floor-plan.blade.php:82-85` | Tinggi | Select Gabung kosong saat 1 sesi → tombol mati |
| RC-01 | `recipes.blade.php:41` | Tinggi | Action `/recipes//recalc` rusak saat header tanpa versi |
| RP-01 | `resto-reports.blade.php:1-24` | Tinggi | Tanpa blok success/error/`$errors` — hasil "Bagi tip" tak terlihat |
| M-01 (nav) | `mobile-nav.blade.php:53-62` | Tinggi | Resto mobile kehilangan delivery, laporan, batch, waste, bahan baku |
| F-01 | `floor-plan.blade.php:29` | Sedang | `@foreach($areas)` tanpa empty state |
| W-01 | `waiter.blade.php:26` | Sedang | Sama — area kosong tanpa pesan |
| E-01 | `floor-editor.blade.php:24-28` | Sedang | Canvas kosong tanpa panduan saat belum ada meja |
| E-02 | `floor-editor.blade.php:24,40` | Sedang | Clamp 940/900px + overflow hidden → tak usable di HP |
| K-01 | `kitchen-display.blade.php:5` | Sedang | Auto-refresh 60s membuang ketikan form stasiun/printer |
| K-02 | `kitchen-display.blade.php:89` | Sedang | Recall tanpa confirm |
| R-02 | `reservations.blade.php:40` | Sedang | Batal reservasi tanpa confirm |
| M-02 (mod) | `menu-modifiers.blade.php:72,128,147` | Sedang | 3 tombol hapus "×" tanpa confirm |
| M-01 (mod) | `menu-modifiers.blade.php:24,30,107` | Sedang | Grup/opsi/produk tanpa empty state |
| Q-03 | `qr/menu.blade.php:57` | Sedang | Total footer abaikan price_delta modifier |
| Q-04 | `qr/menu.blade.php:28-45` | Sedang | Menu kosong → main kosong tanpa pesan |
| D-01 | `delivery-orders.blade.php:33-35` | Sedang | KPI `col-4` tanpa breakpoint → berdesakan di HP |
| D-02 | `delivery-orders.blade.php:75` | Sedang | Hapus zona tanpa confirm |
| S-01 | `settings-general.blade.php:20-22,64-66` | Sedang | Banner hanya first error; 3 field angka tanpa pesan per-field |
| S-03 | `settings-general.blade.php:63-67` | Sedang | `col-4`×3 tanpa breakpoint → input pajak sempit di HP |
| M-02 (nav) | `mobile-nav.blade.php:20-24` | Sedang | Switcher outlet semua `href="/app"` — tidak mengganti apa-apa |
| N-01 | `nav.blade.php:524-526` | Sedang | Item "Master Data" duplikat |
| F-04 | `floor-plan.blade.php:45` | Rendah | Tutup sesi tanpa confirm (inkonsisten dgn Gabung/Batal tiket) |
| WS-02 | `waiter-session.blade.php:68-74` | Sedang | Modifier "(wajib)" tanpa enforcement client-side |
| WS-01 | `waiter-session.blade.php:59` | Rendah | Menu kosong → select required tanpa pesan |
| R-01 | `reservations.blade.php:62-64` | Rendah | Duduki antrean: select meja bisa kosong |
| W-02 | `waiter.blade.php:70` | Rendah | Select outlet PIN bisa kosong |
| RP-02 | `resto-reports.blade.php:59` | Rendah | Baris empty dapur 1 `<td>` untuk 2 kolom |
| RP-03 | `resto-reports.blade.php:16-22` | Rendah | Filter tanggal tanpa label |
| QS-01 | `qr/success.blade.php:17-32` | Rendah | Polling gagal sunyi tanpa pesan/tombol refresh |
| S-02 | `settings-general.blade.php:64-66` | Rendah | Field angka tanpa `required`/pesan selaras |

Yang sudah baik (tidak perlu tindakan): semua `action` form `/app/resto/*` cocok dengan rute `web.php:617-663` + `@csrf` lengkap; pola `@forelse/@empty` di kitchen, reservasi, delivery, batch, waste, laporan (kecuali RP-02); grid responsif `col-6/col-md-*/col-xl-*` di semua halaman resto kecuali D-01/S-03; `@method('PATCH'/'DELETE'/'PUT')` benar di waiter-session, modifiers, settings; `enctype` impor CSV benar; badge/status konsisten (`ucfirst`, warna per status).
