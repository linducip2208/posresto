# Restaurant Deployment — POS RESTO

Mengikuti `DEPLOYMENT.md` §13 (server `/var/www/pos-retail`, Nginx +
PHP 8.3 FPM + Supervisor). Tambahan resto:

1. `git pull --rebase --autostash` (jangan force-push main).
2. `composer install --no-dev --optimize-autoloader`.
3. `php artisan migrate --force` — 3 migrasi resto aman di-upgrade
   (guard kolom/tabel; instalasi lama tetap jalan).
4. `php artisan db:seed --class=RestaurantStarterSeeder --force`
   (idempotent; boleh dijalankan ulang).
5. `npm install && npm run build` bila ada perubahan `resources/`.
6. `php artisan optimize:clear && php artisan view:cache`.
7. Scheduler: tambahkan pemanggil `KitchenService::flagDelayed`
   tiap 5 menit (command/schedule menyusul; manual via tinker bisa).
8. PWA: bila ubah `public/sw.js`, naikkan `CACHE_NAME`.
9. Lisensi: `APP_KEY` jangan di-regenerate pasca-pairing; cek
   `php artisan license:status`.
