# INVENTORY GUIDE — POS RESTO (gudang & dapur)

## Dua buku stok
- Produk/menu: `stock_movements` (otomatis saat jual/terima/opname/transfer).
- Bahan: `ingredient_movements` + batch (FIFO/FEFO).

## Terima barang
PO → Receiving (produk) atau `/app/ingredient-batches` (bahan per batch +
tanggal kedaluwarsa). Stok bertambah + ledger tercatat.

## Pakai bahan
Otomatis saat order completed (resep aktif; sub-resep meledak ke bahan dasar).
Order pending/QR belum mengurangi bahan sampai lunas.

## Waste & opname
Catat setiap buangan (`/app/food-wastage`, alasan wajib). Opname berkala;
selisih tercatat sebagai adjustment, bukan edit diam-diam.

## Batas aman
Set `min_stock` + `track_expiry` per bahan; pantau batch kedaluwarsa di
halaman batch. Stok minus ditolak kecuali diizinkan eksplisit.
