# Progress

Log progres pivot: marketplace kampus → marketplace sepatu & hoodie casual (estetik).
Entri terbaru ada di paling atas. Status per fase lihat [phase/README.md](phase/README.md).

---

## 2026-12-03 — L4 selesai (Fase 4 ✅, uji sandbox asli menunggu key)

### L4 — Pembayaran & status pesanan ✅
- **Midtrans (`App\Services\Payment`):**
  - `PaymentGateway` + `MidtransGateway` memakai `Http::` biasa (tanpa SDK). Ada 3 panggilan:
    - Snap `POST /snap/v1/transactions`, **mode redirect**
    - Status API `GET /v2/{order_id}/status`
    - Expire API `POST /v2/{order_id}/expire`
  - Sandbox/production dipilih lewat `MIDTRANS_IS_PRODUCTION`. Tanpa `MIDTRANS_SERVER_KEY`, tombol bayar diganti pesan "belum diaktifkan".
  - Order id Midtrans = kode checkout. `gross_amount` = `grand_total`; `item_details` berisi satu baris per order seller, dan jumlahnya selalu sama dengan total.
  - Masa berlaku Snap = sisa waktu sampai `expires_at` (24 jam).
- **`PaymentService`:**
  - `start`: token Snap dibuat sekali lalu dipakai ulang.
  - `handleNotification`: signature `sha512(order_id+status_code+gross_amount+server_key)` dicek dengan `hash_equals` (403 bila salah), order tidak dikenal 404, nominal tidak sama 422 + log critical.
  - Pemetaan status Midtrans:
    - `settlement`, atau `capture` dengan fraud `accept` → **paid**
    - `capture` dengan fraud `challenge` → tetap pending
    - `expire` → expired, `cancel` → cancelled, `failure` → failed; ketiganya mengembalikan stok
    - `deny` **diabaikan**, supaya customer bisa mencoba metode lain
  - Notifikasi ganda tidak berefek (idempoten, checkout dikunci `lockForUpdate`).
  - Bila uang masuk **setelah** checkout ditutup, `refund_required_at` diisi dan admin melihat daftar "Perlu refund manual".
  - `sync`: menanyakan status langsung ke Midtrans saat customer kembali dari halaman bayar (`/pembayaran/selesai`) atau menekan "Saya sudah bayar, cek status". Jadi pembayaran tetap tercatat walau webhook tidak sampai (misalnya dev tanpa tunnel).
  - `cancelByCustomer`: status dicek dulu (kalau ternyata sudah dibayar, pembatalan ditolak), transaksi Midtrans di-expire, lalu checkout dan semua order dibatalkan dan stok kembali. Kalau Midtrans tidak bisa dihubungi, pembatalan ditolak (aman).
- **Webhook** `POST /payment/midtrans/notification`: dikecualikan dari CSRF di `bootstrap/app.php`, throttle 120/menit. Sudah dicek dengan curl tanpa token: hasilnya 403 karena signature, bukan 419.
- **`OrderStatusService::transition(order, status, actor)`**, satu-satunya tempat status order berubah:
  - transisi legal diatur `OrderStatus::nextStatuses()`
  - order dikunci saat diubah
  - hak aktor:
    - seller pemilik: paid → processing → shipped (resi wajib)
    - customer pemilik: shipped → completed
    - admin: membatalkan order paid/processing (dengan alasan; refund manual)
    - sistem: paid / expired / cancelled / auto-complete
  - stok kembali setiap kali order dibatalkan atau expired
- **Halaman:**
  - customer: tombol Bayar / Cek status / Batalkan / Pesanan diterima (dengan tanggal auto-selesai)
  - seller: `/seller/pesanan` (filter status, proses, input resi); pesanan belum dibayar tidak ditampilkan
  - admin: `/admin/pesanan` (semua pesanan, filter status, detail, batalkan, daftar refund manual)
  - menu "Pesanan" di navbar seller dan admin
- **Scheduler** (`routes/console.php`):
  - `orders:expire-unpaid` tiap 10 menit, dengan kelonggaran 15 menit setelah `expires_at`. Sebelum menutup checkout, status Midtrans dicek dulu: pembayaran di menit terakhir tetap dicatat, dan VA yang masih terbuka di-expire. Kalau Midtrans sedang down, checkout dilewati dan dicoba lagi di putaran berikutnya.
  - `orders:auto-complete` tiap jam: order `shipped` ≥ 3 hari → `completed`.
