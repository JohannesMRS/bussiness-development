# Rencana Pengerjaan LOGIKA — Marketplace sepatu & hoodie

## Context
Proyek berubah dari katalog kampus (order via WA, tanpa login pembeli) menjadi **marketplace multi-seller sepatu & hoodie** dengan role **customer**, keranjang, checkout, dan payment gateway. User meminta **logika (backend) dikerjakan dulu**. Desain dan styling (Fase 7 di `docs/phase/`) ditunda.

Aturan tampilan selama rencana ini: Blade hanya **fungsional**. Pakai ulang layout dan komponen yang ada, tambah form/tabel polos seperlunya, tanpa styling baru.

Kondisi saat ini (lihat `docs/progress.md`):
- Fase 1 berhenti di tengah. Migration role customer sudah dibuat tapi belum dijalankan.
- `User::MAJORS` sudah dihapus tapi masih direferensikan, jadi **kode sedang rusak**.
- 11 tes gagal sejak baseline.

## Keputusan bisnis (final)
| Aturan | Nilai |
|---|---|
| Model | Multi-seller. Satu checkout → satu **order per seller** |
| Komisi | **5%** dari subtotal produk (tanpa ongkir). Diatur admin. Persen disimpan di order saat dibuat |
| Fee listing | Dihapus (`fee_amount`, `payment_proof`, info rekening di form seller) |
| Batas bayar | **24 jam**. Lewat batas: checkout `expired`, stok kembali |
| Auto selesai | **3 hari setelah `shipped`** bila customer tidak konfirmasi |
| Syarat checkout | **Login + email terverifikasi**. Keranjang guest di session, digabung saat login |
| Pembayaran | Midtrans Snap **sandbox**, satu pembayaran per checkout |
| Ongkir | RajaOngkir per order (kota asal seller → kota customer, berat total) |
| Voucher | Tingkat platform. **Ditanggung platform**: komisi dan saldo seller dihitung dari subtotal sebelum diskon |
| Dana seller | Ledger dikredit saat order `completed`. Payout manual oleh admin |

## Prinsip teknis
- Uang selalu **integer rupiah**. Rumus komisi: `intdiv(subtotal * percent_bp, 10000)`, dengan persen dalam basis point (5% = 500).
- Status memakai **PHP backed enum** dengan method `canTransitionTo()`. Semua perubahan status lewat satu service supaya transisi ilegal ditolak.
- Operasi stok dan uang memakai `DB::transaction` + `lockForUpdate()` pada varian dan saldo.
- Otorisasi memakai **Policy** (Order, Product, Address, Payout). Pola `ensureOwnership` → 404 yang sudah ada tetap dipertahankan.
- Integrasi luar di belakang interface (`PaymentGateway`, `ShippingRateProvider`) dan diuji dengan `Http::fake()`.
- Folder baru (perlu persetujuan sesuai AGENTS.md, disetujui lewat rencana ini): `app/Enums`, `app/Services`, `app/Policies`, `app/Console/Commands`.
- Tanpa paket Composer baru.
- Setiap langkah selesai: perbarui `docs/progress.md`, `docs/phase/*`, `docs/error.md`, `docs/issue.md`. Berhenti di akhir tiap fase.

---

## L1 — Role customer + auth (menyelesaikan Fase 1)
1. Hapus semua referensi `major` / `MAJORS` (daftar di `docs/issue.md` I-01). Filter prodi di `CatalogController` dibuang, akan diganti filter baru di L2.
2. Jalankan migration `2026_12_03_034449_add_customer_role_and_drop_major_from_users_table`.
3. Route `register` (guest, `throttle:6,1`). `RegisteredUserController` set `role = customer` secara eksplisit, kirim event `Registered`, lalu redirect `intended(home)`.
4. `User implements MustVerifyEmail`. Seller dan admin buatan admin sudah punya `email_verified_at`, jadi tidak terdampak.
5. `AuthenticatedSessionController`: customer diarahkan ke `intended(route('home'))`.
6. Perbaiki bug baseline:
   - ganti redirect ke route `dashboard` (`ConfirmablePasswordController`, `VerifyEmailController`) dengan redirect berdasarkan role, lewat helper `User::homeRoute()`
   - `ExampleTest` memakai `RefreshDatabase`
