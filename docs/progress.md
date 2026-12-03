# Progress

Log progres pivot: marketplace kampus → marketplace sepatu & hoodie casual (estetik).
Entri terbaru ada di paling atas. Status per fase lihat [phase/README.md](phase/README.md).

---

## 2026-12-03 — L2 selesai (Fase 2 ✅)

### L2 — Katalog: brand, varian, gambar, size chart ✅
- **Skema baru:** `brands`, `product_images` (galeri berurutan, maks 6), `product_variants` (ukuran, warna, stok, harga khusus, SKU otomatis, unik per produk+ukuran+warna), `size_charts` (per kategori, bisa ditimpa per produk). Kolom produk baru: `brand_id`, `gender`, `material`, `compare_at_price`, `weight_grams`.
- **Dihapus:** fee listing (`fee_amount`), bukti transfer (`payment_proof`, 2 route unduh, info rekening, `Product::calculateFee`), dan `image_url` (dipindah ke `product_images`).
- **`App\Services\Catalog\ProductService`:** satu tempat untuk membuat, mengubah, dan menghapus produk, dipakai controller seller dan admin. Gambar, varian, dan size chart disimpan dalam satu transaksi DB. File yang sudah terunggah dihapus lagi bila transaksi gagal, dan file lama dihapus setelah commit.
- **Aturan review (berubah):** edit oleh seller pada produk *approved* kembali ke *pending* hanya bila nama, deskripsi, kategori, brand, gender, bahan, atau foto berubah. **Harga, stok, dan varian tidak lagi memicu review** (dulu harga memicu review karena terkait fee). Edit apa pun pada produk *rejected* mengirimnya ulang. Edit oleh admin tidak mengubah status.
- **Validasi:** min 1 dan maks 6 foto (termasuk saat menghapus foto), min 1 varian, kombinasi ukuran+warna tidak boleh dobel, harga coret harus lebih besar dari harga, format size chart dicek. Seller tidak bisa memakai `id` varian atau foto milik produk lain. Kepemilikan dicek di `UpdateProductRequest::authorize()`, jadi produk seller lain tetap 404 sebelum validasi berjalan.
- **Katalog:** filter kategori, brand, gender (pria/wanita ikut menampilkan unisex), ukuran dan warna (harus pada varian aktif yang sama dengan stok > 0), rentang harga, urutan, serta pencarian judul/brand/nama toko memakai `whereLike` (portabel pgsql/sqlite). Input aneh diabaikan.
- **Halaman produk:** galeri, harga coret, brand/gender/bahan, daftar varian dengan sisa stok atau "habis", dan size chart. Tombol WA menjadi "Tanya seller" (pesan WA tidak lagi menyebut BizDev HMPS MI).
- **Form produk:** satu partial `resources/views/partials/product-form.blade.php` untuk 4 halaman (create/edit seller dan admin), dengan editor varian Alpine, multi-upload, checkbox hapus foto, dan textarea size chart. Detail admin/seller memakai `partials/product-inventory.blade.php`.
- **Seeder:** 5 kategori + size chart, 6 brand fiktif, 6 toko, 1 customer demo (`customer@bizdev.test`), 13 produk dengan 105 varian (24 habis).
- **DB dev (pgsql):** migration dijalankan **tanpa** `migrate:fresh`. 20 produk lama tetap ada dengan 60 foto, tapi tanpa varian, jadi tampil sebagai belum ada stok. Lihat [issue.md](issue.md) I-10.
- **Tes: 71/71 lulus.** Baru: `SellerProductWorkflowTest` (ditulis ulang, 16 tes), `CatalogFilterTest` (8 tes), `ProductMassAssignmentTest` (pengganti `ProductFeeTest`). Uji mutasi: mematikan aturan review atau cek kepemilikan membuat 3 tes gagal. Smoke test pgsql dan sqlite hasil seed: semua halaman publik 200.

**File baru:** `app/Enums/Gender.php`, `app/Models/{Brand,ProductImage,ProductVariant,SizeChart}.php`, `app/Services/Catalog/ProductService.php`, `app/Http/Controllers/Concerns/ProvidesProductFormOptions.php`, 6 migration `2026_12_03_0408*`, factory Product/Category/Brand/ProductImage/ProductVariant/SizeChart, `database/seeders/BrandSeeder.php`, `resources/views/partials/{product-form,product-inventory}.blade.php`, `tests/Feature/CatalogFilterTest.php`
**File berubah:** `app/Models/{Product,Category}.php`, `app/Http/Controllers/{CatalogController,SellerDirectoryController,Seller/ProductController,Admin/ProductController}.php`, `app/Http/Requests/{Store,Update}ProductRequest.php`, `routes/web.php`, `config/bizdev.php`, `.env.example`, view produk admin/seller/publik, `lang/{id,en}/public.php`, semua seeder, tes produk
**File dihapus:** `resources/views/public/partials/product-card.blade.php` (tidak dipakai), `tests/Unit/ProductFeeTest.php`

