# Fase 3 — Keranjang & checkout ⬜

## Tujuan
Customer bisa memasukkan varian ke keranjang, mengisi alamat, memilih kurir per seller, lalu membuat pesanan.

## Batasan
**In scope**
- `carts` / `cart_items`. Keranjang guest disimpan di session dan digabung saat login.
- `addresses` milik customer (ID wilayah RajaOngkir). `origin_city_id` untuk seller.
- Ongkir via RajaOngkir di belakang interface `ShippingRateProvider`.
- `checkouts` → `orders` (satu per seller) → `order_items` (snapshot nama, varian, harga).
- Stok dikunci dan dikurangi di dalam transaksi DB.
- Halaman customer `/akun`: daftar alamat, riwayat pesanan, detail pesanan.

**Out of scope**
- Pembayaran sungguhan. Status berhenti di `pending_payment` (Fase 4).
- Voucher (Fase 6). Komisi (Fase 5).

## Checklist
- [ ] Migration dan model: Cart, CartItem, Address, Checkout, Order, OrderItem.
- [ ] Service keranjang (tambah, ubah qty, hapus, gabung guest → user).
- [ ] `ShippingRateProvider` + implementasi RajaOngkir + config `.env`.
- [ ] Alur checkout dan pemecahan pesanan per seller.
- [ ] Halaman `/akun` (alamat, pesanan).
- [ ] Tes: stok tidak cukup, pesanan terpecah per seller, customer tidak bisa melihat pesanan orang lain, `Http::fake()` untuk ongkir.
- [ ] Pint + test hijau.

## Kriteria selesai
- Keranjang berisi produk dari 2 seller menghasilkan 1 checkout dan 2 order, masing-masing dengan ongkirnya sendiri.
