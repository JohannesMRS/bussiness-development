# Fase 3 — Keranjang & checkout ✅

## Tujuan
Customer bisa memasukkan varian ke keranjang, mengisi alamat, memilih kurir per seller, lalu membuat pesanan.

## Batasan
**In scope**
- `carts` / `cart_items`. Keranjang guest disimpan di session dan digabung saat login.
- `addresses` milik customer (ID wilayah RajaOngkir). Asal pengiriman seller (`origin_destination_id`, `origin_label`).
- Ongkir via RajaOngkir di belakang interface `ShippingRateProvider`.
- `checkouts` → `orders` (satu per seller) → `order_items` (snapshot nama, varian, harga).
- Stok dikunci dan dikurangi di dalam transaksi DB.
- Halaman customer `/akun`: daftar alamat, riwayat pesanan, detail pesanan.

**Out of scope**
- Pembayaran sungguhan. Status berhenti di `pending_payment` (Fase 4).
- Voucher (Fase 6). Saldo dan payout seller (Fase 5). Komisi 5% sudah **dihitung dan disimpan** di setiap order sesuai logic-plan, tapi belum dikreditkan ke mana pun.

## Checklist
- [x] Migration dan model: Cart, CartItem, Address, Checkout, Order, OrderItem.
- [x] Service keranjang (tambah, ubah qty, hapus, gabung guest → user).
- [x] `ShippingRateProvider` + implementasi RajaOngkir + config `.env`.
- [x] Alur checkout dan pemecahan pesanan per seller.
- [x] Halaman `/akun` (alamat, pesanan).
- [x] Tes: stok tidak cukup, pesanan terpecah per seller, customer tidak bisa melihat pesanan orang lain, `Http::fake()` untuk ongkir.
- [x] Pint + test hijau.

## Catatan
- Detail implementasi ada di [../progress.md](../progress.md) entri L3.
- Tanpa API key RajaOngkir, aplikasi memakai `FlatShippingRateProvider` (8 wilayah contoh, tarif tetap). Format respons ongkir RajaOngkir belum diuji dengan key asli (I-16).
- Stok dikurangi saat pesanan dibuat. Pengembalian stok untuk checkout yang tidak dibayar dikerjakan di L4 (I-18).

## Kriteria selesai
- ✅ Keranjang berisi produk dari 2 seller menghasilkan 1 checkout dan 2 order, masing-masing dengan ongkirnya sendiri (`CheckoutTest`, dan smoke test di pgsql).
