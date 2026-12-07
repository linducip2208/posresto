# DEVELOPMENT ROADMAP — setelah finalisasi ini

## Sekarang (tanpa blokir eksternal) — SELESAI
P0 keamanan/integritas, P1 race/auth, P2 KDS/QR/webhook/laporan-cap, P3 throttle/cache.

## Menunggu eksternal (berurutan begitu tersedia)
1. Chrome + server lokal → `npm run qa:browser` 3 viewport.
2. 2 perangkat + printer dapur → uji KDS paralel + KOT cetak.
3. HP Android → install PWA, QR cetak, mode offline kasir.
4. Kredensial gateway sandbox → payment create/status/webhook live.
5. Chef → resep riil + validasi food cost.
6. Staging berisi → uji beban + rotasi log + backup/restore live.

## Berikutnya (fitur, bila diminta bisnis + justifikasi)
- P&L konsolidasi otomatis; impor massal non-menu; geofence zona;
  tracking QR real-time (websocket); sequence nomor dokumen terpusat.