- **Dev:** `php artisan payments:simulate {kode} [settlement|expire|cancel|failure]` untuk menandai checkout lunas tanpa Midtrans. Ditolak di production.
- **Skema:**
  - `checkouts` + `payment_token`, `payment_redirect_url`, `payment_type`, `closed_at`, `refund_required_at`
  - `orders` + `paid_at`, `cancelled_at`, `cancelled_by`, `cancellation_reason`
  - `PaymentStatus::Cancelled` baru
  - config `marketplace.payment_expiry_grace_minutes` (15) dan `services.midtrans`; `.env.example` dan `phpunit.xml` diperbarui
- **DB dev (pgsql):** `php artisan migrate` (tanpa fresh). Smoke test HTTP: pesanan L3 `CO2612034RKX6T` → simulasi lunas → seller memproses dan mengisi resi `JNE0001234` → customer menekan "Pesanan diterima" → `completed`. Halaman admin dan seller 200; seller dan customer mendapat 403 di halaman role lain.
- **Tes: 128/128 lulus.** Baru: `PaymentTest` (18), `OrderStatusTest` (11). Uji mutasi pada 7 pengaman (signature, nominal, idempotensi, grace period, fraud status, pengembalian stok, kepemilikan customer di service): semuanya membuat tes gagal. Dua di antaranya baru tertangkap setelah tesnya ditambah.

**File baru:** `app/Services/Payment/{PaymentGateway,MidtransGateway,PaymentService,PaymentSession,PaymentUnavailableException}.php`, `app/Services/Order/OrderStatusService.php`, `app/Console/Commands/{ExpireUnpaidCheckouts,AutoCompleteOrders,SimulatePayment}.php`, `app/Http/Controllers/PaymentNotificationController.php`, `app/Http/Controllers/{Seller,Admin}/OrderController.php`, migration `2026_12_03_044812_*`, view `seller/orders/*`, `admin/orders/*`, `partials/order-detail`, `tests/Feature/{PaymentTest,OrderStatusTest}.php`
**File berubah:** `app/Enums/{OrderStatus,PaymentStatus}.php`, `app/Models/{Checkout,Order}.php`, `app/Http/Controllers/Customer/OrderController.php`, `app/Providers/AppServiceProvider.php`, `bootstrap/app.php`, `routes/{web,console}.php`, `config/{services,marketplace}.php`, `.env.example`, `phpunit.xml`, `resources/views/customer/orders/show.blade.php`, `resources/views/layouts/navigation.blade.php`

---

## 2026-12-03 — L3 selesai (Fase 3 ✅)

### L3 — Keranjang, alamat, ongkir, checkout ✅
- **Skema baru:** `carts` (milik user atau guest token), `cart_items`, `addresses`, `checkouts` (satu pembayaran), `orders` (satu per seller), `order_items` (snapshot nama, SKU, ukuran, warna, harga). Kolom `users.origin_destination_id` + `origin_label` untuk asal kirim seller. Status memakai enum `PaymentStatus` dan `OrderStatus`.
- **`config/marketplace.php`:** komisi 500 bp (5%, env `MARKETPLACE_COMMISSION_BP`), batas bayar 24 jam, auto selesai 3 hari, maks 20 pcs per varian di keranjang.
- **Keranjang (`CartService`):**
  - guest memakai token di session; customer punya satu keranjang
  - jumlah dibatasi stok dan maks 20
  - varian habis/nonaktif, produk belum approved, atau seller nonaktif ditolak saat ditambah dan dikeluarkan otomatis saat keranjang dibuka (dengan pesan)
  - keranjang guest **digabung** saat login (listener `MergeGuestCartOnLogin`); bila yang login seller/admin, keranjang guest dibuang
  - seller dan admin mendapat 403 di semua route keranjang; item keranjang orang lain 404
- **Ongkir:** interface `ShippingRateProvider`.
  - `RajaOngkirShippingRateProvider` (Komerce, header `key`): pencarian wilayah + ongkir, hasil ongkir di-cache 6 jam, error HTTP → `ShippingUnavailableException`
  - `FlatShippingRateProvider` dipakai otomatis bila `RAJAONGKIR_API_KEY` kosong (dev dan tes): 8 wilayah contoh, REG 8.000/kg (wilayah sama) atau 15.000/kg, EXP +10.000/kg
  - endpoint `GET /wilayah/cari?q=` (login, throttle 30/menit) untuk form alamat dan profil seller
