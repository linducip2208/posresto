# UPGRADE GUIDE — POS RESTO

## Antar versi (mis. 2.x → 2.y)
1. Backup penuh (lihat BACKUP_RESTORE.md).
2. `git fetch origin && git status -sb` (harus bersih).
3. `git pull --rebase --autostash`.
4. `composer install --no-dev --optimize-autoloader`.
5. `php artisan migrate --force` — migrasi resto selalu aditif dengan
   guard; instalasi lama langsung naik tanpa langkah manual.
6. `php artisan db:seed --class=RestaurantStarterSeeder --force` (idempotent;
   menambah tipe order/stasiun/meja/modifier yang belum ada).
7. `npm install && npm run build` bila aset berubah.
8. `php artisan optimize:clear && php artisan view:cache`.
9. Verifikasi: login, 1 order dine-in, KDS, laporan resto.

## Rollback
`git revert <commit>` + `migrate:rollback --step=N` (hati-hati: data
transaksi baru ikut hilang). Untuk rilis besar, pulihkan dari backup.
