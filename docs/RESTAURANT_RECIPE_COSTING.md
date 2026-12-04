# Restaurant Recipe Costing — POS RESTO

## Struktur
`recipe_headers` (per menu) → `recipe_versions` (draft/active/archived) →
`recipe_items` (+`unit_id`, `waste_percent`, `cost_snapshot`, `is_optional`,
opsional `recipe_version_id`) + `recipe_preparations` (langkah).

## Costing
`RecipeService::calculateVersionCost`: Σ qty×(1+waste)×cost bahan,
dikalikan susut persiapan+masak, dibagi yield.
Hasil: `total_cost`, `cost_per_serving`, margin vs harga jual
(ditampilkan di /app/recipes; hitung ulang per versi).

## Konsumsi
`RecipeService::consumeForOrder` (dipanggil otomatis saat checkout
completed; idempotent per order via ledger): kurangi batch FIFO/FEFO +
`current_stock`, tulis `ingredient_movements` tipe consume.
Aturan: batal SEBELUM produksi → tidak ada konsumsi yang perlu dibalik;
batal SETELAH matang → bahan TIDAK dikembalikan (tercatat di
`order_cancellations.stage`; restock manual via adjustment bila perlu).

## Contoh
Struktur mendukung ayam geprek, nasi goreng, kopi susu, es teh, burger,
pizza, pasta (isi resep per outlet via UI/API tahap berikut).
