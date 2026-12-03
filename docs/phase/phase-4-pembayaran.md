# Fase 4 — Pembayaran (Midtrans sandbox) ⬜

## Tujuan
Satu checkout dibayar sekali lewat Midtrans Snap (sandbox), dan status pesanan diperbarui otomatis.

## Batasan
**In scope**
- Interface `PaymentGateway` + `MidtransGateway` (pakai `Http::`, tanpa SDK tambahan).
- Config `MIDTRANS_SERVER_KEY`, `MIDTRANS_CLIENT_KEY`, `MIDTRANS_IS_PRODUCTION=false`.
- Webhook `POST /payment/notification`: tanpa CSRF, verifikasi `signature_key`, idempoten.
- Alur status: `pending_payment → paid → processing → shipped → delivered → completed`, plus `cancelled` / `expired`.
- Stok dikembalikan bila pembayaran expire atau gagal.
- Seller mengubah status dan mengisi nomor resi. Customer menekan "pesanan diterima".

**Out of scope**
- Mode production / akun merchant asli.
- Refund otomatis.

## Checklist
- [ ] Service gateway + config.
- [ ] Tombol bayar (Snap popup) di halaman pesanan.
- [ ] Controller webhook + verifikasi signature.
- [ ] Transisi status pesanan (seller dan customer).
- [ ] Pengembalian stok saat expire.
- [ ] Tes: signature valid/invalid, notifikasi ganda (idempoten), stok kembali, transisi status ilegal ditolak.
- [ ] Pint + test hijau.

## Kriteria selesai
- Pembayaran di simulator sandbox mengubah semua order dalam checkout menjadi `paid`.