- **Checkout (`CheckoutService`):**
  1. Keranjang di-refresh. Bila ada perubahan stok/ketersediaan, checkout dihentikan dengan pesan.
  2. Ongkir per seller dihitung **di luar** transaksi (tidak menahan lock selama HTTP). Klien hanya mengirim kunci kurir (`flat:REG`, `jne:REG`); harga diambil ulang dari server. Kunci yang tidak dikenal ditolak.
  3. Dalam transaksi: varian di-`lockForUpdate`, stok dan status produk dicek ulang, lalu checkout (`pending`, `expires_at` +24 jam), order (`pending_payment`) dan item dibuat, stok dikurangi, keranjang dikosongkan. Gagal di mana pun → tidak ada yang tersimpan.
  4. Komisi `intdiv(subtotal × 500, 10000)` (dibulatkan ke bawah), `seller_net = subtotal + ongkir − komisi`, persen komisi disimpan di order.
  5. Seller tanpa asal pengiriman memblokir checkout dengan pesan jelas.
- **Route customer** (`auth` + `verified` + `role:customer`, prefix `/akun`): pesanan (daftar per checkout, detail per kode), alamat (CRUD; alamat pertama otomatis utama, hapus alamat utama → alamat lain jadi utama), checkout (pilih alamat, pilih kurir per seller, buat pesanan). Data milik customer lain → 404.
- **Profil seller:** field asal pengiriman (pencarian wilayah). Hanya seller yang bisa mengisinya.
- **Halaman produk:** form "Tambah ke keranjang" (pilih varian + jumlah) untuk guest dan customer. Navbar publik menampilkan "Keranjang (n)".
- **I-11 selesai:** varian yang dibuang dari form tapi sudah pernah dipesan kini **diarsipkan** (`is_active = false`), bukan dihapus. Menambah lagi ukuran+warna yang sama menghidupkan baris lama. Form dan detail produk hanya menampilkan varian aktif.
- **I-12 selesai:** filter status admin tidak lagi 500 untuk `?status[]=`.
- **Seeder:** 6 seller punya asal pengiriman (ID wilayah flat), customer demo punya 1 alamat utama (Medan Kota).
- **DB dev (pgsql):** `migrate:fresh --seed` dijalankan ulang (sesuai izin "ganti isi database"). Smoke test HTTP: guest tambah 2 item → login customer (keranjang tergabung) → checkout → pesanan `CO2612034RKX6T` Rp 1.303.000 dibuat, komisi 5% benar. Pesanan itu masih ada di DB dev dan menahan 2 stok varian.
- **Tes: 99/99 lulus.** Baru: `CartTest` (8), `AddressTest` (6), `CheckoutTest` (8), `RajaOngkirShippingRateProviderTest` (4, `Http::fake`), 2 tes di `SellerProductWorkflowTest` (arsip varian, filter admin). Uji mutasi: mematikan cek stok di dalam lock, mengganti arsip varian dengan hapus, atau mengembalikan filter admin lama → tes gagal.

**File baru:** `config/marketplace.php`, `app/Enums/{OrderStatus,PaymentStatus}.php`, `app/Models/{Cart,CartItem,Address,Checkout,Order,OrderItem}.php` + factory, `app/Services/Cart/CartService.php`, `app/Services/Checkout/CheckoutService.php`, `app/Services/Shipping/*` (6 file), `app/Listeners/MergeGuestCartOnLogin.php`, `app/Http/Controllers/{CartController,DestinationSearchController}.php`, `app/Http/Controllers/Customer/{Address,Checkout,Order}Controller.php`, `app/Http/Requests/AddressRequest.php`, 7 migration `2026_12_03_04294*`/`04295*`, view `public/cart/index`, `customer/**`, `partials/destination-picker`, 4 file tes
**File berubah:** `app/Models/{User,ProductVariant}.php`, `app/Providers/AppServiceProvider.php`, `app/Services/Catalog/ProductService.php`, `app/Http/Controllers/{Admin,Seller}/ProductController.php`, `app/Http/Requests/ProfileUpdateRequest.php`, `routes/web.php`, `config/services.php`, `.env.example`, `phpunit.xml`, `resources/views/layouts/public.blade.php`, `resources/views/public/catalog/show.blade.php`, `resources/views/partials/product-{form,inventory}.blade.php`, `resources/views/profile/partials/update-profile-information-form.blade.php`, `database/factories/UserFactory.php`, `database/seeders/UserSeeder.php`, `tests/Feature/SellerProductWorkflowTest.php`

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
