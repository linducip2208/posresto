# REPOSITORY INVENTORY — POS RESTO (2026-12-06)

Stack terdeteksi dari kode (bukan docs): Laravel 13, PHP ^8.3, MySQL 8,
Sanctum API, Blade + Tailwind 4 + Alpine + Vite, PWA (manifest/sw),
tanpa Filament/Livewire (dibuang v2.13.0), PDF dompdf, barcode picqer.

| Area | Isi | Lokasi |
|---|---|---|
| Models | 120+ (88 retail + ~35 resto) | app/Models |
| Controllers web | ~30 (Tillora + Restaurant + QR + Portal) | app/Http/Controllers |
| Controllers API v1 | ~30 + Concerns/ShopApi | app/Http/Controllers/Api/V1 |
| Services | 25 (Checkout, Kitchen, Table, Recipe, Journal, PaymentGateway...) | app/Services |
| Middleware | RequirePair(web/api), RedirectAdminToTillora, OutletScope, HasOutletScope | app/Http/Middleware, app/Scopes, app/Traits |
| Events/Listeners | OrderCreated (broadcast; tanpa queued listener domain) | app/Events |
| Jobs/Commands | 20+ artisan (scheduler tiap menit–harian) | app/Console/Commands, routes/console.php |
| Migrations | 82 (72 warisan + 10 resto 2026-12-05/06) | database/migrations |
| Seeders | RolePermission, DemoData, RestaurantStarter (idempotent) | database/Seeders |
| Views | ~230 blade (Tillora /app/*, portal, qr, auth, blog) | resources/views |
| Routes | web ±520 baris, api v1 ±200 baris, 39 rute resto (22 web + 17 API) | routes/ |
| Tests | 464 (Feature 460+, Unit 3) PHPUnit 12 sqlite | tests/ |
| Docs | RESTAURANT_*, docs/audit/*, panduan komersial (8), README, DEPLOYMENT root | docs/ |
| Mobile | TIDAK ADA di repo (repo terpisah posretailflutter) | — |

Duplikat/dihapus: Filament dibuang total; `users-roles` → redirect; tidak ada
duplikat logika resto-vs-retail yang hidup berdampingan (reuse + perluasan).
Dead route: tidak ditemukan (audit halaman menjangkau semua GET /app/*).
