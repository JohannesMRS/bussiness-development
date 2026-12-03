# Fase 1 — Role customer + auth ✅

## Tujuan
Customer bisa mendaftar dan login sendiri. Sisa data khas kampus (`major`) dihapus.

## Batasan
**In scope**
- Role `customer` (DB, model, factory, middleware).
- Registrasi publik untuk customer, redirect login berdasarkan role.
- Menghapus `major` / `MAJORS` dari model, form, validasi, filter katalog, seeder, lang, dan tes.
- Memperbaiki tes yang rusak karena factory (lihat [../error.md](../error.md) #1).

**Out of scope**
- Keranjang, alamat, halaman pesanan customer (Fase 3).
- Login Google (menunggu Q-02). Email verifikasi sudah dikirim saat registrasi, tapi kewajiban verifikasi untuk checkout baru diterapkan di L3.
- Restyle halaman login/register (Fase 7). Cukup ikuti gaya `auth/login` yang sudah ada.
- Perubahan katalog atau produk lain (Fase 2).

## Checklist
- [x] Migration `2026_12_03_034449_add_customer_role_and_drop_major_from_users_table` dibuat (enum `admin|seller|customer`, default `customer`, drop `major`).
- [x] Migration dijalankan di DB dev.
- [x] `User::ROLE_CUSTOMER`. `MAJORS` dan `major` dihapus dari `$fillable`.
- [x] `UserFactory`: `role`/`is_active` eksplisit, state `customer()`, `seller()`, `admin()`, `inactive()`.
- [x] Hapus semua referensi `MAJORS` / `major` (daftar di [../issue.md](../issue.md) I-01).
- [x] Route `register` dan `RegisteredUserController` membuat customer.
- [x] Redirect login: admin → `admin.index`, seller → `seller.index`, customer → `intended(home)`.
- [x] View register dan link "Daftar" di login dan navbar.
- [x] Tes: `RegistrationTest`, `AuthenticationTest`, tes seller memakai `->seller()`, `ProfileTest`.
- [x] (Q-05 disetujui) perbaiki route `dashboard` dan `ExampleTest`.
- [x] `vendor/bin/pint --dirty` + `php artisan test` hijau.

## Kriteria selesai
- Pengunjung bisa register, otomatis login sebagai `customer`, lalu diarahkan ke beranda.
- Customer tidak bisa membuka `/admin/*` maupun `/seller/*` (403).
- Tidak ada lagi referensi `major` di kode aplikasi.
- Seluruh tes lulus.
