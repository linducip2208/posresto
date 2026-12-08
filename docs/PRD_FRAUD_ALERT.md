# PRD — Fraud & Anomali Alert

Status: DRAFT · Prioritas: P1 (Gelombang 1) · Estimasi: 4–5 hari

## 1. Tujuan
Menangkap kebocoran halus (void/diskon fiktif, kas selisih, food cost
melonjak) dan memberi tahu owner sebelum jadi kebiasaan.

## 2. User story
- Sebagai owner, saya dapat alert WA/notifikasi bila hari ini void >5%,
  diskon >10%, selisih kas >Rp50 rb, atau food cost naik >3 poin vs
  rata-rata 7 hari — lengkap dengan kasir & struk terkait.

## 3. Ruang lingkup
IN: 4 aturan + ambang configurable per outlet (`fraud_rules` setting);
cek tiap tutup shift + rangkuman malam (gabung PRD laporan WA);
daftar temuan di `/app/audit-logs` (filter "anomali"); uji tiap aturan.
OUT: pemblokiran otomatis, skor ML, deteksi kolusi multi-kasir.

## 4. Aturan (v1, deterministik)
| # | Aturan | Default ambang |
|---|---|---|
| F1 | Rasio void (batal/hapus item) per kasir per hari | >5% dari item |
| F2 | Rasio diskon manual per kasir per hari | >10% dari omzet kasir |
| F3 | Selisih kas shift (abs) | >Rp50 rb |
| F4 | Food cost hari vs rata-rata 7 hari | naik >3 poin |

Sumber data: jurnal (sudah jadi basis laporan — anti-tamper UI),
`AuditLog`, shift reconciliation. Semua aturan murni hitung ulang server-side.

## 5. Perubahan teknis
- `FraudDetectionService::scan(outlet, date): Finding[]` — murni, testable.
- Dipanggil saat shift tutup + scheduler malam; temuan → `audit_logs`
  (`action=anomaly.*`) + WA ke owner (gabung 1 pesan/hari/kasus).
- Setting ambang di `/app/settings-general` (bagian Fraud), validasi range.
- Anti-noise: alert yang sama tidak diulang <24 jam; tombol "tandai ditindak".
- Test: `FraudAlertTest` — tiap aturan + ambang + anti-duplikat + outlet isolation.

## 6. Kriteria terima
- Simulasi kasir nakal di staging memicu alert <15 menit dengan struk benar.
- Nol false-positive pada data normal 7 hari (tuning ambang).

## 7. Risiko
- Ambang terlalu sensitif → mulai longgar (default di atas), sediakan preset
  "ketat/normal/longgar".
- Privasi staf → pesan hanya ke owner/manager, bukan broadcast.
