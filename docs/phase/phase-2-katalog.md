# Fase 2 — Katalog sepatu & hoodie ✅

## Tujuan
Data produk mendukung kebutuhan toko sepatu dan hoodie: brand, varian ukuran + warna dengan stok, galeri foto, dan size chart.

## Batasan
**In scope**
- Seeder kategori: Sneakers, Casual Shoes, Hoodie, Zip Hoodie, Crewneck. Seeder produk dan seller dummy diganti dengan tema baru.
- Tabel `brands`, `product_images`, `product_variants` (size, color, color_hex, sku, stock, price_override), `size_charts`.
- Kolom `products`: `brand_id`, `gender`, `material`, `compare_at_price`, `weight_grams`.
- Menghapus alur fee listing dan `payment_proof` produk. Approve dan featured dari admin tetap ada.
- Form seller: multi-upload gambar dan editor varian (Alpine).
- Detail produk: galeri, pilih ukuran/warna, modal size chart, info stok.
- Katalog: filter (kategori, brand, ukuran, warna, gender, harga), sort, search.

**Out of scope**
- Tombol "Tambah ke keranjang" yang berfungsi (Fase 3).
- Voucher (Fase 6). Redesign visual (Fase 7).

## Checklist
- [x] Migration dan model: Brand, ProductImage, ProductVariant, SizeChart (+ factory).
- [x] Hapus fee listing dan `payment_proof` (controller, request, view, tes `SellerProductWorkflowTest`).
- [x] Seeder bertema sepatu & hoodie.
- [x] CRUD varian dan gambar di dashboard seller dan admin.
- [x] Halaman detail: galeri + daftar varian dengan stok + size chart. (Pemilih varian untuk "tambah ke keranjang" dibuat di L3.)
- [x] Filter, sort, dan search katalog.
- [x] Tes: otorisasi varian/gambar milik seller lain, filter katalog, stok tidak boleh negatif.
- [x] Pint + test hijau.

## Catatan
- Detail implementasi dan keputusan ada di [../progress.md](../progress.md) entri L2.
- Size chart kategori untuk sementara hanya dari seeder; UI admin untuk kategori, brand, dan size chart masuk L7 (I-13).

## Kriteria selesai
- Seller bisa membuat produk dengan ≥1 varian dan ≥1 gambar.
- Pengunjung bisa memfilter "Sneakers ukuran 42 warna hitam" dan melihat stok per varian.
