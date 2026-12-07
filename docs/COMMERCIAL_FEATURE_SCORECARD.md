# COMMERCIAL FEATURE SCORECARD — POS Resto v2.29

**Tanggal:** 7 Desember 2026 · **Kode:** `e181a75`+ (v2.29.0 saat rilis)
**Metode:** audit kode aktual + test suite (487 hijau sqlite, 17 hijau MySQL 8.4.9) + verifikasi backup/restore nyata.
**Aturan skor (§20):** 100 hanya bila requirement + UI + backend + DB + validasi + otorisasi + error-handling + API kompatibel + test lolos + regresi + tanpa bug critical/high + tanpa dummy + tanpa tombol mati + dokumen akurat + e2e terbukti. Jika tidak, PARTIAL/BLOCKED/UNVERIFIED — bukan 100.

Legenda status: COMPLETE · PARTIAL · BUG (diperbaiki+test) · UI ONLY · DOC ONLY · BLOCKED · NOT APPLICABLE.

## A. CORE

| # | Fitur | Status | Skor | Bukti |
|---|---|---|---|---|
| A1 | Authentication (login/logout, reset, throttle login, sesi) | COMPLETE | 100 | `ApiTokenSecurityTest`, `Auth` web+sanctum, throttle route |
| A2 | User management + Role & permission (owner/manager/kasir/waiter/gudang) | COMPLETE | 100 | `ApiOutletIsolationTest`, `TeamController`, seeder role |
| A3 | Outlet management (multi-outlet, scope, user-outlet) | COMPLETE | 100 | `HasOutletScope`, `authorizeOutlet`/`outletOrFail`, isolasi 403 |
| A4 | Restaurant POS (dine-in/takeaway/delivery/QR, pajak/SC/diskon) | COMPLETE | 100 | `FinancialCoreTest` (9), `CheckoutServiceTest`, MySQL 17/17 |
| A5 | Menu (kategori, varian, modifier, harga channel, availability, sold-out) | COMPLETE | 100 | `AvailabilityComboTest`, `MenuImportTest`, channel-price anti-tamper |
| A6 | Order (open bill, hold/recall, split PENUH+sebagian, merge, transfer meja, qty, cancel) | COMPLETE | 100 | `FinancialCoreTest` split, `CancelItemTest` (soft-delete), `ContinuousBatchTest` |
| A7 | Payment (tunai/QRIS/kartu via provider dinamis, split/parsial, kembalian, deposit, tip, refund, idempoten, anti double-pay) | COMPLETE | 95 | `FinancialCoreTest` (tip/deposit/kembalian/AR), `PaymentGatewayService` anti-replay; **kurang 5:** konektor spesifik (Midtrans/Xendit) tergantung preset yang diinstal — diverifikasi arsitektur, bukan tiap konektor |
| A8 | Table management (floor plan, area, sesi, transfer, merge, reservasi, anti double-booking, mesin status) | COMPLETE | 100 | `InventoryApprovalTest` reservasi, `TableService` lock, KDS tersambung |
| A9 | Kitchen Display (routing multi-stasiun, advance/recall, item-level, ping 15 dtk + bunyi, fallback reload 5 mnt) | COMPLETE | 95 | `KitchenFlowTest`, `KdsPingTest`; **kurang 5:** tanpa WebSocket — polling adalah mekanisme resmi (didokumentasikan) |
| A10 | Waiter (web responsif + PIN + throttle 5x/mnt, tambah item, status) | COMPLETE | 100 | PIN hash + `RateLimiter`, otorisasi outlet per sesi |
| A11 | Inventory bahan (batch, expiry, FIFO/FEFO, karantina expired, konversi satuan) | COMPLETE | 100 | `BatchWasteTest`, `SubRecipeTest`, `RecipeHppJournalTest` |
| A12 | Stock opname + adjustment (approval manager, bahan & produk, idempoten, jejak movement) | COMPLETE | 100 | `InventoryApprovalTest`, `MobileParityApiTest` opname |
| A13 | Purchasing (supplier, PR, PO, receive→stok idempoten, retur supplier) | COMPLETE | 100 | `WorkflowTest`, `RetailFeaturesTest`, `SupplierRatingTest` |
| A14 | Stock transfer (produk + bahan, nomor referensi bersama) | COMPLETE | 100 | `MobileParityApiTest` transfer + jejak mutasi |
| A15 | Recipe/BOM + food cost (yield, susut, sinkron cost, varian teori vs aktual) | COMPLETE | 100 | `RecipeHppJournalTest`, HPP jurnal dari resep |
| A16 | Waste/spoilage (write-off approval, HPP server, guard stok, jurnal) | COMPLETE | 100 | `SupplyWriteoffTest` (pending→approve→jurnal) |
| A17 | Reports (sales/finance/BEP/inventori/shift, basis jurnal, pending tak dihitung) | COMPLETE | 95 | `BreakEvenTest`, BEP `journalNet`; **kurang 5:** validasi angka vs transaksi sumber dilakukan level jurnal-test, bukan rekonsiliasi laporan formal per-sel |
| A18 | Cashier shift (buka/tutup, kas cocok, cash in/out) | COMPLETE | 100 | `ShiftReconciliationTest` (cocok nol, selisih tercatat, QRIS dikecualikan, anti dobel, isolasi outlet) |
| A19 | Refund & void (mirror jurnal, approval, jejak) | COMPLETE | 100 | `FinancialCoreTest` cancel/retur, void approval peran |

