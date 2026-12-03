# Error Log

Format tiap entri: tanggal, gejala, penyebab, solusi, status (🔴 terbuka / 🟡 sebagian / ✅ selesai).

---

## #1 — 11 tes sudah gagal sebelum pivot dimulai ✅
- **Tanggal:** 2026-12-03 · **Selesai:** 2026-12-03 (L1). Sekarang 52/52 lulus.
- **Gejala:** `php artisan test` menghasilkan 42 tes, 31 lulus, 10 failed, 1 error.

| Penyebab | Tes terdampak | Status |
|---|---|---|
| Route `dashboard` tidak ada (bawaan Breeze, sudah dihapus dari `routes/web.php`). `ConfirmablePasswordController` dan `VerifyEmailController` masih redirect ke sana. | `PasswordConfirmationTest::test_password_can_be_confirmed`, `EmailVerificationTest::test_email_can_be_verified` | ✅ diganti `User::homeRoute()` |
| `ExampleTest` tidak memakai `RefreshDatabase`, jadi error `no such table: products` di sqlite memory. | `ExampleTest::test_the_application_returns_a_successful_response` | ✅ |
| `UserFactory` tidak mengisi `role` dan `is_active`. Di DB nilainya ikut default (`seller`), tapi model di memori `null`, sehingga `actingAs($user)` ditolak `RoleMiddleware` (403) dan cek "seller tidak boleh hapus akun" terlewati. | `SellerProductAuthorizationTest` (3), `SellerProductWorkflowTest` (4), `ProfileTest::test_seller_cannot_delete_their_account_or_owned_products` | ✅ factory memakai role eksplisit, tes memakai `->seller()` |

## #2 — `->change()` untuk enum di PostgreSQL menghasilkan SQL tidak valid
- **Tanggal:** 2026-12-03
- **Gejala:** grammar Postgres Laravel 13 (`typeEnum`) membuat `alter column role type varchar(255) check (...)`. Sintaks ini tidak valid untuk `ALTER COLUMN`.
- **Solusi:** di pgsql, drop dan buat ulang constraint `users_role_check` lewat `DB::statement` lalu `set default`. Di sqlite (tes) tetap memakai `->change()`.
- **Status:** ✅ migration dijalankan di pgsql, rollback juga sudah diuji.

## #3 — Salah analisis: `bussiness_*` dikira typo
- **Tanggal:** 2026-12-03
- **Gejala:** rencana awal ingin "memperbaiki" `$fillable` `bussiness_name` / `bussiness_description`.
- **Penyebab:** migration `2026_10_02_181644` sengaja membuat kolom `bussiness_*` dan menyalin data dari `business_*`. Seluruh kode memakai `bussiness_*`.
- **Solusi:** langkah tersebut dibatalkan. **Jangan ganti nama kolom ini.**
- **Status:** ✅

## #4 — File sqlite nyasar `bd` di root proyek ✅
- **Tanggal:** 2026-12-03 (L2)
- **Gejala:** setelah `php artisan migrate:fresh --env=testing --database=sqlite`, muncul file `bd` (200 KB) di root proyek.
- **Penyebab:** `--database=sqlite` memakai `DB_DATABASE=bd` dari `.env` sebagai nama file sqlite. Kesalahan perintah dari saya. DB pgsql tidak tersentuh.
- **Solusi:** file dihapus. Untuk mengecek migration/seeder, pakai file sqlite sementara di luar proyek: `DB_CONNECTION=sqlite DB_DATABASE=/path/absolut.sqlite php artisan migrate:fresh --seed`.

## #5 — `product_images` sudah ada di DB dev (pgsql) ✅
- **Tanggal:** 2026-12-03 (L2)
- **Gejala:** `SQLSTATE[42P07] relation "product_images" already exists` saat `php artisan migrate`.
- **Penyebab:** DB dev menyimpan tabel dari migration lama `2026_10_01_000004_create_product_images_table` (batch 1). File migration itu tidak ada di repo dan tidak pernah di-commit. Tabelnya berisi 40 foto galeri tambahan produk kampus dengan kolom `image_path`.
- **Solusi:** migration `2026_12_03_040824` mengadopsi tabel yang sudah ada (rename `image_path` → `path`, data dipertahankan) dan hanya membuat tabel baru bila belum ada. Hasil: 20 produk, 60 foto. Catatan: `down()` men-drop tabel, termasuk 40 baris lama tersebut.

## #6 — Query string berbentuk array membuat katalog error 500 ✅
- **Tanggal:** 2026-12-03 (L2), ditemukan oleh `CatalogFilterTest::test_malformed_filter_values_are_ignored`
- **Gejala:** `/katalog?size[]=x` (juga `q[]`, `category[]` di kode lama) → `ErrorException: Array to string conversion`.
- **Penyebab:** `$request->string()` meng-cast nilai array.
- **Solusi:** filter katalog membaca `$request->query()` dan hanya menerima string. Pola yang sama di filter status admin diperbaiki di L3 (I-12).

## #7 — Dua asersi tes yang salah saat menulis tes L3 ✅
- **Tanggal:** 2026-12-03 (L3)
- **Gejala:** 2 dari 98 tes gagal pada run pertama:
  - `expires_at` dibandingkan dengan `equalTo()`, padahal DB membuang mikrodetik
  - cek "varian arsip tidak tampil di form" mencari `value="1"`, yang ternyata cocok dengan checkbox hapus foto ber-id 1
- **Penyebab:** kesalahan di tes, bukan di aplikasi.
- **Solusi:** tanggal dibandingkan per detik; form dicek lewat JSON baris varian (`"id":N,`) plus asersi positif untuk varian yang tetap aktif.

## #8 — Stub enum nyasar di `app/Enums/Enums/` ✅
- **Tanggal:** 2026-12-03 (L3)
- **Gejala:** folder `app/Enums/Enums/` berisi `OrderStatus` dan `PaymentStatus` kosong (namespace `App\Enums\Enums`).
- **Penyebab:** saya menjalankan `make:enum` dengan path `Enums/...`, sehingga artisan menambah folder `Enums` sekali lagi.
- **Solusi:** folder dihapus (tidak dipakai di mana pun), lalu `composer dump-autoload`. Enum yang dipakai ada di `app/Enums/`.

## #9 — Tes "tanpa key Midtrans" gagal karena controller di-cache ✅
- **Tanggal:** 2026-12-03 (L4)
- **Gejala:** di satu tes, setelah `config(['services.midtrans.server_key' => ''])` dan `forgetInstance(PaymentGateway)`, request berikutnya tetap memanggil Midtrans dengan key lama.
- **Penyebab:** Laravel menyimpan instance controller di objek route selama satu tes, jadi `PaymentService` lama (dengan gateway lama) tetap dipakai. Ini kesalahan di tes, bukan di aplikasi; di production config tidak berubah di tengah proses.
- **Solusi:** skenario tanpa key dipindah ke tes sendiri, dan config diatur sebelum request pertama.
