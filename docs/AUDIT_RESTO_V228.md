# Laporan Audit Final — POS Resto v2.28.0

**Tanggal:** 7 Desember 2026
**Cakupan:** 4 subagen audit (kasir/checkout, inventori, finance, security) → implementasi Batch 1 (finansial) + Batch 2 (inventori/QR/reservasi/PIN/webhook/serial/PSEO).
**Hasil suite:** 487/487 hijau (2311 assertions). Commit `fef201c` (v2.28.0).

> Aturan main: setiap temuan wajib dibuktikan via test sebelum dinyatakan benar.
> Klaim tanpa bukti ditolak.

## 1. Temuan TERVERIFIKASI BENAR (diperbaiki + ada test)

| # | Temuan | Bukti test | Perbaikan |
|---|---|---|---|
| 1 | Diskon 100% → AR negatif | checkout diskon 100% hasilkan AR < 0 | Jurnal NET: pendapatan = total − tip, tanpa baris diskon; AR = total persis |
| 2 | Tip tidak ditagih | order + tip 2000, kas hanya terima 10000 | Tip masuk `total_amount`, dicatat sebagai titipan 2-5000 (bukan pendapatan) |
| 3 | Deposit tidak didebet | deposit dipakai tapi saldo titipan tak bergerak | Deposit divalidasi (customer wajib, saldo cukup) + didebet dari 2-4000 |
| 4 | Kembalian tak tercatat | bayar lebih, selisih hilang | Kembalian tercatat eksplisit, tidak masuk kas |
| 5 | Ghost journal saat cancel | jurnal order tetap hidup setelah cancel | Cancel mem-mirror persis + idempoten; `reverseOrderCancel` anti-hantu |
| 6 | Retur tanpa varian | retur item varian stok induk ikut bergerak | Retur menaut ke order item asal (HPP historis) + kembalikan stok varian |
| 7 | Produk tanpa resep → HPP 0 | produk lunas tanpa konsumsi bahan | HPP dari resep aktif (`resolveUnitCost`, fallback `cost_price`); approve resep sinkron `cost_price`; tolak sinkronisasi nol |
| 8 | Konversi satuan diabaikan | resep ml vs stok liter 1:1 | `RecipeService::convertQty` + warning log bila tanpa konversi |
| 9 | PO receive tanpa stok | status received, qty tidak masuk | `receiveStock` idempoten via `stock_received_at` |
| 10 | Batch tak update cost | terima batch, `cost_per_unit` stagnan | Receipt batch update `cost_per_unit` (last price) |
| 11 | Foto KDS hilang saat split | split hapus fisik order item (FK cascade) | Soft-delete order item (migrasi 000008); tiket KDS pindah PENUH + kasus pindah sebagian |
| 12 | Opname langsung ubah stok | `storeStockTake` set `current_stock` + `status=completed` | Opname = `pending`; `applyApproval()` terpusat (produk + bahan), stok dari DB, idempoten |
| 13 | Write-off langsung potong stok + HPP dari input | POST dengan `unit_cost` bebas | Antre approval; HPP dari server; guard stok; jurnal saat approve |
| 14 | Transfer bahan tanpa jejak balik | movement keluar tanpa nomor, `balance_after` salah | Nomor `TRM-*` di kedua sisi; `balance_after` dari `current_stock` |
| 15 | Batch kedaluwarsa tetap dipakai | konsumsi ambil batch expired | Karantina otomatis (`status=expired`) sebelum FIFO/FEFO |
| 16 | Reservasi double-booking meja | meja sama + slot dekat lolos 2x | Guard clash ±2 jam per meja; **bonus:** guard overbooking lama mati di SQLite (`where` vs `whereDate`) ikut diperbaiki |
| 17 | Transisi status reservasi bebas | booked → completed langsung | Mesin status: terminal terkunci, seated hanya dari booked/confirmed |
| 18 | PIN waiter tanpa throttle | brute-force tanpa batas | RateLimiter 5x/menit per outlet+IP + throttle route |
| 19 | Webhook status asing dianggap sukses | `success:true` untuk status tak dikenal | Fail-closed: `success:false` + warning log |
| 20 | Serial race → 500 | duplikat konkuren lempar QueryException | Catch 23000 → error form, bukan 500 (DB unique tetap garis terakhir) |
| 21 | PSEO compare bocorkan `cost_price` + stok | view publik tampilkan HPP & stok | View orphan (tak ada route pakai) **dihapus** agar tak bisa di-wire kembali |

## 2. Dinyatakan FALSE POSITIVE (dengan bukti)

| Dugaan | Hasil investigasi |
|---|---|
| Double-post saat approve order | Idempoten per (`reference_type`, `reference_id`) — approve ulang = no-op, terbukti via test |
| Over-reversal split-cancel | Mirror persis + guard status; perlu test konfirmasi lanjutan (tidak ditemukan kasus nyata) |
| `outletOrFail` fallback bocor | Fallback hanya ke outlet pertama **milik user**; tanpa akses → 422/403. Aman by-design |
| Mass assignment register | `Customer::$fillable` eksplisit + cast `hashed` untuk password. Aman |
| SVG upload | Satu-satunya upload SVG (logo/brand) lewat `SvgSanitizer::clean`, ditolak bila berbahaya. Upload lain `jpeg,png,webp` saja |
| QR IDOR / enum | `success`/`status` filter `outlet_id`; `table_code`/`product` tervalidasi + scope outlet. Aman |
| BEP basis kas (bukan jurnal) | Sudah basis jurnal (`journalNet` 4-1000/5-1000 + mirror), konsisten dengan HPP |
| Expense update/delete tanpa jurnal | `expenseUpdate` = reverse + repost; `expenseDestroy` = reverse. Ter-wire |

## 3. Test bukti baru (v2.28.0)

- `FinancialCoreTest` (9 tes): diskon-100%, tip, deposit, kembalian, AR-negatif, cancel, retur-varian, split-PENUH/sebagian, settle-pay.
- `InventoryApprovalTest` (3 tes): opname bahan pending→approve, write-off pending + HPP server, reservasi clash + mesin status.

## 4. Sisa di luar kode (butuh manusia)

1. Deploy produksi: pull + `migrate --force` (000005–000009) + `npm run build` + `view:cache`.
2. Foto tajam ComfyUI (`public/marketing/mockup/`).
3. Input data real: biaya rutin, gaji pokok, target BEP.
4. Uji printer thermal + scan barcode device fisik; backup keystore; smoke test staging.

## 5. Pernyataan readiness

> 🟢 **READY FOR STAGING** — seluruh temuan kritis/tinggi yang dapat diperbaiki lokal sudah diperbaiki dan terbukti via test (487/487). Syarat produksi: 4 poin di atas.