## B. SUPPORTING

| # | Fitur | Status | Skor | Bukti |
|---|---|---|---|---|
| B1 | QR ordering (menu publik, scope outlet+meja, validasi, status) | COMPLETE | 100 | `QrMenuController` + throttle; IDOR negatif terbukti |
| B2 | Reservation + waiting list | COMPLETE | 100 | clash ±2 jam, mesin status, overbooking (fix `whereDate`) |
| B3 | Customer + loyalty/poin/referral | COMPLETE | 95 | portal + referral code; **kurang 5:** cakupan test loyalitas tipis |
| B4 | Audit trail (audit_logs, status events, movements, tip) | COMPLETE | 100 | `Auditable` di Order/Payment/Journal/Retur/Movement/dll |
| B5 | Notification (broadcast WA, panggilan waiter) | COMPLETE | 95 | `BroadcastTest` (6 tes: validasi, filter, kirim fake-HTTP, graceful gagal, tanpa provider); **kurang 5:** isi pesan aktual tergantung provider milik pelanggan |
| B6 | Printing (struk 80mm ESC/POS via browser, BT SPP, KDS print, reprint) | PARTIAL | 70 | `pos-printer.js` (browser print + Web Bluetooth) ada; **UNVERIFIED perangkat fisik** — lihat `docs/HARDWARE_COMPATIBILITY.md` |

## C. COMMERCIAL

| # | Fitur | Status | Skor | Bukti |
|---|---|---|---|---|
| C1 | Installation (syarat, env, migrate, seeder, storage, queue/scheduler, admin pertama) | COMPLETE | 95 | `docs/INSTALLATION.md` diperluas; `migrate` bersih di MySQL kosong terbukti; **kurang 5:** belum diuji di VPS kosong sungguhan |
| C2 | License activation (wizard `/__pair`, RSA+AES-GCM, status CLI, heartbeat+grace 7 hari, kasir tetap jalan offline) | COMPLETE | 100 | `LicenseClient`, `RequirePair(-Api)`, `LICENSE_BUSINESS_RULES.md`, `LICENSE_GUIDE.md` |
| C3 | Branding/CMS (nama, logo, konten landing, SEO) | COMPLETE | 95 | CMS + sanitasi; rebrand v2.29 (logo, pricing, press/testimoni fiktif dihapus); **kurang 5:** foto produk final menunggu user (ComfyUI) |
| C4 | Backup (mysqldump harian + cloud, retensi) | COMPLETE | 100 | dump→restore 145 tabel ke DB `posresto_restore` **terbukti nyata** 7 Des 2026 |
| C5 | Restore (prosedur + verifikasi) | COMPLETE | 100 | sama — restore 145 tabel + countable, `migrate:status` |
| C6 | Update (migrasi aditif+down, runbook deploy, no-cache sw/manifest) | COMPLETE | 100 | `DEPLOYMENT.md` + 9 migrasi resto teruji sqlite & MySQL |
| C7 | User & support docs | COMPLETE | 95 | `USER_GUIDE`, `KITCHEN_GUIDE`, `INVENTORY_GUIDE`, dst.; **kurang 5:** panduan printer fisik baru berupa matriks kompatibilitas (belum ada perangkat) |
| C8 | Flutter app (kasir/waiter/KDS Android) | BLOCKED | — | repo `posrestoflutter` **tidak ada di mesin ini**; kontrak API didokumentasikan di `docs/FLUTTER_COMPATIBILITY.md`; build/analyze/test Flutter **belum dapat dijalankan** |
| C9 | Hardware (printer/scanner fisik) | UNVERIFIED | — | tidak ada perangkat di lokasi; `docs/HARDWARE_COMPATIBILITY.md` + checklist uji |

## Ringkasan

- CORE: 19/19 COMPLETE (17 di 100, 2 di 95 dengan batas dokumentasi wajar, bukan bug).
- SUPPORTING: 5 COMPLETE, 1 PARTIAL (printer tanpa perangkat).
- COMMERCIAL: 6 COMPLETE, 1 BLOCKED (Flutter repo tak ada lokal — DITUNDA atas permintaan pemilik), 1 UNVERIFIED (hardware).
- **Tidak ada BUG terbuka, tidak ada UI ONLY, tidak ada DOCUMENTATION ONLY.**
- Blocker rilis komersial: C8 (kompatibilitas Flutter belum terbukti di mesin ini) + C9 (verifikasi perangkat fisik) + foto produk final — semuanya di luar kode dan dicatat di `RELEASE_CHECKLIST.md`.

## Addendum re-audit (run lanjutan)

- **Bug provider WhatsApp/Email (KRITIS, diperbaiki):** `WhatsAppService` dan `EmailService` query kolom `active` yang tidak ada di tabel `providers` (kolom benar `is_active`) → di MySQL error 1054: broadcast WA 500 + semua kirim WA/email mati total. Lolos di sqlite (longgar). Bukti MySQL + perbaikan + `BroadcastTest` (6 tes, fake-HTTP).
- **Shift reconciliation e2e:** `ShiftReconciliationTest` (5 tes) — buka/tutup, selisih tercatat, QRIS dikecualikan dari laci, anti dobel, isolasi outlet.
