# Fase 4 — Pembayaran (Midtrans sandbox) ✅

## Tujuan
Satu checkout dibayar sekali lewat Midtrans Snap (sandbox), dan status pesanan diperbarui otomatis.

## Batasan
**In scope**
- Interface `PaymentGateway` + `MidtransGateway` (pakai `Http::`, tanpa SDK tambahan).
- Config `MIDTRANS_SERVER_KEY`, `MIDTRANS_CLIENT_KEY`, `MIDTRANS_IS_PRODUCTION=false`.
- Webhook `POST /payment/midtrans/notification`: tanpa CSRF, verifikasi `signature_key`, idempoten.
- Alur status: `pending_payment → paid → processing → shipped → completed`, plus `cancelled` / `expired`. (`delivered` tidak dipakai; auto selesai dihitung dari `shipped`, sesuai logic-plan.)
- Stok dikembalikan bila pembayaran expire atau gagal.
- Seller mengubah status dan mengisi nomor resi. Customer menekan "pesanan diterima".

**Out of scope**
- Mode production / akun merchant asli.
- Refund otomatis.

## Checklist
- [x] Service gateway + config.
- [x] Tombol bayar di halaman pesanan (Snap **mode redirect**; popup `snap.js` menyusul di Fase 7, I-21).
- [x] Controller webhook + verifikasi signature.
- [x] Transisi status pesanan (seller dan customer).
- [x] Pengembalian stok saat expire.
- [x] Tes: signature valid/invalid, notifikasi ganda (idempoten), stok kembali, transisi status ilegal ditolak.
- [x] Pint + test hijau.

## Catatan
- Detail implementasi ada di [../progress.md](../progress.md) entri L4.
- Belum diuji dengan akun Midtrans sandbox asli (butuh key dari user, I-23). Semua panggilan Midtrans diuji dengan `Http::fake()`, dan alur lengkap diuji di pgsql memakai `php artisan payments:simulate`.

## Kriteria selesai
- 🟡 Pembayaran di simulator sandbox mengubah semua order dalam checkout menjadi `paid`. Sudah terbukti lewat tes dan simulasi lokal; uji dengan simulator Midtrans asli menunggu key (I-23).