7. Tes:
   - `RegistrationTest` dibalik
   - `AuthenticationTest` (3 role)
   - customer → `/admin`, `/seller` mendapat 403
   - tes seller memakai `->seller()`
   - `ProfileTest` tanpa `major`

## L2 — Katalog: brand, varian, gambar, size chart
**Skema**
- `brands` (name, slug)
- `products` + `brand_id`, `gender` (enum men/women/unisex), `material`, `compare_at_price` nullable, `weight_grams`; **drop** `fee_amount`, `payment_proof`
- `product_images` (product_id, path, sort_order). Data `image_url` lama dipindahkan ke sini lewat migration, lalu kolomnya di-drop.
- `product_variants` (product_id, size, color, color_hex, sku unik, stock unsigned, price_override nullable). Unik `(product_id, size, color)`.
- `size_charts` (category_id nullable, product_id nullable, `rows` JSON). Size chart produk menimpa milik kategori.

**Logika**
- `Product::effectivePrice(variant)`, `isOnSale()`, scope `inStock()`.
- Store/update produk seller dan admin:
  - minimal 1 gambar (maks 6) dan minimal 1 varian, divalidasi di FormRequest
  - sinkron varian: update yang ada, buat yang baru, hapus yang dibuang, tapi varian yang sudah dipakai di order **tidak dihapus** (soft delete / `is_active=false`)
  - hapus file gambar lama
- Aturan kembali ke `pending` saat data inti berubah tetap berlaku. Perubahan stok saja **tidak** membuat produk kembali ke `pending`.
- Hapus semua logika fee dan bukti bayar: route `payment-proof` (seller & admin), `Product::calculateFee`, `bankDetails`, `config/bizdev.php` bagian bank.
- `CatalogController`:
  - filter kategori, brand, gender, ukuran, warna (lewat `whereHas` varian aktif dengan stok > 0), rentang harga
  - sort: terbaru, termurah, termahal
  - search judul / brand / nama toko
  - semua input divalidasi whitelist
- Seeder baru bertema sepatu & hoodie: kategori Sneakers, Casual Shoes, Hoodie, Zip Hoodie, Crewneck, beberapa brand, seller, dan produk dengan varian.
- Tes:
  - seller tidak bisa mengubah varian atau gambar produk seller lain
  - validasi varian duplikat
  - filter ukuran hanya menampilkan produk yang stoknya ada
  - edit stok tidak mengubah status

## L3 — Keranjang, alamat, ongkir, checkout
**Skema**
- `carts` (user_id nullable unik, session_id nullable)
- `cart_items` (cart_id, product_variant_id, qty). Unik `(cart_id, variant_id)`.
- `addresses` (user_id, label, recipient, phone, province/city/district id + nama, street, postal_code, is_default)
- `users` + `origin_city_id`, `origin_city_name` (wajib diisi seller sebelum produknya bisa dibeli)
- `checkouts` (user_id, code unik, address snapshot JSON, items_total, shipping_total, discount_total, grand_total, voucher_id nullable, payment_status, expires_at, paid_at, gateway_ref)
- `orders` (checkout_id, seller_id, code, subtotal, shipping_cost, discount, commission_bp, commission_amount, seller_net, status, courier, service, tracking_number, shipped_at, completed_at)
- `order_items` (order_id, variant_id nullable, snapshot: product_title, size, color, unit_price, qty, line_total)

**Service**
- `CartService`
  - `add`, `updateQty`, `remove`
  - `mergeGuestCart(user)`, dipanggil lewat listener event `Login`
  - qty dibatasi stok
  - produk tidak publik atau seller nonaktif otomatis dikeluarkan
- `ShippingRateProvider` + `RajaOngkirShippingRateProvider`:
  - `rates(originCityId, destinationCityId, weightGrams): list<Rate>`
  - hasil di-cache 6 jam
  - config `services.rajaongkir`
  - endpoint lookup wilayah untuk form alamat
