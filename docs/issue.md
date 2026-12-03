# Issue

Daftar masalah dan pekerjaan. Pindahkan item antar bagian sesuai statusnya. Item yang selesai dicatat di [progress.md](progress.md).

---

## 🟡 Sedang dikerjakan

_(kosong. L2 selesai, menunggu user mengecek sebelum lanjut ke L3)_

## ⬜ Akan dikerjakan

- **L3** Keranjang, alamat, ongkir, checkout. Rincian di [phase/logic-plan.md](phase/logic-plan.md).
- **I-10** DB dev (pgsql) masih berisi 20 produk kampus tanpa varian. Untuk data demo sepatu & hoodie jalankan `php artisan migrate:fresh --seed`. **Ini menghapus semua data di DB dev**, termasuk 1 foto yang pernah diunggah manual di `storage/app/public/products/`. Saya tidak menjalankannya; keputusan di user.
- **I-11 (L3)** Varian yang sudah ada di pesanan tidak boleh dihapus. Sekarang `ProductService::syncVariants` menghapus varian yang dibuang dari form. Di L3 ubah menjadi `is_active = false` bila varian sudah dipakai `order_items` (kolom `is_active` sudah tersedia).
- **I-12** Filter status di `Admin\ProductController::index` masih memakai `$request->string('status')`, jadi `?status[]=x` → 500 (hanya admin). Perbaikan kecil, pola sama dengan error #6.
- **I-13 (L7)** Belum ada UI admin untuk kelola kategori, brand, dan size chart kategori (sekarang hanya lewat seeder).
- **I-14** Tukar ukuran/warna antar dua varian dalam satu kali simpan (A: 40→41 dan B: 41→40) melanggar unique index dan error 500. Kasus jarang; solusinya simpan lewat nilai sementara atau validasi dengan pesan yang jelas.
- **I-15** File bukti transfer lama di `storage/app/private/payment-proofs/` tidak lagi direferensikan. Hapus manual bila tidak dibutuhkan untuk arsip.
- **I-08 (sisa)** Copy bertema kampus di landing, Tentang Kami, dan lang (eyebrow "karya kampus", "Usaha mahasiswa Polmed", dll.) diganti di Fase 7.

## ✅ Selesai
- I-01 s.d. I-06 (L1).
- I-07 Seeder bertema sepatu & hoodie (L2).
- I-09 Pencarian `ILIKE` → `whereLike` (L2).
- I-08 (sebagian) Pesan WA produk tidak lagi menyebut BizDev HMPS MI (L2).

## ❓ Menunggu keputusan user

- ~~**Q-01**~~ ✅ Komisi 5%. Saldo seller masuk saat order selesai (auto 3 hari setelah dikirim), lalu dicairkan manual oleh admin.
- **Q-02** Login Google? (✅ Verifikasi email **wajib** sebelum checkout)
- **Q-03** Ada retur / tukar ukuran?
- **Q-04** Nama brand dan logo marketplace.
- ~~**Q-05**~~ ✅ Bug baseline diperbaiki di L1.
