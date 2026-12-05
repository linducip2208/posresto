# USER GUIDE — POS RESTO (kasir & operasional harian)

## Buka shift
`/app` → Shift Management → buka shift (catat modal awal). Semua penjualan
masuk shift aktif; tutup shift → hitung selisih kas.

## Jual dine-in
1. `/app/waiter` → pilih meja → Duduki (isi PIN bila diminta).
2. Tambah order: pilih menu, qty, catatan, modifier → Kirim ke dapur.
3. KDS (`/app/kitchen-display`) memproses hingga Served.
4. Kasir: `/app/pos` atau halaman transaksi → bayar (tunai/QRIS/split).
5. Tutup sesi di floor plan (ditolak bila masih ada order aktif).

## Takeaway / delivery
POS → channel takeaway/pickup/delivery (delivery wajib alamat + ongkir
otomatis). Antar via `/app/delivery-orders` (tetapkan kurir → maju status).

## QR tamu
Tempel QR `/qr/<kode-outlet>/<kode-meja>` di meja. Tamu pesan + panggil
pelayan + minta bill dari HP; semua masuk KDS & order yang sama.

## Reservasi
`/app/reservations` → isi nama/HP/tanggal/jam → Duduki saat tamu datang;
waiting list Panggil → Duduki.

## Batal & retur
- Item order aktif: tombol "batal" di sesi waiter (stok kembali).
- Order selesai: via retur (stok produk kembali; bahan matang tidak).
