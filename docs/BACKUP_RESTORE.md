# BACKUP & RESTORE — POS RESTO

## Backup (jadwalkan harian via cron OS, di luar scheduler Laravel)
```bash
mysqldump -u root -p posresto | gzip > /var/backups/posresto-$(date +%F).sql.gz
tar -czf /var/backups/posresto-storage-$(date +%F).tgz -C /var/www/pos-retail storage/app/public
```
Simpan 7 harian + 4 mingguan di lokasi berbeda dari server.

## Restore
```bash
mysql -u root -p -e "CREATE DATABASE posresto_restore CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
zcat /var/backups/posresto-YYYY-MM-DD.sql.gz | mysql -u root -p posresto_restore
```
Verifikasi: `migrate:status` hijau, login, buka 1 order, cek laporan.
Ganti DB bila OK (`DB_DATABASE`), jangan timpa produksi tanpa verifikasi.

## Catatan
- `APP_KEY` jangan diganti (lock lisensi terikat).
- Scheduler Laravel (`pos:backup-database`) melengkapi, bukan mengganti
  backup OS-level di atas.
