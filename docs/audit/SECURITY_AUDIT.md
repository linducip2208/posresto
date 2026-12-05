# SECURITY AUDIT — POS RESTO v2.22.0

Metode: review kode auth/autorisasi + tes isolasi (hijau) + grep pola berisiko.

## Hasil: tidak ada temuan kritis terbuka
1. **Outlet isolation** — `HasOutletScope` + `authorizeOutlet()` di semua
   aksi web resto + `outletOrFail()` di semua endpoint API resto; tes
   lintas-outlet (menu, order, meja) menolak 403/422.
2. **IDOR** — lookup `findOrFail` selalu diikuti cek outlet; split/cancel
   item verifikasi milik order yang sama; session/table cocok outlet.
3. **Harga/jumlah dari client tidak dipercaya** — harga server, modifier
   divalidasi ke grup produk, SC % dihitung server, stok dicek terkunci.
4. **PIN waiter** — hash bcrypt, throttle 30/mnt, kelola khusus view-sistem.
5. **QR publik** — tanpa auth by-design; throttle 30/20 mnt, validasi ketat,
   anti-spam panggilan 10 mnt, tanpa data sensitif di respons.
6. **CSRF** — aktif global kecuali `qr/*` (publik); route web resto butuh auth.
7. **Mass assignment** — `$fillable` eksplisit di semua model baru.
8. **Upload** — logo/favicon disanitasi SVG (warisan v2.13.1).
9. **Webhook** — verifikasi signature existing; webhook dikecualikan license gate.
10. **Secrets** — tidak ada secret di kode; `.env` tidak di-commit.
11. **Audit trail** — `audit_logs`, `order_status_events`, kitchen events,
    stock/ingredient movements, tip distributions.
12. **Transaksi + lock** — checkout/split/cancel/session/consume dalam
    transaksi; `lockForUpdate` pada sesi & order.

## Sisa (non-kritis)
- Rate limit global API 120/mnt (bawaan) — cukup untuk tahap ini.
- Log 192 MB berisi riwayat lama; rotasi log disarankan (`logrotate`/daily).
