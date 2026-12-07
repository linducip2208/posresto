# FLUTTER COMPATIBILITY — POS Resto v2.29

**Status: UNVERIFIED di mesin ini** — repo `posrestoflutter` (https://github.com/linducip2208/posrestoflutter) tidak tersedia lokal, sehingga `flutter analyze`/test/APK belum dapat dijalankan. Kontrak di bawah adalah acuan kompatibilitas; tidak ada perubahan breaking di v2.29 (hanya tambah rute web `GET /app/resto/kitchen/ping` — bukan API).

## 1. Kontrak API v1 (stabil, aditif)

- Basis: `https://domain-anda/api/v1` (Sanctum bearer token).
- Auth: `POST /login` → token; semua endpoint butuh token + outlet milik user (`outlet_id` atau 403/422).
- Kunci kompatibilitas yang dijaga backend (ada test):
  - `GET /resto/menu?outlet_id=&channel=` — harga channel, modifier, availability, `is_sold_out`.
  - `POST /resto/orders` (checkout) — harga dihitung server; kirim `client_uuid` → idempoten (duplikat kembalikan order existing + `duplicate: true`).
  - `POST /resto/orders/{id}/pay` — sisa tagihan dihitung server (anti amount-tampering).
  - `POST /resto/order-items/{id}/cancel`, `PATCH .../qty` — void perlu `approved_by` untuk peran terbatas.
  - `GET /resto/kitchen/tickets`, `POST .../advance|recall` — status `new→accepted→preparing→ready→served|cancelled`.
  - `GET /stock-opnames`, `POST`, `POST /{id}/approve` — item bisa `product_id` **atau** `raw_material_id`.
  - `POST /returns`, `POST /{id}/approve` — kembalikan stok varian.
  - Webhook payment gateway dikecualikan license gate; signature HMAC wajib (fail-closed).
- Kebijakan: endpoint tidak dihapus/diubah makna tanpa versi baru + jendela migrasi Flutter.

## 2. Checklist verifikasi (wajib sebelum rilis APK ke pelanggan)

- [ ] `git clone posrestoflutter` + `flutter pub get` + `flutter analyze` = 0 issue.
- [ ] `flutter test` hijau (semuanya).
- [ ] Arahkan `baseUrl` ke staging; login owner/kasir/waiter; pilih outlet.
- [ ] Order penuh: dine-in + takeaway + delivery + QR; split bill; pembayaran parsial; kembalian.
- [ ] Offline queue (bila didukung): matikan data → order antre → nyalakan → sinkron tanpa dobel (cek `client_uuid`).
- [ ] KDS mobile: tiket muncul ≤ 15 detik; advance sampai served; recall 1x.
- [ ] Build APK release signed; catat versionCode/versionName; simpan keystore di luar repo.
- [ ] Uji di Android fisik (min. 2 versi: rendah ≤ 11 + terkini), printer bila dipakai.

## 3. Batasan diketahui

- Tanpa WebSocket: polling 15 detik (web) adalah mekanisme resmi; Flutter disarankan pola sama + indikator "terakhir diperbarui".
- `pos-retail-postman.json` / `pos-retail-openapi.yaml` di `public/docs/` adalah snapshot kontrak (nama file historis, isi mengikuti API v1).
