# Fase 6 — Fitur belanja ✅

## Tujuan
Melengkapi pengalaman belanja: voucher, wishlist, ulasan, dan notifikasi.

## Batasan
**In scope**
- `vouchers` tingkat platform: kode, tipe %/nominal, minimal belanja, kuota, periode. Dipakai saat checkout.
- Wishlist customer.
- Ulasan & rating, hanya untuk item dari order `completed` dan sekali per item.
- Email notifikasi perubahan status pesanan (customer dan seller), lewat antrean `database`.

**Out of scope**
- Voucher khusus per seller.
- Notifikasi WhatsApp otomatis.

## Checklist
- [x] Voucher (admin CRUD + penerapan di checkout).
- [x] Wishlist.
- [x] Ulasan & rating + rata-rata di **halaman detail** produk (rating di kartu katalog menyusul di Fase 7, I-30).
- [x] Notifikasi email.
- [x] Tes: voucher kedaluwarsa / kuota habis / di bawah minimal belanja, ulasan tanpa pembelian ditolak, `Notification::fake()`.
- [x] Pint + test hijau.

## Catatan
- Detail implementasi ada di [../progress.md](../progress.md) entri L6.
- Voucher mengubah total yang dikirim ke Midtrans (`item_details` per order sudah dikurangi diskon). Perlu ikut dicek saat uji sandbox asli (I-23).

## Kriteria selesai
- ✅ Voucher valid mengurangi total. Customer yang sudah membeli bisa memberi ulasan.
