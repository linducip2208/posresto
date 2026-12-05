# MASTER AUDIT — POS RESTO v2.22.0

Tanggal: 2026-12-06. Repo: `linducip2208/posresto`, branch `main`.
Baseline transformasi: v2.14.0 (retail) → v2.22.0 (resto).
DB: `posresto`, 143 tabel. Suite: 450 tests / 2015 assertions, hijau.

Metode: baca kode + migrasi + eksekusi suite penuh + kueri integritas
(0 orphan) + review log (nol error kode kini; error lama era Filament).

Ringkasan skor modul (0–10, bukti di FEATURE_MATRIX.md):
- Kasir & order resto: 9 — channel, modifier, SC/tip, snapshot, idempotency, KDS+resep otomatis, batal item. Kurang: edit qty item pending.
- Meja & sesi: 9 — open/transfer/merge/close terkunci transaksi; QR call waiter/bill. Kurang: drag-and-drop denah visual.
- KDS: 9 — multi-stasiun, parsial, recall, delayed, cancel-otomatis. Kurang: KOT print fisik (boundary siap).
- Menu/modifier/kombo: 8 — CRUD web+API, channel price, availability enforcement. Kurang: impor massal menu.
- Resep & costing: 9 — versi, sub-resep, FIFO/FEFO, waste, food cost teoritis vs aktual.
- Inventori & purchasing: 8 — reuse teruji + ledger bahan + batch. Kurang: UI transfer bahan antar outlet (produk ada).
- Delivery: 8 — ongkir flat, kurir, status; webhook marketplace reuse. Kurang: zona tarif, integrasi provider (sengaja tidak difabrikasi).
- Keuangan & laporan: 8 — reuse jurnal + laporan resto baru. Kurang: P&L konsolidasi otomatis.
- QR ordering: 8 — menu, modifier, call waiter, bill, anti-spam. Kurang: pelacakan status real-time (polling manual).
- Keamanan: 9 — outlet-check di semua aksi, throttle PIN/QR, tanpa secret hardcoded.
- Kinerja: 8 — cap laporan 93 hari, paginasi API, lock transaksi. Belum uji beban.
- Komersial: 7 — lisensi v3, PWA+shortcut, docs; butuh QA browser & perangkat fisik.

Tidak ada P0 terbuka. Sisa: butuh Chrome/perangkat fisik/kredensial gateway.
