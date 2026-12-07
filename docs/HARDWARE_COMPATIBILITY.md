# HARDWARE COMPATIBILITY — POS Resto v2.29

**Status: UNVERIFIED** — tidak ada perangkat fisik di lokasi audit. Tabel di
bawah = dukungan kode yang ada + syarat uji. Dilarang mengklaim "support
printer X" sebelum barisnya PASS diuji.

## 1. Dukungan kode saat ini

| Fungsi | Implementasi | Syarat |
|---|---|---|
| Struk 80mm via browser | `public/js/pos-printer.js` → `window.print()` + template ESC/POS | printer terinstal di OS kasir |
| Thermal via Web Bluetooth | `pos-printer.js` (SPP `000018f0-…`, `ESC @`, bold, feed, cut) | Chrome/Edge + HTTPS + printer BT SPP |
| Logo/header/footer struk | `receiptHeader/Footer`, `storeAddress/Phone` (CMS) | — |
| Auto/manual reprint KDS & kasir | tombol reprint + `printed_at` (anti cetak ganda tak sengaja) | — |
| QR meja | `/qr/<outlet>/<meja>` + scan kamera HP | kamera + HTTPS |

## 2. Matriks perangkat (isi saat uji — contoh)

| Perangkat | Koneksi | Fungsi | Hasil | Catatan |
|---|---|---|---|---|
| (contoh) Xprinter 80mm | USB | struk kasir | ☐ PASS/FAIL | potong kertas, logo, encoding ID |
| (contoh) Epson TM-T82 | LAN | struk + KDS | ☐ | IP statis, retry offline |
| (contoh) Printer BT 58mm | Bluetooth | struk mobile | ☐ | pairing Chrome Android, HTTPS wajib |
| Scanner USB | USB-HID | barcode menu | ☐ | mode keyboard wedge |
| Tablet + HP Android | — | PWA install, KDS 15 dtk | ☐ | `manifest` + `sw.js` no-cache |

## 3. Checklist uji per perangkat (wajib)

1. Pairing/koneksi dari kondisi mati total.
2. Cetak 10x beruntun: tidak ada cetak ganda/hilang.
3. Kertas habis / printer offline di tengah cetak → error jelas + **retry manual** (bukan auto-reprint ganda).
4. Lebar 58/80mm, karakter Indonesia (é, Rp, —), logo tidak pecah.
5. Cabut kabel/BT saat idle → reconnect tanpa restart browser.
6. Catat: merek, tipe, firmware, driver, hasil — lampirkan foto struk.

## 4. Batasan jujur

- Web Bluetooth **tidak ada di iOS Safari/Firefox** — di perangkat Apple gunakan browser print/USB-LAN.
-ESC/POS bervariasi per merek — perintah cut/logo diuji per tipe, bukan asumsi generik.
