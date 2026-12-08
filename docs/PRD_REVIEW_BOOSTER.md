# PRD — Review Booster (Google Review + Komplain Privat)

Status: DRAFT · Prioritas: P1 (Gelombang 1) · Estimasi: 5–6 hari

## 1. Tujuan
Menaikkan rating Google (tamu puas didorong ke publik, tamu kecewa
ditampung privat) dan memberi owner daftar komplain yang bisa ditindak.

## 2. User story
- Sebagai tamu selesai bayar, saya scan QR di struk → kasih bintang.
  Bintang 4–5 → diarahkan ke Google Review outlet. Bintang 1–3 → form
  komplain singkat (masalah: rasa/pelayanan/kebersihan/lainnya + teks).
- Sebagai owner, saya lihat komplain masuk di dashboard + notifikasi,
  dan rating Google naik tanpa insentif palsu.

## 3. Ruang lingkup
IN: halaman publik `/r/{kode}` (tanpa login, throttle ketat); routing
bintang; link Google Review per outlet (setting); inbox komplain +
status tindak lanjut; widget ringkasan (ulasan minggu ini, % puas);
QR di template struk 80mm.
OUT: balasan otomatis ke Google, analisis sentimen ML, insentif reviewer.

## 4. Alur
1. Struk cetak QR `https://domain/r/{outlet}` (+ order_id opsional).
2. Tamu pilih 1–5 bintang → 4–5: tombol “Ulas di Google” (deep link);
   1–3: form 3 kolom → simpan `guest_reviews` (anonim, outlet, order opsional).
3. Komplain baru → notifikasi + WA owner (ringkas, maks 1x30 menit).
4. Owner tandai “ditindaklanjuti” + catatan internal.

## 5. Perubahan teknis
- Migrasi `guest_reviews` (outlet, rating, kategori, pesan, order_id nullable,
  status, handled_by, handled_at).
- `ReviewController` publik (throttle 30/menit, anti-spam: maks 3/hari/IP+outlet).
- Template struk: QR + teks “Puas? Scan & ulas kami”.
- Dashboard widget + filter inbox; anti-palsu: 1 order = 1 ulasan
  (token unik per struk bila memungkinkan).
- Test: `ReviewBoosterTest` — routing bintang, throttle, isolasi outlet,
  1-order-1-ulasan, notifikasi.

## 6. Kriteria terima
- Tamu non-teknis selesai dalam <60 detik; QR struk terpindai di cetak 80mm.
- Google link benar per outlet; komplain 1–3 bintang TIDAK bocor ke publik.

## 7. Risiko
- Ulasan palsu kompetitor → throttle + pola IP + moderasi hapus.
- Kebijakan Google (insentif dilarang) → tanpa imbalan, murni ajakan.
