# FLUTTER AUDIT — POS RESTO v2.22.0

## Fakta repo
- **Source Flutter TIDAK ada di repo ini** (repo terpisah `posretailflutter`,
  dirujuk README). Tidak ada build/check Flutter yang bisa dijalankan di sini.
- Klaim kompatibilitas didasarkan pada: API aditif v1 (tidak ada breaking
  change sejak v2.14.0), kontrak parity terdokumentasi, dan suite API hijau.

## Yang diverifikasi dari sisi backend
- Kontrak mobile-parity (docs/API_CONTRACT_MOBILE_PARITY.md) masih berlaku.
- Endpoint yang dipakai aplikasi kasir (login, products, orders, shifts,
  payments, laporan) tidak berubah.
- Field resto baru semuanya opsional + diabaikan aman oleh client lama.
- Endpoint resto baru siap dipakai aplikasi waiter/KDS Flutter bila dibangun.

## Batasan jujur
- Tidak ada pengujian build/run Flutter (source & SDK tidak tersedia).
- Status: backend SIAP untuk integrasi; aplikasi Flutter di luar cakupan repo.
