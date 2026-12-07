# LICENSE GUIDE — POS Resto v2.29 (Standalone, White-Label v3)

Aturan bisnis lengkap: `docs/LICENSE_BUSINESS_RULES.md`. Dokumen ini =
panduan operasional. Model: **1 lisensi = 1 domain = 1 instalasi = 1 brand =
multi-outlet. Bukan langganan, bukan multi-tenant, tidak ada paket bertingkat.**

## 1. Aktivasi

1. Pastikan `APP_KEY` sudah final (`php artisan key:generate` **sebelum** pairing).
2. Buka `https://domain-anda/__pair`, masukkan license key pembelian.
3. Server (`LICENSE_SERVER_URL`) membalas payload RSA; klien verifikasi lalu
   menulis `storage/app/.license.lock` (AES-256-GCM, kunci `HKDF(APP_KEY:domain)`).
4. Cek: `php artisan license:status [--domain=...] [--json]`.

## 2. Operasional harian

- Gate (`RequirePair` web + `RequirePairApi`) membaca **file lock lokal** tiap request — **transaksi kasir/QR/KDS tidak memanggil server lisensi per struk**.
- Heartbeat ke server tiap 24 jam. Bila server tidak terjangkau: aplikasi tetap jalan selama **grace 7 hari** (`LICENSE_HEARTBEAT_GRACE`), lalu lock dihapus → pairing ulang.
- Perintah cabut (revoke) dari server menghapus lock segera.
- Pindah domain/server = pairing ulang (lock terikat domain + `APP_KEY`).

## 3. Offline & darurat

| Kondisi | Efek |
|---|---|
| Internet putus / server lisensi mati (< 7 hari) | **Kasir tetap jalan normal** (lock lokal valid) |
| Grace 7 hari habis tanpa heartbeat sukses | Aplikasi terkunci ke `/__pair` (web) / 403 (API) sampai heartbeat sukses |
| `APP_KEY` regenerate / lock dicopy ke domain lain | Lock tidak terbuka → pairing ulang |
| File lock hilang/korup | Sama seperti belum pairing → `/__pair` |

**Kebijakan: kegagalan server aktivasi tidak boleh menghentikan transaksi
pelanggan berlisensi sah — grace 7 hari adalah implementasinya. Jangan
mengecilkan grace tanpa persetujuan tertulis.**

## 4. Troubleshooting

| Gejala | Sebab provável | Aksi |
|---|---|---|
| Redirect ke `/__pair` setelah ganti `.env` | `APP_KEY`/domain berubah | pairing ulang |
| API 403 `LICENSE_REQUIRED` | belum pairing / lock kedaluwarsa | `license:status --json`, pairing |
| Heartbeat gagal terus | firewall/DNS ke `LICENSE_SERVER_URL` | allowlist outbound 443; cek log |
| Demo login tampil di produksi | `POS_DEMO_MODE=true` | `false` + `pos:disable-demo-accounts --force` |

## 5. Kepatuhan produksi

- `LICENSE_DEV_BYPASS=false` (fail-closed; bypass hanya `local/testing`).
- `.env` (berisi key) tidak di-commit; backup `.env` terpisah dari backup DB.
- Nonaktifkan akun demo (`pos:disable-demo-accounts --force`) kecuali presentasi terawasi.
