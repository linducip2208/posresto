# PRD — Laporan Harian via WhatsApp ke Owner

Status: DRAFT · Prioritas: P1 (Gelombang 1) · Estimasi: 2–3 hari

## 1. Tujuan
Owner menerima ringkasan bisnis otomatis tiap malam via WA tanpa membuka
dashboard. Masalah (selisih kas, food cost naik) ketahuan H+0.

## 2. User story
- Sebagai owner 3 outlet, saya dapat pesan WA jam 22.00 berisi omzet per
  outlet + total, transaksi, rata-rata struk, menu terlaris, selisih kas,
  dan alert bila ada anomali — sehingga saya tahu kondisi bisnis dalam 1 menit.

## 3. Ruang lingkup
IN: scheduler harian per outlet + gabungan; template pesan; on/off +
jam kirim per outlet (`SystemSetting`: `wa_daily_report_enabled`,
`wa_daily_report_time`, `wa_daily_report_recipients` array nomor);
kirim via provider WA aktif (fallback: notifikasi in-app bila provider mati);
idempoten (tidak kirim dobel bila scheduler overlap).
OUT: grafik/interaktif di WA, balasan perintah via WA, multi-bahasa.

## 4. Data (pakai fondasi yang ada)
- `FinancialIntelligenceService`: ringkasan harian (omzet net, transaksi,
  avg ticket, top menu qty), kas masuk/keluar + selisih shift hari itu.
- Food cost hari itu vs rata-rata 7 hari (alert bila > ambang, default +3 poin).

## 5. Format pesan (contoh)
```
*POS Resto — Rangkuman 8 Des 2026*
Cabang Timur: Rp4,2 jt (87 trx) | kas cocok
Cabang Barat: Rp3,1 jt (64 trx) | selisih -Rp25 rb
Terlaris: Ayam Bakar Jumbo (42), Es Teh (120)
Food cost: 31% (naik 2 poin vs minggu lalu)
```

## 6. Perubahan teknis
- Job baru `SendDailyReportJob` (queue) + penjadwalan di `routes/console.php`
  (`dailyAt` dari setting, default 22:00, `withoutOverlapping`, `onOneServer`).
- `DailyReportService`: rangkum per outlet → format → kirim via
  `WhatsAppService` (provider aktif) → catat `Notification` log.
- Validasi nomor E.164; Č non-aktif/gagal kirim → fallback notifikasi dashboard.
- Test: `DailyReportTest` — isi angka benar (fake data), jam custom,
  idempoten (jalan 2x kirim 1x), provider mati → fallback.

## 7. Kriteria terima
- Pesan terkirim ≤5 menit dari jadwal; angka = dashboard hari itu.
- Owner non-teknis paham tanpa penjelasan; ada tombol “matikan” di pengaturan.

## 8. Risiko
- Nomor owner berubah → setting per outlet + validasi.
- Spam bila outlet banyak → gabung 1 pesan bila >3 outlet.
