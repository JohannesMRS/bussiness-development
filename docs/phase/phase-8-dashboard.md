# Fase 8 — Dashboard ⬜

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
- [ ] Query agregat (hindari N+1).
- [ ] Dashboard admin.
- [ ] Dashboard seller.
- [ ] Tes: angka ringkasan sesuai data, seller hanya melihat datanya sendiri.
- [ ] Pint + test hijau.

## Kriteria selesai
- Angka di dashboard cocok dengan data pesanan. Seller tidak bisa melihat data seller lain.
