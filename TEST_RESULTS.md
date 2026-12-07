# TEST RESULTS — POS Resto v2.28.0

**Tanggal:** 7 Desember 2026
**Perintah:** `php artisan test` (sqlite `:memory:`, `LICENSE_DEV_BYPASS=true`)
**Hasil: 487 passed, 0 failed — 2311 assertions**

| Suite | Tes | Status |
|---|---|---|
| `FinancialCoreTest` (baru, 9 tes) | diskon-100%, tip, deposit, kembalian, AR-negatif, cancel, retur-varian, split penuh/sebagian, settle-pay | ✅ |
| `InventoryApprovalTest` (baru, 3 tes) | opname bahan approve, write-off pending+HPP server, reservasi clash+mesin status | ✅ |
| `MobileParityApiTest` (opname/transfer/returns) | approve, kirim/terima, returns approve | ✅ |
| `CancelItemTest` (revisi soft-delete) | batal pending kembalikan stok, completed ditolak | ✅ |
| `SupplyWriteoffTest` (revisi approval) | tamu dialihkan, pending→approve jurnal, alasan invalid | ✅ |
| `RestaurantPagesTest` (revisi tip-in-total) | checkout resto modifier+KDS+resep | ✅ |
| `TilloraPageAuditTest` | semua halaman render, tanpa sisa Filament, tanpa dead-link | ✅ |
| Seluruh suite lain (475 warisan) | regresi | ✅ |

**Catatan:** 4 kegagalan sempat muncul saat Batch 2 (ekspektasi lama vs perilaku
baru yang benar) — diperbaiki di sisi test + route (catch-all menelan
`/app/stock-opnames`), lalu hijau penuh. Detail di `docs/AUDIT_RESTO_V228.md`.
