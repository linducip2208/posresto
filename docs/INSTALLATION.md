# INSTALLATION — POS RESTO

1. Syarat: PHP 8.3, Composer, Node 20+, MySQL 8.
2. `git clone <repo> posresto && cd posresto`
3. `composer install && npm install`
4. `cp .env.example .env && php artisan key:generate`
5. Isi DB di `.env` (`DB_DATABASE=posresto` dst; buat DB utf8mb4).
6. `php artisan migrate --force`
7. `php artisan db:seed --class=RestaurantStarterSeeder --force`
   (atau `php artisan db:seed` untuk data demo penuh + resto).
8. Buat user owner: pakai halaman register pertama / `php artisan tinker`
   (`User::create([...,'role'=>'owner'])`) lalu attach outlet via Teams.
9. `php artisan license:status` — lakukan pairing di `/__pair`.
10. `npm run build && php artisan view:cache`.
11. Jalankan: `php artisan serve` + queue (`queue:work`) + scheduler (cron
    `schedule:run` tiap menit).