- `CheckoutService::place(user, address, shippingChoices, voucherCode)` dalam satu transaksi:
  1. Kunci varian (`lockForUpdate`), validasi stok, kurangi stok.
  2. Kelompokkan item per seller. Ongkir divalidasi ulang dari provider; harga dari klien tidak dipercaya.
  3. Hitung voucher (L6, untuk sementara opsional/null), komisi 5%, `seller_net = subtotal + shipping_cost - commission`.
  4. Buat checkout (`pending`, `expires_at = now + 24h`), order (`pending_payment`), dan order_items. Kosongkan keranjang.
- Route customer `['auth','verified','role:customer']` prefix `akun`:
  - keranjang, alamat (CRUD), checkout (review + place)
  - daftar dan detail pesanan
- Tes:
  - stok kurang → checkout ditolak dan tidak ada data yang tersimpan sebagian
  - keranjang dari 2 seller → 1 checkout + 2 order dengan angka benar
  - customer A tidak bisa melihat pesanan atau alamat customer B
  - belum verifikasi email → diarahkan ke verifikasi
  - ongkir dimanipulasi klien → dipakai nilai dari server

## L4 — Pembayaran & status pesanan
**Enum**
- `PaymentStatus`: pending, paid, expired, failed
- `OrderStatus`: pending_payment → paid → processing → shipped → completed, plus cancelled / expired. Status `delivered` tidak dipakai, karena auto-selesai dihitung dari `shipped`.

**Service**
- `PaymentGateway` + `MidtransGateway`:
  - `createSnapToken(checkout)` (`Http::` ke Snap API sandbox)
  - `verifyNotification(payload)`: `sha512(order_id + status_code + gross_amount + server_key)`
  - config `services.midtrans`
- `PaymentNotificationController` (`POST /payment/midtrans/notification`, dikecualikan dari CSRF di `bootstrap/app.php`):
  1. Verifikasi signature dan cocokkan `gross_amount` dengan `grand_total`.
  2. Kunci checkout. **Idempoten**: notifikasi yang sudah diproses diabaikan.
  3. `settlement` / `capture` → checkout `paid`, semua order `paid`.
  4. `expire` / `cancel` / `deny` → `expired` / `failed`, stok dikembalikan.
- `OrderStatusService::transition(order, to, actor)` memeriksa `canTransitionTo` dan hak aktor:
  - seller: paid → processing → shipped (nomor resi wajib)
  - customer: shipped → completed
  - admin: cancel sebelum shipped (stok kembali; refund ditangani manual dan dicatat)
- Scheduler di `routes/console.php`:
  - `orders:expire-unpaid` tiap 10 menit: checkout `pending` yang lewat `expires_at` → expired, stok kembali
  - `orders:auto-complete` tiap jam: `shipped` dengan `shipped_at` ≤ now − 3 hari → completed
- Tes:
  - signature salah → 403
  - notifikasi ganda tidak dobel
  - nominal tidak cocok → ditolak
  - expire mengembalikan stok
  - transisi ilegal ditolak
  - seller lain tidak bisa mengubah order
  - command memakai `travel()` untuk waktu

## L5 — Komisi, saldo, payout
**Skema**
- `settings` (key, value), berisi `commission_bp = 500`. Diakses lewat `Setting::get()` dengan cache.
- `seller_ledger_entries` (seller_id, order_id nullable, payout_id nullable, type credit/debit, amount, balance_after)
- `payouts` (seller_id, amount, bank_name, account_name, account_number, status requested/paid/rejected, proof_path private, processed_by, processed_at, note)

**Logika**
- Saat order → `completed` (di dalam `OrderStatusService`): kredit `seller_net` ke ledger. Unik per order supaya tidak dobel.
- `PayoutService`:
  - `request(seller, amount)`: amount ≤ saldo tersedia (saldo − payout `requested`), saldo dikunci
  - `markPaid(admin, payout, proof)` → debit ledger
  - `reject` → dana kembali tersedia
- Bukti transfer payout disimpan di disk `local` (private), diunduh lewat route terproteksi (pola sama dengan `paymentProof` lama).
- Admin mengubah komisi. Order lama tidak terpengaruh karena `commission_bp` disnapshot.
- Tes:
  - perhitungan komisi dan pembulatan
  - kredit hanya sekali
  - payout melebihi saldo ditolak
  - dua payout bersamaan tidak membuat saldo negatif
  - seller tidak bisa melihat payout seller lain

