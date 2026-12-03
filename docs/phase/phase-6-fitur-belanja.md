# Fase 6 — Fitur belanja ⬜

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
- [ ] Voucher (admin CRUD + penerapan di checkout).
- [ ] Wishlist.
- [ ] Ulasan & rating + rata-rata di kartu produk.
- [ ] Notifikasi email.
- [ ] Tes: voucher kedaluwarsa / kuota habis / di bawah minimal belanja, ulasan tanpa pembelian ditolak, `Notification::fake()`.
- [ ] Pint + test hijau.

## Kriteria selesai
- Voucher valid mengurangi total. Customer yang sudah membeli bisa memberi ulasan.
