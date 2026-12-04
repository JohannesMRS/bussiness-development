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

## #10 — Urutan migration ledger sebelum payouts ✅
- **Tanggal:** 2026-12-03 (L5)
- **Gejala:** `make:model` membuat migration `seller_ledger_entries` sebelum `payouts`, padahal ledger punya foreign key ke `payouts`. Belum sempat dijalankan.
- **Solusi:** file migration di-rename supaya `payouts` (150156) dibuat sebelum `seller_ledger_entries` (150157).

## #11 — `assertSee` meng-escape `&` ✅
- **Tanggal:** 2026-12-03 (L5)
- **Gejala:** tes halaman saldo gagal mencari "Saldo & pencairan".
- **Penyebab:** `assertSee` meng-escape teks (`&amp;`), sedangkan judul di Blade ditulis literal. Kesalahan di tes.
- **Solusi:** `assertSee('Saldo & pencairan', false)`.

## #12 — `assertSessionHasErrors` dengan nilai mencocokkan pesan utuh ✅
- **Tanggal:** 2026-12-03 (L6)
- **Gejala:** 3 tes voucher gagal walau pesan error-nya benar ("Kode voucher tidak valid." vs harapan "tidak valid").
- **Penyebab:** `assertSessionHasErrors(['field' => 'teks'])` membandingkan pesan secara utuh, bukan potongan. Kesalahan di tes.
- **Solusi:** helper `assertVoucherError()` yang memeriksa potongan pesan.

## #13 — `$request->validate()` tidak menerima callback `after` ✅
- **Tanggal:** 2026-12-03 (L7)
- **Gejala:** draf pertama `Admin\CategoryController::validated()` mengirim closure sebagai argumen ke-4 `$request->validate()` untuk validasi size chart. Ketahuan saat membaca kode sebelum dijalankan.
- **Penyebab:** macro `Request::validate($rules, ...$params)` meneruskan argumen ke `validator($data, $rules, $messages, $attributes)`, jadi argumen ke-4 dianggap nama atribut dan aturan size chart tidak akan pernah jalan.
- **Solusi:** `Validator::make(...)->after(...)->validate()`. Ada tes dan uji mutasinya.

## #14 — Factory produk tidak punya brand ✅
- **Tanggal:** 2026-12-03 (L7)
- **Gejala:** tes "brand yang dipakai tidak bisa dihapus" error `Missing parameter: brand`.
- **Penyebab:** `ProductFactory` membuat `brand_id = null` (brand opsional). Kesalahan di tes.
- **Solusi:** tes membuat produk dengan `brand_id => Brand::factory()`.

## #15 — `assertDontSee('<s')` ikut cocok dengan `<span` ✅
- **Tanggal:** 2026-12-03 (Fase 7, Task 3)
- **Gejala:** tes `x-price` gagal "tidak boleh ada harga coret" padahal HTML benar.
- **Penyebab:** `<s` adalah awalan `<span`. Kesalahan di tes.
- **Solusi:** asersi memakai `<s class`.

## #16 — Session locale dari request sebelumnya terbawa dalam satu tes ✅
- **Tanggal:** 2026-12-03 (Fase 7, Task 11)
- **Gejala:** `AccountPagesLocaleTest` mengharapkan `lang="id"` setelah request EN, tapi halaman tetap `lang="en"`.
- **Penyebab:** `withSession()` menyimpan session untuk request berikutnya di tes yang sama. Kesalahan di tes, bukan di aplikasi.
- **Solusi:** request terakhir memakai `withSession(['locale' => 'id'])` secara eksplisit.

## #17 — Dashboard seller/admin ikut locale default `en` ✅
- **Tanggal:** 2026-12-03 (Fase 7, Task 13, smoke HTTP pgsql)
- **Gejala:**
  - `/seller/*`, `/admin/*`, `/profile` tampil dengan `<html lang="en">`
  - badge status di detail pesanan admin/seller berbahasa Inggris
- **Penyebab:**
  - route dashboard tidak memakai `SetLocale`, jadi memakai `APP_LOCALE=en` dari `.env`
  - sebelumnya `lang="id"` ditulis mati di layout, sehingga masalah ini tidak terlihat
- **Solusi:**
  - `SetLocale` menerima locale paksa (`SetLocale:id`) dan dipasang di grup route profile, admin, dan seller
  - tes `test_dashboard_pages_stay_indonesian_whatever_the_storefront_locale`

## #18 — Alpha PNG transparan bergeser 127 → 126 setelah `imagescale`/WebP ✅
- **Gejala:** tes `BuildCampaignImagesTest` mengharapkan piksel transparan penuh (alpha 127), tapi WebP hasil skala memberi 126.
- **Penyebab:** interpolasi `imagescale` dan kompresi WebP lossy membulatkan alpha di tepi.
- **Perbaikan:** tes memakai ambang ≥120 (praktis transparan) dengan komentar. Kode tidak diubah, karena hasil visualnya tetap transparan.

## #19 — `tinker --execute` memakai database dev, dan `assertDontSee('retur')` ikut cocok dengan `return` ✅
- **Tanggal:** 2026-12-04
- **Gejala:**
  - saat mencari kata di HTML halaman lewat `php artisan tinker`, `Product::factory()->create()` menyisipkan 4 baris uji di database dev `bd`: 1 produk, 1 varian, 1 kategori, 1 penjual faker
  - tes "tanpa klaim retur" gagal padahal halaman tidak menyebut retur
- **Penyebab:**
  - tinker memakai koneksi default (`pgsql`), bukan database tes
  - `retur` adalah substring dari `return` di skrip Alpine halaman
- **Solusi:**
  - 4 baris itu dihapus persis lewat id, dalam satu transaksi, setelah dicek `created_at` dan tidak ada yang merujuknya
  - tes memakai frasa terlihat (`Retur`, `Pengembalian`, `returns`, `refund`)
- **Pencegahan:** jangan memakai factory di tinker. Untuk memeriksa halaman, tulis tes (`RefreshDatabase`) atau `curl` ke `artisan serve`.


## Hero homepage runtuh di layar lebar (2026-12-04)
- **Gejala:** di ≥1024 px hero Lime tidak tampil; setelah header langsung strip nilai (tangkapan layar user).
- **Penyebab:** di `lg` panggung dan blok CTA sama-sama `absolute`, sedangkan `<section data-hero>` tidak punya tinggi minimum, jadi tingginya 0. Terlewat sejak Fase 3 karena tes hanya memeriksa keberadaan elemen dan saya belum melihat halaman di browser (I-49).
- **Perbaikan:** `lg:min-h-[min(calc(100svh-8.5rem),52rem)]` pada section; tes `test_hero_keeps_a_height_when_its_layers_are_absolutely_positioned` (RED dulu). Suite 294/294.