## L6 — Voucher, wishlist, ulasan, notifikasi
- `vouchers` (code unik, type percent/fixed, value, max_discount, min_spend, quota, used_count, starts_at, ends_at, is_active).
  - Validasi di `CheckoutService`.
  - Diskon dialokasikan proporsional ke tiap order (pembulatan sisa ke order terakhir) untuk tampilan customer.
  - `seller_net` tidak berubah karena voucher ditanggung platform.
  - `used_count` bertambah dengan lock. Kuota dikembalikan bila checkout expired.
- `wishlists` (user_id, product_id) unik, toggle.
- `reviews` (order_item_id unik, user_id, product_id, rating 1–5, body). Hanya untuk order milik sendiri yang `completed`. Rata-rata rating dihitung lewat `withAvg`.
- Notifikasi email (antrean `database`): pembayaran berhasil, pesanan dikirim (customer), pesanan baru dibayar (seller), payout diproses (seller). Event dikirim dari `OrderStatusService` / `PayoutService`.
- Tes:
  - voucher expired / kuota habis / di bawah min_spend
  - alokasi diskon jumlahnya tepat
  - ulasan tanpa pembelian ditolak, ulasan dobel ditolak
  - `Notification::fake()`

## L7 — Data dashboard (logika saja) ✅
- `Admin\DashboardController`: GMV (checkout `paid`), jumlah order per status, total komisi dari order `completed`, payout menunggu, penjualan 30 hari (agregat per hari, satu query).
- `Seller\DashboardController`: order per status, saldo, varian dengan stok ≤ 3, penjualan 30 hari.
- Tes: angka sesuai data fixture, seller hanya melihat datanya sendiri.

## Ditunda (bukan bagian rencana ini)
- Fase 7 redesign monokrom dan copy ID/EN.
- Login Google, retur/tukar ukuran, nama brand dan logo (lihat `docs/issue.md`).

## File kunci
- Diubah:
  - `app/Models/{User,Product,Category}.php`
  - `app/Http/Controllers/{CatalogController,Auth/*,Seller/ProductController,Admin/ProductController,Admin/DashboardController,Seller/DashboardController}.php`
  - `app/Http/Requests/*Product*`
  - `routes/{web,auth,console}.php`
  - `bootstrap/app.php`
  - `config/{services,bizdev}.php`
  - `database/seeders/*`
- Baru:
  - `app/Enums/{OrderStatus,PaymentStatus,Gender}.php`
  - `app/Services/{Cart/CartService,Checkout/CheckoutService,Order/OrderStatusService,Payment/PaymentGateway,Payment/MidtransGateway,Shipping/ShippingRateProvider,Shipping/RajaOngkirShippingRateProvider,Payout/PayoutService}.php`
  - `app/Policies/*`
  - `app/Console/Commands/{ExpireUnpaidCheckouts,AutoCompleteOrders}.php`
  - model dan factory untuk setiap tabel baru
- Pakai ulang:
  - `Product::makeUniqueSlug`, scope `publiclyVisible`, `User::normalizeWhatsappNumber`
  - pola `ensureOwnership` (404)
  - pola unduh file private dari `paymentProof`
  - `RoleMiddleware`

## Verifikasi
- Tiap langkah: `php artisan test --compact` (tes yang relevan lalu semua), `vendor/bin/pint --dirty --format agent`, `php artisan migrate:fresh --seed` di DB dev (pgsql).
- End-to-end manual setelah L4:
  1. register customer, verifikasi email (mailer `log`)
  2. isi keranjang dari 2 seller, checkout
  3. bayar di simulator Midtrans sandbox (webhook lewat tunnel ngrok/expose)
  4. seller memproses, input resi, lalu `php artisan orders:auto-complete` setelah `travel`/ubah tanggal
  5. saldo seller bertambah, ajukan dan proses payout
- `php artisan schedule:list` memastikan kedua command terdaftar.
