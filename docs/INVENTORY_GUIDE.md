# INVENTORY GUIDE — POS RESTO (gudang & dapur)

## Dua buku stok
- Produk/menu: `stock_movements` (otomatis saat jual/terima/opname/transfer).
- Bahan: `ingredient_movements` + batch (FIFO/FEFO).

## Terima barang
Produk jual diterima melalui PO → **Terima barang**.
Bahan baku juga bisa dimasukkan sebagai baris bahan baku di PO. Saat PO
diterima, aplikasi otomatis menambah stok dan membuat batch FIFO, membawa
harga beli, supplier, nomor batch, dan tanggal kedaluwarsa bila diisi.

Penerimaan batch manual tetap tersedia di `/app/ingredient-batches` untuk
stok awal/koreksi khusus. Bahan yang dibuat dengan saldo awal akan otomatis
mendapat batch `OPENING`.

## Pakai bahan
Otomatis saat order completed (resep aktif; sub-resep meledak ke bahan dasar).
Order pending/QR belum mengurangi bahan sampai lunas.

## Waste & opname
Catat setiap buangan (`/app/food-wastage`, alasan wajib). Opname berkala;
selisih tercatat sebagai adjustment, bukan edit diam-diam.

## Batas aman
Semua bahan baru default melacak batch dan kedaluwarsa. Urutan pakai:
FEFO (kedaluwarsa terdekat) lalu FIFO (tanggal terima paling lama). Batch
kedaluwarsa otomatis dikarantina. Pantau stok dan batch di
`/app/ingredient-batches`. Stok minus ditolak kecuali diizinkan eksplisit.
