# RESTAURANT OPERATIONS — POS RESTO (manajer)

## Buka hari
Cek floor plan (meja available), KDS kosong, shift dibuka, stok kritis
(`/app/low-stock-alerts`), reservasi hari ini.

## Turtle (alur layanan)
Reservasi/walk-in → duduk → order (waiter/QR) → KDS → saji → bill
(split/merge bila perlu) → bayar → tutup sesi → meja available.

## Aturan keras sistem
- 1 meja = 1 sesi open (ditolak ganda, anti-race terkunci).
- Tutup sesi ditolak bila order aktif.
- Stok minus ditolak kecuali bahan diset `allow_negative`.
- Bahan kedaluwarsa dilewati otomatis (FEFO).
- Harga selalu dari server; modifier wajib tervalidasi.

## Tutup hari
Tutup semua sesi → tutup shift (rekonsiliasi kas) → cek laporan resto
(`/app/resto-reports`) → catat waste → bagi tip bila ada.

## Peran & PIN
Aktifkan PIN waiter per outlet bila perangkat dipakai bersama
(menu Resto → PIN). PIN kelola khusus view-sistem.