---

## 2026-12-03 — L1 selesai (Fase 1 ✅)

Mulai sekarang logika dikerjakan lebih dulu sesuai [phase/logic-plan.md](phase/logic-plan.md). Keputusan baru: komisi 5%, batas bayar 24 jam, auto selesai 3 hari setelah dikirim, dan checkout wajib email terverifikasi.

### L1 — Role customer + auth ✅
- Semua referensi `major` / `MAJORS` dihapus (controller, 3 FormRequest, 8 view, lang, seeder, tes). Filter prodi di katalog dibuang, akan diganti filter baru di L2.
- Migration `2026_12_03_034449` dijalankan di pgsql. Constraint `users_role_check` sekarang `admin|seller|customer` dengan default `customer`, dan kolom `major` hilang. Rollback juga sudah diuji.
- Registrasi publik dibuka (`/register`, throttle 6/menit). User baru selalu `customer`; kiriman `role` dari form diabaikan. Email verifikasi dikirim.
- `User implements MustVerifyEmail`. Ditambah helper `User::homeRoute()` dan `User::accountRoute()`.
- Redirect berdasarkan role setelah login, registrasi, verifikasi email, dan konfirmasi password. Customer kembali ke halaman tujuan (`intended`).
- Navbar publik: tamu melihat Masuk/Daftar, user login melihat Akun saya/Keluar. Navbar dashboard tidak lagi menampilkan menu seller ke customer.
- Halaman login: copy tidak lagi "Admin/Seller", ditambah link Daftar. Halaman register ditulis ulang (fungsional).
- Bug baseline diperbaiki: route `dashboard` yang hilang, `ExampleTest`, dan role factory (lihat [error.md](error.md) #1).
- Tes: **52/52 lulus**. Baru: `CustomerAccessTest`, `RegistrationTest` (ditulis ulang), dan 2 tes redirect customer di `AuthenticationTest`. Smoke test di pgsql: `/`, `/katalog`, `/penjual`, `/login`, `/register` semuanya 200.

**File berubah:** `app/Models/User.php`, `app/Http/Controllers/{CatalogController,Admin/SellerController}.php`, `app/Http/Controllers/Auth/{AuthenticatedSession,RegisteredUser,VerifyEmail,EmailVerificationPrompt,EmailVerificationNotification,ConfirmablePassword}Controller.php`, `app/Http/Requests/{Store,Update}SellerRequest.php`, `ProfileUpdateRequest.php`, `routes/auth.php`, `resources/views/auth/{login,register}.blade.php`, `resources/views/layouts/{public,navigation}.blade.php`, view admin/seller, katalog, penjual, dan profil, `lang/{id,en}/public.php`, `database/seeders/UserSeeder.php`, `database/factories/UserFactory.php`, tes di `tests/Feature/**`

---

## 2026-12-03

### Fase 0 — Persiapan ✅
- `php artisan boost:update` membuat ulang `AGENTS.md`. Aturan lama (katalog kampus, tanpa transaksi, tanpa login pembeli, dilarang menambah paket) sudah hilang, karena file sumbernya `.ai/guidelines/phase1.md` dan `phase2.md` memang sudah dihapus.
- Dicek: ejaan `bussiness_*` di tabel `users` **disengaja**, jadi tidak diubah (lihat [error.md](error.md) #3).
- Baseline tes: 31 lulus dan 11 gagal **sebelum** ada perubahan (lihat [error.md](error.md) #1).

**File berubah:** `AGENTS.md`

### Fase 1 — Role customer + auth 🟡 (berhenti di tengah)
- Dibuat migration `database/migrations/2026_12_03_034449_add_customer_role_and_drop_major_from_users_table.php`:
  - enum `role` jadi `admin|seller|customer`, default `customer`
  - kolom `major` dihapus
  - Status: **belum dijalankan**.
- `app/Models/User.php`: ditambah `ROLE_CUSTOMER`, dihapus konstanta `MAJORS` dan `major` dari `$fillable`.
- `database/factories/UserFactory.php`: `role` dan `is_active` diisi eksplisit, ditambah state `customer()`, `seller()`, `admin()`, `inactive()`.
- Edit `routes/auth.php` (route register) **dibatalkan** oleh user, jadi belum diterapkan.

**File berubah:** migration baru, `app/Models/User.php`, `database/factories/UserFactory.php`

> (Sudah diselesaikan di entri L1 di atas.)
