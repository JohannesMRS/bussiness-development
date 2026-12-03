# Fase 8 — Dashboard ✅

## Tujuan
Admin dan seller bisa memantau penjualan dan mengelola operasional dari dashboard.

## Batasan
**In scope**
- Admin: GMV, jumlah pesanan, total komisi, grafik penjualan, serta kelola voucher, payout, kategori, dan brand.
- Seller: pesanan masuk (input resi), stok varian (peringatan stok menipis), saldo, dan ringkasan penjualan.

**Out of scope**
- Export ke Excel/PDF (catat di issue bila dibutuhkan).
- Analitik eksternal.

## Checklist
- [x] Query agregat (hindari N+1).
- [x] Dashboard admin.
- [x] Dashboard seller.
- [x] Tes: angka ringkasan sesuai data, seller hanya melihat datanya sendiri.
- [x] Pint + test hijau.

## Catatan
- Logika dikerjakan sebagai L7; detail di [../progress.md](../progress.md).
- Grafik penjualan sementara berupa tabel batang polos; versi grafik dan styling di Fase 7.
- Pengelolaan voucher (L6), payout (L5), kategori, brand, dan moderasi ulasan (L7) sudah ada.

## Kriteria selesai
- ✅ Angka di dashboard cocok dengan data pesanan. Seller tidak bisa melihat data seller lain.
