# MENU GUIDE — POS Resto (struktur menu yang benar)

## 1. Hierarki menu

Kategori → Menu → Varian → Modifier → Resep (BOM) → Stasiun dapur.

| Level | Aturan | Contoh |
|---|---|---|
| Kategori | 3–6 saja (Makanan, Minuman, Snack, Dessert) | Minuman |
| Menu | 1 menu = 1 produk `is_menu_item`; harga jual vs food cost 25–40% | Kopi Susu Gula Aren Rp18rb (HPP ±Rp6,4rb → 35%) |
| Varian | Hanya bila porsi/ukuran beda nyata (Jumbo, Large) | Nasi Goreng + Porsi Jumbo +Rp8rb |
| Modifier | Grup wajib (required) untuk pilihan yang mengubah proses (level gula/es/pedas); opsional untuk topping berbayar | Level Pedas: Tidak/Sedang/Pedas +Rp2rb |
| Resep/BOM | WAJIB tiap menu jualan — tanpa resep HPP tak terpantau (flag `tanpa-resep`) | Kopi 0.02 kg + susu 0.15 L + gula 0.04 kg |
| Stasiun | Tiap menu routing ke 1 stasiun (HOT/COLD/BAR) agar tiket KDS tepat | Minuman → BAR |

## 2. Harga vs food cost

- Hitung HPP dari BOM dulu (resep aktif → `cost_price` otomatis sinkron).
- Patokan: makanan 30–40%, minuman 20–35%, snack 35–45%.
- Food cost > 40% → evaluasi harga/komposisi (laporan profit menu memberi rekomendasi otomatis).
- Margin negatif (rugi) → naikkan harga ATAU turunkan porsi/biaya — jangan biarkan.

## 3. Menu jam laris (laporan `/app/resto-reports`)

- **Menu terlaris per jam**: jam berapa, menu apa paling laku (qty).
- **Paling cepat laris**: qty ÷ jam jualan — menu dengan laju tertinggi.
- **Peta panas jam × menu**: intensitas warna = qty (8 menu teratas).
- Gunakan untuk: jadwal prep dapur, staffing jam sibuk, promo jam sepi, dan 86-an menu yang tidak bergerak.

## 4. Siklus evaluasi mingguan

1. Buka laporan resto → catat 3 menu laju tertinggi & 3 terendah.
2. Menu laris: pastikan stok bahan + prep cukup sebelum jam puncaknya.
3. Menu lambat: cek food cost & harga; pertimbangkan promo bundling atau hapus.
4. Setiap ganti harga/BOM: resep versi baru → approve → `cost_price` ikut update (snapshot lama tetap untuk histori).
