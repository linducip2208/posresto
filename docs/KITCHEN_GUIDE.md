# KITCHEN GUIDE — POS RESTO (dapur)

## Layar KDS (`/app/kitchen-display`)
Filter per stasiun + status; refresh otomatis 60 detik; badge TERLAMBAT
bila lewat SLA (default 15 menit, ditandai scheduler tiap 5 menit).

## Alur tiket
Terima → Masak → Siap → Sajikan. Item bisa selesai parsial
(`completed_quantity`). Recall bila komplain. Batal bila order dibatalkan
(otomatis untuk tiket terbuka).

## Stasiun
Menu dirutekan via pemetaan produk→stasiun (halaman modifier/menu).
Item tanpa stasiun masuk stasiun default outlet. Satu order bisa
menghasilkan banyak tiket — sajikan per tiket, order selesai bila semua served.

## Praktik
- Tandai Siap hanya bila makanan benar di pass.
- Catat waste (basi/gagal masak) di `/app/food-wastage`, jangan diam-diam.
- Klaim printer per stasiun di KDS (nama printer untuk KOT fisik).
