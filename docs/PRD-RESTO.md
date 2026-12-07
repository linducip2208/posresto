# Product Requirements Document (PRD)

## POS Resto — Sistem Kasir & Operasional Restoran Indonesia

| Versi | Tanggal    | Penulis | Deskripsi                          |
|-------|------------|---------|------------------------------------|
| 2.0   | 2026-12-07 | Tim Dev | Rebrand total Retail → Resto + 7 pilar anti-rugi |

> Menggantikan `docs/PRD.md` era retail (dihapus). Implementasi memakai UI tunggal Tillora (`/app`) + API v1 + aplikasi Android (Flutter).

---

## Daftar Isi

1. [Overview Produk](#1-overview-produk)
2. [Target User & Persona](#2-target-user--persona)
3. [Tujuh Pilar Anti-Rugi](#3-tujuh-pilar-anti-rugi)
4. [Fitur Inti](#4-fitur-inti)
5. [Aturan Bisnis Kritis](#5-aturan-bisnis-kritis)
6. [Tech Stack](#6-tech-stack)
7. [Non-Functional Requirements](#7-non-functional-requirements)
8. [Asumsi & Batasan](#8-asumsi--batasan)
9. [Definisi Sukses](#9-definisi-sukses)

---

## 1. Overview Produk

**POS Resto** adalah sistem kasir dan operasional restoran terintegrasi: aplikasi kasir (web + Android), dapur (KDS), QR ordering tamu, manajemen meja, inventori bahan baku, pembelian, keuangan, dan laporan — dalam satu dashboard multi-outlet.

### Jenis Usaha yang Didukung
- Restoran & rumah makan
- Cafe & coffee shop
- Resto cepat saji
- Hotel & catering
- Food court (multi-tenant, settlement per tenant)

### Value Proposition
| Sebelum | Sesudah |
|---------|---------|
| Order bon manual, salah baca, antrean kacau | Order digital per meja; waiter, kasir, QR tamu satu alur |
| Dapur teriak-teriak, salah antar | KDS per stasiun + timer masak |
| Stok bahan habis mendadak | Stok real-time, alert minimum, FIFO/FEFO + kedaluwarsa |
| Food cost tidak ketahuan | Resep/BOM + food cost otomatis + varian teoritis vs aktual |
| Laba rugi semu (gaji/sewa/listrik lupa dihitung) | Biaya tetap diposting otomatis tiap tanggal 1 + titik impas |
| Kasir bebas diskon/void | Batas diskon per peran + approval manager untuk void |
| Gaji dihitung manual | Payroll otomatis dari absensi + omzet (komisi) |

---

## 2. Target User & Persona

### 2.1 Pemilik Resto (Owner)
Kebutuhan: laba rugi per outlet, food cost, BEP, payroll. Akses penuh, pantau dari HP.

### 2.2 Manager
Kebutuhan: approve diskon over-limit & void, approve resep & PO, opname, rekap kas. Batas diskon default 50%.

### 2.3 Kasir / Waiter
Kebutuhan: POS cepat, order meja, QR. Batas diskon default 10% (kasir) / 0% (gudang); void wajib approval.

### 2.4 Dapur (KDS)
Kebutuhan: tiket per stasiun, timer, status tersaji.

### 2.5 Admin / Gudang
Kebutuhan: master menu & bahan, PO, stok, resep (draft).

---

## 3. Tujuh Pilar Anti-Rugi

1. **Food cost terkunci** — resep/BOM per menu; HPP jurnal memakai food cost resep aktif (fallback harga pokok produk); food cost tersinkron ke produk saat resep di-approve; varian teoritis vs aktual terpantau.
2. **Disiplin pembelian** — PO ber alur (draft → ordered → received), riwayat harga per supplier, retur supplier.
3. **Kas & kasir anti-bocor** — shift + hitung laci (ekspektasi vs aktual), batas diskon per peran + approval, void ber-approval, multi-pembayaran tercatat, refund/retur b berjurnal mirror + audit trail.
4. **Stok & waste** — opname + approval koreksi, FIFO/FEFO, kedaluwarsa, food waste tercatat, transfer antar outlet.
5. **SDM** — absensi clock in/out, payroll otomatis (pokok + tunjangan + komisi omzet − potongan telat − potongan lain), finalize memposting Expense gaji.
6. **Biaya tetap & titik impas** — biaya rutin bulanan (gaji, sewa, listrik/air) diposting otomatis tiap tanggal 1; BEP = modal tetap ÷ margin kontribusi (rupiah + porsi + progress).
7. **Mata pemilik** — jurnal double-entry, audit log semua aksi sensitif, laporan harian, dashboard varian & BEP.

---

## 4. Fitur Inti

### 4.1 Kasir POS (dine-in / takeaway / delivery / QR / waiter)
Order per meja/sesi, split bill, service charge, pajak, tip, multi-pembayaran, modifier & varian, harga per channel. Stok produk dipotong atomik saat checkout (guard ≥ qty).

### 4.2 Manajemen Meja & Reservasi
Floor plan per lantai, status tersedia/terisi/reservasi, sesi meja + PIN waiter, gabung/pindah meja.

### 4.3 Dapur (KDS)
Tiket per stasiun, timer, status dimasak → tersaji, recall, flag tiket terlambat.

### 4.4 QR Ordering
Tamu pesan & panggil pelayan dari HP; order masuk alur yang sama + approval dapur.

### 4.5 Menu, Resep & Food Cost
Menu + varian + modifier + kombo + harga channel; resep ber versi (draft → aktif, arsip otomatis); food cost = Σ(bahan × harga + waste%) + susut masak ÷ yield; sub-resep (bahan setengah-jadi) meledak s.d. 3 level.

### 4.6 Inventori Bahan
Stok real-time, batch FIFO/FEFO + kedaluwarsa, opname + approval, transfer outlet, low/over-stock alert, nilai persediaan.

### 4.7 Pembelian
PO supplier, terima barang (+batch), retur, hutang supplier (payables) + pembayaran termin, rating supplier, auto-PO dari bahan menipis.

### 4.8 Keuangan
Jurnal double-entry otomatis (order, retur, split, expense, gaji), COA bawaan, kas/bank, pengeluaran berkategori, anggaran bulanan, **biaya rutin bulanan**, laporan keuangan + P&L.

### 4.9 Laba Rugi & Titik Impas
Laporan finance (omzet − HPP − biaya), BEP per outlet per bulan (rupiah, porsi, progress, kurang berapa), via web + API.

### 4.10 Payroll
Gaji pokok per user, tunjangan, komisi dari omzet yang ditangani, potongan keterlambatan (absensi), potongan lain; generate draft bulanan (scheduler) → finalize (posting Expense gaji) → tandai lunas. Anti dobel dengan biaya rutin gaji.

### 4.11 Kontrol Kasir
Batas diskon per peran (owner ∞, manager 50%, admin 20%, kasir 10%, gudang 0%; via setting `discount_limit_{role}`); over-limit wajib `discount_approved_by` (owner/manager satu outlet, bukan diri sendiri), tercatat di notes order. Void item oleh kasir/gudang wajib `approved_by`.

### 4.12 Loyalty, Promo & Marketing
Poin, reward, tier member, voucher, happy hour, WhatsApp/promo tools.

### 4.13 Multi-Outlet & Pengguna
Outlet isolation di semua API, transfer stok, peran + izin granular, audit trail.

### 4.14 Landing Page & PSEO
Landing CMS (hero, stats, FAQ, pricing) + direktori SEO programatik.

---

## 5. Aturan Bisnis Kritis

1. **HPP selalu dari resep aktif** bila produk punya resep; fallback harga pokok hanya untuk non-resep.
2. **Stok produk dicek + dipotong atomik** saat checkout; stok bahan dipotong saat order completed (idempotent per order).
3. **Diskon over-limit & void kasir/gudang tidak bisa tanpa approval** (422 + jejak nama approver).
4. **Biaya tetap bulan berjalan wajib ada** sebelum membaca laba: recurring diposting tanggal 1; payroll finalize memposting gaji; guard anti-dobel gaji.
5. **Resep aktif hanya satu per produk** (approve versi baru → arsipkan lama + sinkron harga pokok).
6. **Uang keluar selalu berekor jurnal** (expense + payroll posting otomatis; manual lewat form).
7. **Tidak ada hardcode nominal bisnis** — batas diskon, tarif telat, semua via setting/database.

---

## 6. Tech Stack

Laravel 13 + Tillora UI (Blade + Tailwind 4 + Alpine), Vite; MySQL; Flutter Android (kasir/waiter); scheduler cron (recurring, payroll, laporan); REST API v1 + Sanctum; PWA.

---

## 7. Non-Functional Requirements

- Idempotensi: posting jurnal, konsumsi resep, recurring, payroll aman dijalankan ulang.
- Audit trail untuk semua aksi sensitif (diskon over-limit, void, koreksi stok, approve).
- Outlet isolation di semua endpoint; role-based access.
- Multi-outlet real-time; offline-tolerant di kasir (antrean sinkron).
- Test: setiap aturan kritis (§5) wajib punya feature test.

---

## 8. Asumsi & Batasan

- Harga bahan = `cost_per_unit` terakhir (riwayat tersimpan, bukan rata-rata bergerak).
- Keterlambatan payroll = status absensi "terlambat" × tarif per kejadian (setting).
- Komisi = % × omzet completed yang ditangani karyawan (employee_id).
- Pajak/service charge mengikuti setting outlet.

---

## 9. Definisi Sukses

- Food cost aktual vs teoritis selisih < 3% per bulan.
- Laba bersih bulanan memperhitungkan 100% biaya tetap (nol bulan tanpa posting).
- Nol diskon over-limit / void tanpa approver (terbukti di audit log).
- BEP tercapai terpantau per outlet setiap bulan.
- Payroll selesai ≤ tanggal 5 tiap bulan.
