# BACKUP & RESTORE GUIDE — POS Resto v2.29

## 1. Matriks retensi (3 lapis — jangan andalkan satu)

| Lapis | Mekanisme | Jadwal | Retensi | Lokasi |
|---|---|---|---|---|
| A. Scheduler Laravel | `pos:backup-database` (02:00) | harian | 30 file `.sql` terakhir | `storage/app/backups/` |
| B. Cloud | `pos:cloud-backup` (03:00) | harian | sesuai bucket S3 | S3/offsite |
| C. OS-level (utama untuk restore) | cron `mysqldump` + `tar storage` | harian | **7 harian + 4 mingguan** | `/var/backups/` **+ salinan offsite** |

Lapis C wajib disalin offsite (server berbeda/NAS/S3) — backup di disk yang
sama dengan server bukan backup. Lapis A/B melengkapi, bukan mengganti C.

## 2. Backup manual

```bash
mysqldump -u root -p posresto | gzip > /var/backups/posresto-$(date +%F).sql.gz
tar -czf /var/backups/posresto-storage-$(date +%F).tgz -C /var/www/posresto storage/app/public
```

## 3. Restore (terverifikasi: 145 tabel cocok, 7 Des 2026)

```bash
mysql -u root -p -e "CREATE DATABASE posresto_restore CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
zcat /var/backups/posresto-YYYY-MM-DD.sql.gz | mysql -u root -p posresto_restore
```

Verifikasi di DB restore (JANGAN langsung timpa produksi):

1. `php artisan migrate:status` — `Ran` semua, tanpa `Pending`.
2. Login, buka 1 order lama, cek jurnalnya seimbang (`debit = kredit`).
3. Cek laporan 1 hari vs struk sampel.

Bila OK, arahkan produksi (`DB_DATABASE=posresto_restore` setelah rename,
atau dump ulang ke DB produksi di jam sepi). **Jangan restore ke DB produksi
tanpa verifikasi.**

## 4. Catatan

- `APP_KEY` **jangan diganti** — lock lisensi (`storage/app/.license.lock`) terikat `HKDF(APP_KEY:domain)`. Regenerate = pairing ulang.
- Backup `storage/app/public` (logo, foto menu, lampiran) wajib ikut — DB saja tidak cukup.
- Uji restore **minimal 1x sebulan** (jadwalkan + catat hasilnya).
