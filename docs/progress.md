# Progress

Log progres pivot: marketplace kampus → marketplace sepatu & hoodie casual (estetik).
Entri terbaru ada di paling atas. Status per fase lihat [phase/README.md](phase/README.md).

---

## 2026-12-13 — README KLASO
- README bawaan Laravel diganti panduan proyek: fitur per peran, teknologi, setup lokal, akun demo, variabel env, tes, deploy Railway (service, variabel, volume, data demo, Midtrans) dan tabel masalah yang pernah muncul.


## 2026-12-11 — Fix seeder: seller demo disetujui
- `UserSeeder` menyetel `seller_status=approved` untuk seller demo (baru maupun yang sudah ada tanpa status); sebelumnya di DB baru (Railway) produk demo tersembunyi. Tes `DemoSeedVisibilityTest`. Suite hijau.


## 2026-12-11 — Placeholder gambar produk di public/
- `public/images/products/placeholder.svg` (ikut git); `ProductImage::urlFor` memakai `asset()` untuk placeholder sehingga tampil walau volume upload kosong (Railway). Tes `PlaceholderImageTest`. Suite 430/430.


## 2026-12-11 — Railway live; symlink public/storage relatif
- Deploy Railway berhasil (pre-deploy `php artisan migrate --force`, volume di `/app/storage/app`).
- `public/storage` jadi symlink relatif `../storage/app/public` dan di-commit (dihapus dari .gitignore) agar foto upload tampil di host mana pun. Tes `PublicStorageLinkTest`.


## 2026-12-11 — Fix build Railway: ekstensi PHP
- `composer.json` require `ext-gd`, `ext-intl`, `ext-zip` agar Railpack memasangnya (Filament butuh intl; gd untuk foto dummy). Suite hijau.


## 2026-12-11 — Fix build Railway: PHP ^8.4
- `composer.json` php `^8.3` → `^8.4` (18 paket di lock butuh PHP ≥ 8.4.1; Railway memilih 8.3 sehingga `composer install` gagal). Lock hash diperbarui. Suite 428/428.


## 2026-12-11 — Persiapan deploy Railway
- `trustProxies(at: '*')` di `bootstrap/app.php` agar URL tetap https di belakang proxy Railway. Tes `TrustProxiesTest`. Suite hijau.
- Panduan deploy: Postgres, variabel env, volume `/app/storage`, pre-deploy migrate, service worker & cron.


## 2026-12-11 — Hapus WhatsApp admin di halaman Tentang
- Tautan "Ada pertanyaan? Hubungi admin" (wa.me) dan peringatan kontak demo dihapus; `config/bizdev.php`, `BIZDEV_ADMIN_WHATSAPP` di `.env.example`, kunci lang `store_ask`/`demo_warning` dihapus. Tes `test_about_page_has_no_admin_whatsapp_link`. Suite 427/427.


## 2026-12-11 — Chat customer ↔ seller (menggantikan WhatsApp)
- Tabel `conversations` (1 per customer+toko, `customer_read_at`/`seller_read_at`, `product_id` opsional) dan `messages`; model `Conversation`, `Message`, factory.
- Livewire `ChatThread` (polling 4 dtk, maks 2000 karakter, 30 pesan/menit, tandai dibaca), dipakai di `/akun/pesan/{id}` dan halaman Filament seller `Messages` (`/seller/messages?c=id`, badge belum dibaca, polling daftar 10 dtk). Gaya di `public/css/klaso-chat.css` (dimuat storefront & panel).
- Tombol "Chat penjual" (POST `chat.start`) di halaman produk dan profil toko; tab "Pesan" di akun; ikon pesan + jumlah belum dibaca di header.
- Email `NewChatMessage` sekali per rangkaian pesan belum dibaca (antrean: butuh `queue:work`).
- WhatsApp penjual dihapus total dari storefront (accessor `whatsapp_url` dihapus; nomor tetap disimpan untuk kontak admin). Kontak admin di halaman Tentang tidak diubah.
- Hanya customer & seller yang bisa membaca; admin tidak. Tes: `ChatTest` (12). Suite 426/426, Pint, build OK; migrasi dijalankan di DB dev.


## 2026-12-11 — Hero beranda: copy baru, model2, tanpa tombol jeda
- Teks diskon/"Bayar sekali" diganti `public.home.intro` + `lead` baru (id/en).
- Carousel: tambah slide model2 (3 slide), tombol jeda dihapus atas keputusan user, interval 6000→4500 ms, transisi 700→500 ms. Tetap berhenti saat tombol prev/next disorot/difokus, tab tersembunyi, dan tanpa autoplay saat reduced-motion.
- Suite 414/414, Pint, build OK.


## 2026-12-11 — Hapus blok latar di panggung auth & kolase
- Blok Warm White di belakang model (login/daftar) dan blok Lime di belakang kolase "Daftar gratis" dihapus. Tes diperbarui; suite hijau.


## 2026-12-11 — Interlude beranda: kolase foto produk (opsi B)
- Foto model2 di blok "Daftar gratis / Kenali toko" diganti kolase 3 foto produk terbaru (miring, bergaris Asphalt, di atas blok Lime), tiap foto bertautan ke produknya; kolase tidak tampil bila katalog kosong.
- Tes: `test_interlude_is_a_collage_of_real_product_photos_not_a_model`, `test_interlude_collage_is_omitted_without_products`. Suite 413/413, Pint, build OK.


## 2026-12-11 — Blok "Daftar gratis" memakai model2

Foto interlude di beranda diganti dari trio (`casualmodel`) ke `model2` (potret, 547×805): wadah `aspect-[547/805]`, 4 kolom di kanan, blok Lime mulai di bawah bahu. Alt baru `public.home.invite_alt` (ID/EN); foto trio tetap dipakai di carousel hero dengan alt lamanya. Suite 412/412.

---

## 2026-12-11 — Beranda: promosi voucher dicabut, "Paling dicari" diratakan

Atas permintaan user (belum ada diskon yang ditawarkan): blok interlude tidak lagi menampilkan voucher; isinya ajakan daftar (tamu) atau ajakan melihat toko (sudah login), tetap bergaya editorial (judul display raksasa). `promoVoucher` dihapus dari `CatalogController`; fitur voucher di checkout tidak berubah. Paling dicari: angka 01 kini di samping gambar seperti 02–04 sehingga gambar No. 1 dan daftar kanan mulai sejajar; thumbnail daftar diperbesar (7–8,5rem), judul dan harga lebih besar. Suite 412/412.

---

## 2026-12-11 — Beranda (voucher & Paling dicari) editorial brutalism; model2 di halaman auth

Interlude voucher: garis hitam 6px, grid 12 kolom asimetris, nilai diskon raksasa (`data-voucher-offer`), kode voucher sebagai sorotan Lime (bukan kotak bergaris), foto trio digeser ke kanan-bawah di atas blok Lime. Paling dicari (pita Asphalt tetap): produk No. 1 besar di kiri dengan angka 01 raksasa, No. 2–4 sebagai daftar bergaris dengan angka besar + thumbnail di kanan (menggantikan kolase kartu). Halaman masuk/daftar/daftar seller memakai `model2.png` (dipotong `media:campaign --trim`: `model2-360.webp`, `model2-547.webp`, `model2-548.png`), digeser ke kanan agar teks samping tidak tertutup. Sumber model2 hanya 736×947 px, jadi di layar lebar gambar sedikit diperbesar. Tes baru 2 + 1 diperbarui. Suite 412/412.

---

## 2026-12-11 — Customer bisa membuka toko (opsi A: satu akun belanja + berjualan)

Keputusan user: No Resi tetap manual (resi resmi berasal dari kurir); customer boleh menjadi seller dengan akun yang sama. Peran akun tetap `customer`; toko ditandai `seller_status`. Tab baru "Toko saya" (`/akun/toko`, butuh email terverifikasi; email yang sudah terverifikasi tidak diminta ulang): form toko → menunggu persetujuan → ditolak (alasan + ajukan ulang) / disetujui (tautan panel seller). `User::hasStoreApplication()`, `canApplyForStore()`, `isApprovedSeller()` tanpa syarat role seller, scope `sellers()` (termasuk customer pemilik toko) dan `approvedSellers()`. Produk publik kini mensyaratkan toko disetujui + aktif. Daftar Seller admin memuat pengajuan customer. Panel seller: customer belum disetujui → `/akun/toko`. `OrderStatusService`: aturan seller dan pembeli dievaluasi bersamaan untuk akun ganda. Pemilik toko tidak bisa membeli produk tokonya sendiri. Menu akun di header: "Panel seller" untuk customer yang tokonya disetujui. Tes baru `CustomerBecomesSellerTest` (8). Suite 410/410.

---

## 2026-12-11 — Alamat kirim kosong di detail pesanan (panel seller & admin)

`OrderDetail` memformat `checkout.shipping_address` (array) dengan `formatStateUsing`; Filament menjalankannya per nilai array sehingga muncul tujuh baris " · " / ", " kosong. Kini satu `TextEntry` dengan `state()` yang membangun string dari record. Tes baru `test_the_order_page_shows_the_full_shipping_address_once`.

---

## 2026-12-10 — Tentang kami: editorial brutalism

Atas permintaan user, tiga bagian di bawah hero dirombak: garis hitam 6px sebagai pemisah section, grid 12 kolom asimetris (judul raksasa di kiri, langkah offset di kanan; judul retur di kanan, daftar di kiri), angka langkah 01–04 berukuran display tanpa kartu, retur sebagai dua kolom dipisah garis vertikal hitam, tips retur sebagai kalimat besar dengan sorotan Lime, blok "Buka toko" menjadi pita Lime selebar layar dengan judul raksasa dan isi di sisi kanan bawah. Tes baru `test_about_sections_use_editorial_brutalist_layout_without_cards`. Suite 401/401.

---

## 2026-12-10 — Halaman Tentang kami: cara belanja, retur, buka toko

Cara belanja: judul ringkas (Pilih ukuran & warna / Pembayaran terpercaya / Lacak pesanan / Terima & konfirmasi), satu kalimat per langkah, kartu bernomor (nomor Lime di blok Asphalt) + ikon, dibuka `x-section-heading`. Retur: dari satu paragraf menjadi perbandingan "Bisa diretur" / "Tidak bisa diretur" (ikon + teks, bukan warna saja) dan satu baris tips size chart/WhatsApp. Buka toko: blok Asphalt yang terisolasi diganti blok Lime + tombol Asphalt, sama dengan ajakan seller di beranda. Tes baru di `StreetPosterPagesTest` (3). Suite 400/400. QA visual oleh user (screenshot headless gagal).

---

## 2026-12-10 — Admin tidak lagi membuat akun seller

Seller hanya lewat "Daftar sebagai seller" (verifikasi email sendiri → ditinjau admin). Di panel admin: halaman dan tombol "Buat akun seller" dihapus (`SellerResource::canCreate()` false, `CreateSeller` dihapus, field kata sandi di form seller dihapus); admin tetap bisa menyetujui/menolak, mengubah data toko, menonaktifkan, dan reset kata sandi. Halaman Tentang kami: teks "akun toko dibuat oleh admin" diganti, tombol utama kini "Daftar sebagai seller", WhatsApp admin menjadi tautan "Ada pertanyaan? Hubungi admin". Suite 397/397, Pint bersih.

---

## 2026-12-10 — Verifikasi email seller: pengiriman, alamat tampil, ganti email

Email verifikasi sebelumnya tidak terkirim karena `MAIL_MAILER=log` (email hanya ditulis ke `storage/logs/laravel.log`); `.env` lokal kini memakai SMTP Gmail. Halaman verifikasi menampilkan alamat tujuan dan form "Bukan email kamu?" (`PATCH verify-email/email`, `VerificationEmailController`): hanya akun belum terverifikasi, email divalidasi + unik, tautan baru langsung dikirim, throttle 6/menit. Email verifikasi diganti menjadi email KLASO berbahasa Indonesia tanpa gambar (`VerifyEmail::toMailUsing` di `AppServiceProvider`, template `resources/views/vendor/notifications|mail`). Tes baru: `VerificationEmailChangeTest` (4), `VerificationMailTest` (1). Catatan git: merge sebelumnya membawa `filament` ke `main`; kerja dilanjutkan di `main`. Suite 396/396, `npm run build` sukses.

---

## 2026-12-10 — Fase 10C: panel seller Filament

Dashboard seller pindah ke Filament di `/seller` dengan kulit KLASO. Resource Produk, Pesanan, Saldo & pencairan, Mutasi; widget saldo, statistik, grafik 30 hari, produk terlaris (tautan PDF), stok menipis. Seller belum verifikasi → halaman verifikasi email; belum disetujui/ditolak → `/seller/menunggu` (middleware `AuthenticateSeller`, bukan 403). Dashboard seller lama (4 controller, 2 form request, view `seller/*`, partial order-detail/product-form/product-inventory/sales-daily) dihapus. Notifikasi pesanan/pencairan dan navigasi menaut ke panel baru. Tes lama dialihkan ke Livewire Filament; `SalesChartTest` dihapus (grafik SVG lama tidak ada lagi). Suite 391/391, Pint bersih, `npm run build` sukses.

---

## 2026-12-10 — Fase 10B: pencabutan dashboard admin lama

Dashboard admin lama (`/admin/*`: 11 controller, 3 form request, ±20 view Blade) dihapus. Panel Filament pindah ke `/admin`; `User::homeRoute()` admin → `filament.admin.pages.dashboard`. Tersisa dua route biasa: `admin.report.pdf` dan `admin.payouts.proof` (file privat, controller `PayoutProofController`). Tes lama yang tercakup `tests/Feature/Filament/*` dihapus; sisanya dialihkan ke route/Livewire Filament. Perbaikan kulit: topbar kini Asphalt (teks sebelumnya nyaris tak terbaca). Suite 389/389, Pint bersih.

---

## 2026-12-10 — Fase 10B: panel admin Filament (berjalan paralel)

Filament 5 + Livewire 4 terpasang. Panel admin awalnya di `/panel/admin` (kini `/admin`), hanya struktur Filament; tampilan memakai kulit KLASO (`public/css/klaso-panel.css`: Asphalt/Warm White/Lime, Archivo + Manrope, radius 0.25rem, Lime hanya di permukaan gelap, reduced-motion). Tailwind 4 tidak diperlukan karena kulit ditulis sebagai CSS biasa di atas variabel Filament. Resource: Seller (setujui/tolak/reset sandi/buat akun), Brand, Kategori + size chart, Produk (form varian/foto/size chart lewat `ProductService`, setujui/tolak/rekomendasi), Pesanan (lihat, batalkan), Refund, Pencairan (bukti transfer, tolak), Voucher, Ulasan, Jejak Pembayaran, Pengaturan komisi, dashboard (statistik, grafik 30 hari, produk terlaris, tautan PDF). Akses: admin aktif (`User::canAccessPanel`); panel seller (`/panel/seller`) hanya seller terverifikasi + disetujui + aktif. Bahasa Indonesia dipaksa lewat `SetLocale:id`; menu pengguna memakai logout, profil, dan "Lihat toko" milik KLASO.

Catatan: `blade-ui-kit/blade-icons` (dependensi Filament) mendaftarkan `<x-icon>` dan menimpa komponen ikon KLASO; diatasi dengan `components.default = ''` di `config/blade-icons.php`. Aset Filament diabaikan git dan dibuat ulang oleh `filament:upgrade` (composer post-autoload-dump).

Tes baru: `tests/Feature/Filament/*` (28) + `FilamentPanelAccessTest` (3). Suite 410/410, Pint bersih. Dashboard lama `/admin/*` masih ada; dicabut bersamaan dengan dashboard seller lama saat Fase 10C selesai (satu putaran penulisan ulang tes). Berikutnya: Fase 10C (panel seller).

---

## 2026-12-10 — Fase 10A: pendaftaran seller + persetujuan admin

Revisi user #2 dan #4. `/register` kini punya pilihan akun "Daftar" / "Daftar sebagai seller" (`/register/seller`, akun seller hanya lewat sini; `role` yang dikirim ke `/register` diabaikan). Alur seller: daftar → verifikasi email → menunggu persetujuan admin (`/seller/menunggu`) → dashboard. `RoleMiddleware` menahan seller yang belum verifikasi atau belum disetujui. Admin menyetujui/menolak (alasan wajib) dari bagian "Menunggu persetujuan" di Manajemen seller; seller diberi tahu lewat email (`SellerApplicationDecided`). Seller buatan admin langsung `approved`; seller lama di-backfill `approved`. Kolom baru: `seller_status`, `seller_reviewed_at`, `seller_rejection_reason`. Tes `SellerOnboardingTest` (13), suite 379/379, Pint bersih, build OK. Berikutnya: Fase 10B (panel admin Filament) dan 10C (panel seller Filament).

---

## 2026-12-10 — Daftar periksa rilis

`docs/deploy.md` baru (env production, Midtrans/RajaOngkir, email, antrean, penjadwal, build). `.env.example`: `APP_NAME=KLASO` dan `RAJAONGKIR_BASE_URL` ditambahkan.

---

## 2026-12-10 — Pembaruan keamanan dependensi

`composer update laravel/framework nesbot/carbon "symfony/*" --with-all-dependencies`: laravel/framework 13.34.0 → 13.46.0, nesbot/carbon 3.14.1 → 3.15.2, symfony/* 8.1.x → 8.2.0 (plus guzzle, league/*, dll. sebagai turunan; `symfony/polyfill-uuid` dihapus). `composer audit`: dari 34 advisori menjadi **0**. Suite 366/366 hijau dan `npm run build` OK setelah pembaruan. Tidak ada perubahan kode aplikasi. Catatan: `pint --test` seluruh proyek masih menandai 3 berkas lama di luar pekerjaan ini (`HomeController`, `ProductController`, `Models/Voucher`); tidak disentuh.

---

## 2026-12-10 — I-35 diperbaiki; I-38/I-43/I-49 ditutup

`CartService::currentOrCreate()` memanggil `setRelation('cart', ...)` pada User; tes baru di `CartTest` (RED lalu GREEN). I-38, I-43, I-49 (cek visual) ditandai selesai karena user menyatakan QA manual berhasil. Suite hijau.

---

## 2026-12-10 — Keputusan user: I-25, I-26, I-36, I-48, Q-02/03; export PDF dan kebijakan retur

- **I-25/I-26/I-48/Q-02:** keputusan dicatat di `issue.md`, tanpa perubahan kode.
- **I-36:** `barryvdh/laravel-dompdf` (^3.1) ditambahkan. `Seller\ReportController@pdf` dan `Admin\ReportController@pdf`, view `reports/sales`, rute `seller.report.pdf` dan `admin.report.pdf` (throttle 10/menit), tautan unduh di dashboard. 5 tes `SalesReportPdfTest` (tes tautan dashboard ditulis setelah implementasinya).
- **Q-03:** kebijakan retur (hanya bila barang tidak sesuai katalog; salah pilih ukuran bukan alasan) tampil di halaman Tentang (`public.about.return_*`, ID/EN). Tes `ReturnPolicyTest` (RED lalu GREEN).
- 365/365 hijau, Pint bersih.

---

## 2026-12-10 — I-27: rekening pencairan tersimpan di profil seller

Keputusan user: rekening disimpan sekali, tetap bisa diedit. Migrasi `2026_12_10_130000` (3 kolom di `users`), `User::hasPayoutAccount()`, aturan `required_with` (semua atau tidak sama sekali) di `ProfileUpdateRequest`, fieldset "Rekening pencairan saldo" di form profil seller, `BalanceController@requestPayout` memakai rekening tersimpan (isian dikirim diabaikan) atau, bila belum ada, mewajibkan dan menyimpan isian pertama. Halaman saldo menampilkan ringkasan rekening + tautan ubah. Tes `SellerPayoutAccountTest` (6, RED lalu GREEN). 359/359 hijau. Migrasi sudah dijalankan di DB dev.

Keputusan lain dari user (belum dikerjakan): I-36 = export **PDF saja**; I-25 = pesanan boleh dibatalkan sebelum dibayar, setelah dibayar tidak boleh; Q-02 = login hanya dengan email.

---

## 2026-12-10 — I-24 selesai, halaman admin jejak pembayaran, I-44 diterima

- **I-24:** tabel `payment_events` (migrasi `2026_12_10_120000`), model `PaymentEvent`, `PaymentService::audit()` untuk sumber `notification`, `status_check`, `simulation`; hasil `processed`/`amount_mismatch`/`rejected_signature`/`unknown_order`; payload hanya disimpan bila tanda tangan sah; kegagalan audit tidak pernah memblokir pembayaran (savepoint + try/catch). 3 tes di `PaymentTest`.
- **Halaman admin** `/admin/jejak-pembayaran` (menu "Jejak bayar"): read-only, filter hasil, paginasi 30. 2 tes di `AdminPaymentEventsTest`. 353/353 hijau.
- **Insiden:** halaman galat "relation payment_events does not exist" karena migrasi masih Pending di DB `bd`; `php artisan migrate` dijalankan, tabel ada.
- **I-44** diterima apa adanya (fallback PNG hanya untuk browser tanpa WebP).

---

## 2026-12-10 — Fase 9 ditutup

QA manual `phase-9-qa.md` dinyatakan berhasil oleh user; `phase/README.md` dan `phase-9-street-poster.md` ditandai ✅. Backlog tersisa di `issue.md` bersifat keputusan produk atau perbaikan opsional (I-24, I-25/26, I-27, I-36, I-44, I-48), bukan bug aktif.

---

## 2026-12-10 — I-37: filter katalog multi-pilih

`CatalogController::catalogFilters` menerima daftar nilai untuk `size` dan `color` (maks. 12, string biasa; array bersarang dan nilai kosong dibuang), `Product::scopeInStock` memakai `whereIn`. Form filter memakai checkbox `size[]`/`color[]` (chip "Semua" dihapus; tanpa pilihan = semua). Penghitung filter aktif menghitung tiap nilai. Tes: 3 baru + 2 disesuaikan di `CatalogFilterTest` (RED lalu GREEN). Suite hijau, build OK. Perlu dicek user di browser.

---

## 2026-12-10 — I-28: ubah ulasan sendiri

`ReviewController@update` + rute `account.reviews.update` (PATCH, throttle 20/menit). Hanya pemilik ulasan (404 untuk orang lain), rating 1–5, dan ulasan yang tidak disembunyikan admin. Halaman pesanan menampilkan `<details>` "Ubah ulasan" berisi form terisi. Kunci lang `review_edit`/`review_save` (ID/EN). Tes: 3 baru di `WishlistAndReviewTest` (RED lalu GREEN). 345/345 hijau. Perlu dicek user di browser.

---

## 2026-12-10 — Menu akun di header desktop (bug logout)

Laporan user: ikon profil di header langsung membuka halaman pesanan sehingga tidak ada cara keluar di desktop (logout hanya ada di drawer mobile). Kini user yang login mendapat menu dropdown (`data-account-menu`): Akun, Profil, Keluar; tamu tetap tautan Masuk. Alpine, Escape/klik luar menutup, `role=menu`, target ≥44px. Tes: `test_signed_in_users_get_an_account_menu_with_logout_on_desktop` (RED lalu GREEN) dan tes tamu. 342/342 hijau. **Perlu dicek user di browser** (terang/gelap, bingkai Asphalt). Catatan: tanpa JS menu tertutup (sama dengan drawer mobile).

---

## 2026-12-10 — I-21: popup Snap

`OrderController@pay` membalas JSON (`token`, `redirect_url`, `finish_url`) untuk permintaan JSON dan 422 bila gateway tak tersedia; permintaan biasa tetap redirect. Form di `customer/orders/show` memuat `data-snap-pay` + client key + URL `snap.js` (sandbox/production) hanya bila client key ada. `resources/js/snap.js` memuat snap.js, memanggil `snap.pay`, dan setelah sukses/pending/error menuju `finish_url` (yang mengecek status ke Midtrans); gagal apa pun jatuh ke submit biasa. Tes: 3 baru di `PaymentTest` (RED lalu GREEN). 340/340 hijau, build OK. **Perlu dicoba user di browser** (popup, tutup popup, bayar via simulator).

---

## 2026-12-10 — I-14: tukar ukuran antar varian

Tes baru gagal (500 karena unique index `product_id,size,color` dan `sku`), lalu lulus setelah `syncVariants` memarkir baris yang berubah pada nilai sementara sebelum menyimpan nilai akhir. Berjalan dalam transaksi yang sama, jadi kegagalan validasi tetap membatalkan semuanya. Suite hijau.

---

## 2026-12-10 — I-17: ID wilayah demo diganti ID RajaOngkir asli

Seed lama menaruh ID flat (1–8) di asal seller dan alamat customer demo, sehingga ongkir dihitung dari tempat yang salah saat key asli dipakai. `UserSeeder` kini memetakan ke ID kecamatan asli (Medan Baru 41055, Gambir 17601, Coblong 4916, Gubeng 69243, Gondokusuman 31409, Denpasar Barat 26027, alamat customer Medan Kota 41085) bila key terisi; tanpa key tetap ID flat. Seeder juga memperbaiki akun yang sudah ada. Tes baru `UserSeederShippingIdsTest` (2 RED lalu GREEN). 336/336 hijau. **Untuk DB dev:** jalankan `php artisan db:seed --class=UserSeeder`.

---

## 2026-12-10 — I-23 selesai: Midtrans sandbox end-to-end

User menjalankan alur penuh (checkout, Snap, simulator, webhook lewat `cloudflared`) dan melaporkan webhook berhasil. Endpoint `/payment/midtrans/notification` terbukti menerima notifikasi bertanda tangan sah dan menolak yang palsu (403). Tidak ada perubahan kode.

---

## 2026-12-10 — Rapikan data tarif RajaOngkir

- Temuan I-16: deskripsi POS berupa angka ("240") kini diabaikan oleh `RajaOngkirShippingRateProvider`; etd kosong (J&T) sudah null. Tes `test_numeric_descriptions_and_empty_etd_from_the_live_api_are_cleaned` (RED lalu GREEN). Checkout merangkai deskripsi dan etd dengan pemisah `·` tanpa titik menggantung. 333/333 hijau.

---

## 2026-12-10 — Uji kunci sandbox (I-16, I-23) dan lisensi foto

- RajaOngkir: pencarian tujuan dan hitung ongkir via provider aplikasi berhasil dengan key asli (I-16 selesai).
- Midtrans: kunci sandbox valid, Snap mengembalikan token (tanpa menyentuh DB). Pembayaran + webhook end-to-end belum diuji (butuh tunnel, I-23 tetap terbuka sebagian).
- User menyatakan foto `model.png`/`casualmodel.png` bebas dipakai (I-42, I-45 selesai). QA manual butir 1–14 dinyatakan berhasil oleh user ("Berhasil").
- Kunci di `.env` tidak ditampilkan atau dicatat.

---

## 2026-12-10 — Lanjutan: salinan profil ikut locale, MASTER.md disinkronkan

- Form profil (info akun, kata sandi, hapus akun) memakai `lang/*/shop.php` kunci `profile_form` (ID/EN). Tes `test_customer_profile_copy_follows_the_locale` (RED lalu GREEN).
- Rute `/profile` memakai `SetLocale:staff`: customer mengikuti pilihan bahasa, seller/admin tetap Indonesia. Bagian khusus seller (WhatsApp, nama usaha, alamat asal) tetap hardcoded Indonesia karena dashboard memang hanya ID.
- `design-system/klaso/MASTER.md`: ukuran H1 hero disamakan dengan kode (`clamp(3.5rem,11vw,9.5rem)`).
- Verifikasi: 332/332 hijau, Pint bersih.

---

## 2026-12-10 — Sinkronisasi dokumen, tes hero, I-39 (profil customer ke layout toko)

- **Tes hero** (`StreetPosterQaTest`): dua tes usang disesuaikan dengan hero saat ini (satu kata outline "KLASO", tanpa blok Warm White); tes kedalaman diganti `test_hero_depth_comes_from_an_outline_echo_and_flat_colour_only` (gema outline di belakang model, tanpa lapisan Asphalt/gradien).
- **I-39 selesai:** profil customer kini di layout toko (`profile/customer.blade.php` + `x-account-shell`, tab Profil aktif). Seller/admin tetap di layout dashboard (`profile/edit`). `ProfileController@edit` memilih view berdasarkan role. `x-account-shell` dapat prop `flash` (false di profil agar status `profile-updated` tidak tampil mentah). `layouts/app` diberi penanda `data-dashboard-shell`. Tes: `test_customer_profile_uses_the_storefront_layout_with_account_tabs` (RED lalu GREEN) dan `test_sellers_keep_the_dashboard_layout_on_the_profile_page`.
- **Commit user yang belum tercatat** (disinkronkan ke dokumen): `58faf88` (rename brand ke KLASO di dokumen desain + catatan kedalaman hero), `1990722` (login/register, carousel hero, gambar dummy), `fb536ce` (**announcement bar dihapus**: komposer, lang, header, tes), `797216d` (merge), `c146b9b` (grid kolase "Terlaris": `product-grid` `layout=collage`), `b62f5cb` (judul hero diperkecil ke `clamp(3.5rem,11vw,9.5rem)`; **`design-system/klaso/MASTER.md`** dan `pages/` dihasilkan ui-ux-pro-max 2026-12-09).
- Dokumen desain: bagian announcement bar di `components.md`, `layout.md`, `design.md`, `colors.md` ditandai dihapus; `design.md` memuat catatan hero terkini; `phase/README.md` diperbarui (KLASO, Street Poster); `docs/design-system/` tetap sumber utama, `design-system/klaso/MASTER.md` = ringkasan turunan (bila bertentangan, docs/design-system menang).
- Rencana `2026-12-03-fase7-redesign.md`: seluruh kotak dicentang (Fase 7 ✅ sejak lama).
- Verifikasi: 331/331 hijau, Pint bersih, `npm run build` OK.

---

## 2026-12-04 — Identitas per halaman (Street Poster di semua halaman)

Atas permintaan user: gaya diterapkan ke semua halaman toko, masing-masing dengan ciri sendiri. Komponen baru `x-page-banner` (varian `lime` dan `asphalt`) plus komposisi khusus: katalog (banner Lime + gema outline), direktori toko (banner Asphalt + bilah Lime), halaman toko (penanda Lime pada nama), detail produk (galeri di atas blok Lime offset), keranjang (badge jumlah Lime), akun (judul display + tab "locker"), 404 (panggung Lime). Checkout tetap minimal. Tanpa gerak baru di halaman belanja. Tes dulu (RED 8), **303/303 hijau**, Pint bersih, build OK, smoke 200. Belum dilihat di browser. Tabel identitas ada di `docs/design-system/design.md`.

**File berubah:** `components/page-banner` (baru), `public/catalog/index`, `public/sellers/index|show`, `public/cart/index`, `partials/product/gallery`, `components/account-shell`, `errors/404`, `StreetPosterPageIdentityTest`, `docs/design-system/design.md`, `claude-instructions.md`

## 2026-12-04 — Perbaikan: hero tidak muncul di layar lebar

Lihat `docs/error.md`. Section hero diberi tinggi minimum di `lg`; tes regresi ditambah. 294/294 hijau, build OK. Perlu dikonfirmasi user di browser.

**File berubah:** `public/home.blade.php`, `StreetPosterQaTest`, `docs/error.md`

## 2026-12-04 — Hero: kedalaman latar (blok datar + kata outline ulang)

Atas permintaan user (latar terasa polos): ditambah satu blok datar **Warm White** di belakang model dan satu kata outline "KLASO" di kanan-atas, keduanya `aria-hidden` dan tanpa konten. Blok sengaja terang karena model hilang di atas Asphalt (terukur di Fase 0). Dites dulu (RED 2), **293/293 hijau**, Pint bersih, build OK. Posisi belum dilihat di browser; cek di 768–1100 px (I-49).

**File berubah:** `public/home.blade.php`, `StreetPosterQaTest`, `docs/design-system/design.md`

## 2026-12-04 — Branch dan nama brand: URBANRA → KLASO

- Working tree ternyata berada di branch `redesign` tanpa pekerjaan Fase 9 (commit `aa70550` ada di `main`). Atas pilihan user, `main` di-merge ke `redesign` (fast-forward); pekerjaan lanjutan di `redesign`.
- Nama brand diganti jadi **KLASO** di views, lang (ID/EN), CSS, config Tailwind, tes, dan `docs/design-system/`. Dites lebih dulu (RED 2 + tes baru `test_the_brand_is_called_klaso_everywhere_users_can_see_it`), **292/292 hijau**, Pint bersih, build OK. Wordmark footer diperbesar (`clamp(5rem,32vw,28rem)`) karena kata kini 5 huruf.
- Catatan riwayat (`progress.md`, `issue.md`, `phase/*`, `docs/superpowers/*`) sengaja **tidak** ditulis ulang: istilah "URBANRA" di sana adalah catatan masa lalu. `.env` (`APP_NAME=Laravel`) tidak disentuh.

**File berubah:** views, `lang/{id,en}`, `resources/css/app.css`, `tailwind.config.js`, `docs/design-system/*`, `LocaleCopyTest`, `StorefrontLayoutTest`, `StreetPosterQaTest`

---

## 2026-12-04 — About: foto hero diganti ke model.png

Atas permintaan user (tangkapan layar halaman Tentang). Tes diperbarui lebih dulu; suite hijau, build OK.

**File berubah:** `public/about.blade.php`, `StreetPosterPagesTest`, `LocaleCopyTest`

---

## 2026-12-04 — Fase 9 / Fase 6: QA ✅ otomatis, 🟡 manual menunggu user

Ditambah tes kontras bingkai Asphalt dan `StreetPosterQaTest` (gambar punya ukuran + alt, tanpa `vh`/`h-screen`, tanpa teks Lime di permukaan terang, hero tidak menyembunyikan CTA). Temuan: `min-h-screen` dan `65vh` diganti `dvh`/`svh`. **291/291 hijau**, Pint bersih, build OK. Daftar cek manual: [phase/phase-9-qa.md](phase/phase-9-qa.md) (I-51).

**File berubah:** `tests/Feature/StreetPosterQaTest.php`, `tests/Unit/DesignTokenContrastTest.php`, `layouts/app|guest`, `errors/404`, `docs/phase/phase-9-qa.md`

## 2026-12-04 — Fase 9 / Fase 5: halaman belanja ✅ (berhenti di akhir fase)

Bingkai foto radius 0, checkout dengan header sederhana (tanpa announcement bar, navigasi, footer, gerak), kode voucher Lime di announcement bar, About dengan judul display, panel auth Lime dengan cut-out. TDD: RED lalu **279/279 hijau**, Pint bersih, build OK, smoke 200. Belum dilihat di browser. Detail: [phase/phase-9-street-poster.md](phase/phase-9-street-poster.md).

**File berubah:** `components/product-card`, `partials/product/gallery`, `partials/site-header`, `partials/checkout-header` (baru), `layouts/public|guest`, `customer/checkout/show`, `public/about`, `StorefrontComposer`, `lang/{id,en}/shop.php`, `StreetPosterPagesTest`, `StorefrontLayoutTest`

## 2026-12-04 — Fase 9 / Fase 4: motion native ✅ (berhenti di akhir fase)

Modul `motion.js` (reveal + parallax, tanpa library) dan CSS entrance hero; semuanya hanya aktif saat gerak diizinkan, final-state tanpa JS/reduced-motion, tidak ada hook di katalog/keranjang/checkout. TDD: RED lalu **274/274 hijau**, Pint bersih, build OK, smoke 200. Gerak belum dilihat di browser (I-50). Detail: [phase/phase-9-street-poster.md](phase/phase-9-street-poster.md).

**File berubah:** `resources/js/motion.js`, `resources/js/app.js`, `resources/css/app.css`, `layouts/public`, `public/home`, `partials/home/product-grid`, `MotionFoundationTest`

## 2026-12-04 — Fase 9 / Fase 3: hero Lime dan homepage statis ✅ (berhenti di akhir fase)

`media:campaign` mendapat `--trim`/`--widths`/`--fallback-width` (TDD), `model.png` diproses jadi WebP responsif (1280 px = 131 KB). Homepage dibangun ulang: hero Lime dengan dua kata raksasa dan model cut-out, strip nilai Asphalt, pintu kategori asimetris, interlude Warm White dengan foto trio, wordmark raksasa di footer. **268/268 hijau**, Pint bersih, build OK, smoke 200. Komposisi belum dilihat di browser (I-49). Detail: [phase/phase-9-street-poster.md](phase/phase-9-street-poster.md).

**File berubah:** `app/Console/Commands/BuildCampaignImages.php`, `public/images/campaign/model-*`, `resources/views/public/home.blade.php`, `partials/home/campaign-picture`, `partials/site-footer`, `resources/css/app.css`, `lang/{id,en}/public.php`, `HomePageTest`, `BuildCampaignImagesTest`

## 2026-12-04 — Fase 9 / Fase 2: token, font, bingkai Asphalt ✅ (berhenti di akhir fase)

Palet Street Poster kini aktif di seluruh situs (terang dan gelap); header, announcement bar, dan footer jadi bingkai Asphalt yang sama di dua tema. Font Archivo (condensed lewat sumbu lebar) dan Manrope di-host sendiri. TDD: 8 tes RED, lalu **262/262 hijau**, Pint bersih, `npm run build` OK, smoke `/`, `/tentang-kami`, `/login`, `/register`, `/keranjang` 200. Detail: [phase/phase-9-street-poster.md](phase/phase-9-street-poster.md). Catatan terbuka: I-48.

**File berubah:** `resources/css/app.css`, `tailwind.config.js`, `package.json`/`package-lock.json`, `public/fonts/*`, komponen `button`/`badge`, `partials/site-header|site-footer`, `layouts/public|guest`, `public/home|about`, `admin/index`, tes `StreetPosterFoundationTest`, `NoLegacyStylesTest`

## 2026-12-04 — Fase 9 / Fase 1: dokumen design-system Street Poster ✅ (berhenti di akhir fase)

User memilih **Archivo condensed** dan **latar Lime**. Hanya dokumen dan satu tes yang berubah; **tidak ada kode situs**. Detail: [phase/phase-9-street-poster.md](phase/phase-9-street-poster.md).

- Direvisi 9 file di `docs/design-system/`; baru `photography.md` dan `motion.md`.
- `DesignTokenContrastTest` ditulis dulu: RED (10 gagal karena token belum ada di `app.css`), hijau di Fase 2.
- Asumsi bawaan (belum dijawab user): hex Lime, kata hero, radius.

**File berubah:** `docs/design-system/*`, `tests/Unit/DesignTokenContrastTest.php`, `docs/phase/*`, `docs/issue.md`, `docs/progress.md`

## 2026-12-04 — Fase 9 / Fase 0: validasi arah "Street Poster" ✅ (menunggu keputusan user)

Rencana disetujui user (analisis arah baru: Experimental Streetwear × Fashion Editorial × Oversized Typography). Fase 0 hanya validasi; **tidak ada kode situs yang berubah**. Detail: [phase/phase-9-street-poster.md](phase/phase-9-street-poster.md).

- Aset baru `public/images/model.png` diukur (seluruh piksel subjek terhadap 6 kandidat latar). Hero Asphalt gugur karena jaket hitam menghilang (49% piksel <1,5:1); latar Lime dan Warm White 0%.
- Koreksi atas rencana: foto trio `casualmodel.png` juga lebih cocok di Warm White (6%) daripada Asphalt (32%), jadi interlude trio tidak boleh di Asphalt.
- Archivo berhasil diverifikasi punya sumbu lebar (wdth 62–125); Tailwind 3 yang aktif (plugin v4 di `package.json` tak terpakai).
- Foto hero dipangkas 3079×4982, WebP 960 px = 95 KB (anggaran 180 KB aman).
- Maket statis di scratchpad (`/tmp/claude-1000/s/311193402182/scratchpad/mock/index.html`): 3 font, 3 latar, mobile, tabel kontras. Belum dilihat di browser oleh saya (tidak ada pratinjau otomatis).
- Satu insiden kecil: pengukuran 4 titik awal pada trio meleset (titik jatuh di area gelap); diganti pengukuran seluruh piksel.

**File berubah:** `docs/phase/phase-9-street-poster.md` (baru), `docs/phase/README.md`, `docs/progress.md`, `docs/issue.md`

## 2026-12-04 — Revisi UI mengikuti design-system + ui-ux-pro-max (toko profesional) 🟡 (menunggu cek visual)

Rencana: `~/.claude/plans/…` (disetujui user). Acuan: `docs/design-system/` (sumber kebenaran) + skill `.claude/skills/ui-ux-pro-max` (pola Hero-Centric, Exaggerated Minimalism untuk hero, Minimalism & Swiss untuk halaman belanja). Keputusan user: **sudut kembali ke design-system** (`--radius: 0.625rem`, tanpa pill), beranda mengikuti `layout.md` dengan elemen konversi ringkas, cakupan seluruh halaman toko. Menggantikan entri bento di bawahnya.

- **Sudut:** `--radius: 0.625rem`; mapping `DEFAULT: 'var(--radius)'` dihapus dari `tailwind.config.js`. `rounded-full` dikembalikan hanya untuk avatar toko/inisial dan titik kecil. Tes baru `NoLegacyStylesTest::test_radius_follows_the_design_system_and_no_pills` (tombol dan badge tidak boleh pill).
- **Announcement bar** (semua halaman toko, `bg-deep`, satu baris): voucher yang benar-benar bisa dipakai (`Voucher::usableNow()`, scope `running()`), selain itu "Ongkir dihitung otomatis · Pembayaran aman via Midtrans". Data dari `StorefrontComposer::announcement()`.
- **Beranda** (urutan `layout.md`):
  - hero editorial `bg-deep` dengan satu judul kapital "Siap ke jalan.", baris diskon jujur, satu CTA utama, dan foto `casualmodel` menempel di tepi bawah
  - strip nilai 4 item (teks polos, tanpa kotak)
  - pintu kategori
  - Baru masuk
  - banner kampanye editorial (voucher aktif → ajakan daftar untuk guest → jelajahi toko)
  - Terlaris (4 produk)
  - cerita brand dan ajakan buka toko
  - bukti "N produk dari M toko lokal" hanya tampil bila ada produk
- **Kartu produk:** tanpa border, foto 4:5 `rounded-lg`, badge di kiri atas, hati wishlist kanan atas, nama `font-medium`, harga `tabular-nums`; kapital pada brand dan badge dihapus.
- **Sapuan halaman lain:**
  - kelas `.eyebrow` jadi label kecil sentence case
  - eyebrow dibuang di Katalog, Tentang, dan Daftar toko
  - judul Tentang tidak lagi kapital
  - judul kolom footer dan legenda filter sentence case
  - sidebar filter katalog `sticky`
  - detail produk mendapat 3 baris info (pembayaran aman, ongkir, resi) di bawah tombol; tidak ada klaim retur
- Tes baru: announcement bar (StorefrontLayoutTest), garis bukti beranda (HomePageTest), info detail produk (ProductDetailPageTest), radius (NoLegacyStylesTest).
- Hasil: suite **245/245**, Pint bersih, build sukses, smoke pgsql `/`, `/katalog`, detail produk, `/keranjang`, `/tentang-kami`, `/penjual`, `/login`, `/register` semua 200.

## 2026-12-04 — (digantikan) Revisi landing dengan skill ui-ux-pro-max (feedback "AI slop") 🟡 (menunggu cek visual)

Acuan: skill `.claude/skills/ui-ux-pro-max`. Hasil `--design-system` dan `--domain style/landing/ux`, plus `--stack html-tailwind`, dipakai sebagai daftar periksa. Arah yang dipilih: **Minimalism & Swiss Style × Bento Grid Showcase**: radius 0, tanpa bayangan/gradien, satu aksen, satu CTA utama, hierarki lewat ukuran dan jarak. Palet/font usulan skill (oranye, Rubik) **tidak** dipakai karena bertentangan dengan design-system URBANRA.

- **Hero:** satu blok bento bergaris 1px (12 kolom), terdiri dari:
  - sel teks: judul "Sneakers & hoodie / diskon hingga N%" (atau "dari toko lokal"), lead, satu CTA utama, dan satu link sekunder
  - sel foto hijau hutan dengan cut-out menempel di tepi bawah
  - dua sel angka nyata (`<dl>`: produk tersedia, toko lokal; disembunyikan bila 0)
  - baris kepercayaan 4 sel di blok yang sama
- **Dihapus** (ciri "slop"):
  - chip/eyebrow kapital berspasi
  - bidang diagonal `clip-path` (hero, Tentang, panel login)
  - stiker mengambang
  - gradien di panel login
  - judul kapital di tile dan banner (kapital kini hanya untuk h1 hero)
  - teks kode voucher yang ditulis dua kali
  - "Baru masuk" ganda (eyebrow banner kini memakai nama kategori)
- Jarak antar seksi diseragamkan (`pt-16 sm:pt-20`).
- Copy `public.home` diperbarui:
  - dihapus: `eyebrow_*`, `picks_eyebrow`, `voucher_title`, `banner_new_*`, `banner_trend_*`
  - ditambah: `voucher_code_label`, `banner_{sneakers,hoodies}_title`
- Tes baru `test_hero_stat_cells_count_public_products_and_stores_and_hide_when_empty`.
- Hasil: suite **243/243**, Pint bersih, build sukses, smoke pgsql `/`, `/tentang-kami`, `/login`, `/register` 200.

**File berubah:** `resources/views/public/{home,about}.blade.php`, `resources/views/layouts/guest.blade.php`, `lang/{id,en}/public.php`, `tests/Feature/HomePageTest.php`

## 2026-12-04 — Landing "conversion-focused" + bento kaku (tanpa lengkungan) 🟡 (menunggu cek visual)

Permintaan user: gaya conversion-focused, bento grid kaku tanpa sudut membulat, pola mengikuti gambar acuan, dan foto model + sepatu diganti `public/images/casualmodel.png`.

- **Sudut kotak di seluruh situs:** `--radius: 0` di `resources/css/app.css` (sebelumnya 0.625rem), dan `rounded` default Tailwind ikut token. `rounded-full` hanya tersisa di swatch warna, titik jumlah keranjang, dan titik status admin. Dijaga oleh tes `NoLegacyStylesTest::test_corners_are_square_except_small_dots`.
- **Landing baru** (`resources/views/public/home.blade.php`), sel kotak bergaris 1px:
  1. Hero: chip, judul dua baris (baris kedua hijau), CTA "Belanja sekarang" + "Lihat koleksi", cut-out `casualmodel` di atas bidang diagonal hijau hutan, dan stiker jumlah produk/toko.
  2. Trust bar 4 sel: pembayaran aman (Midtrans), ongkir otomatis, pesanan bisa dilacak, toko lokal. "Easy returns" **tidak** dipakai karena fitur retur belum ada (Q-03).
  3. "Pilihan teratas untukmu": 4 produk terlaris + tile promo.
  4. Dua banner kategori: gelap (sneakers) dan terang (hoodie). URL dari `categoryEntries`, fallback ke katalog.
  5. Baru masuk, lalu cerita + ajakan buka toko.
- **Angka jujur** (`CatalogController::home`):
  - Diskon di hero = diskon terbesar produk **publik**, dibulatkan ke bawah. Tanpa diskon, judul memakai baris "koleksi terbaru".
  - Jumlah produk dan toko dari data.
  - Tile promo menampilkan voucher yang benar-benar bisa dipakai (aktif, dalam periode, kuota tersisa). Tanpa voucher: ajakan daftar untuk guest, atau "jelajahi toko" untuk yang sudah login.
  - Tanpa slider, karena fotonya hanya satu.
- **Kartu produk:**
  - badge sale menampilkan `-N%` (`Product::discountPercent()`, dibulatkan ke bawah)
  - tombol wishlist (hati) untuk guest/customer, dengan status `aria-pressed` (`User::wishlistIds()` di-memo, satu query)
  - foto 1:1
- **Foto:**
  - `media:campaign` kini menerima PNG transparan (alpha tetap di WebP, fallback PNG). Default sumber `public/images/casualmodel.png` → `public/images/campaign/casualmodel-{800,1200,1600}.webp` + `casualmodel-1200.png`.
  - Dipakai di hero, panel login/daftar, dan halaman Tentang (alt baru).
  - Turunan `hoodie-*` di `public/images/campaign/` dihapus. File asli `public/images/hoodie.jpg` dan `public/images/shoes/*` **dibiarkan** tapi tidak dipakai lagi.
- Ikon baru: `shield-check`, `truck`, `package`, `store`. Copy `public.home` ID/EN ditulis ulang: kunci `campaign_*`, `categories_heading`, `shop_category`, `best_heading`, dan `how_cta` dihapus.
- Tes baru: HomePageTest (hero casualmodel, diskon terbesar jujur, trust bar, tile voucher/daftar), ProductCardTest (-%, wishlist), BuildCampaignImagesTest (PNG transparan), NoLegacyStylesTest (sudut).
- Hasil: suite **242/242**, Pint bersih, build sukses, smoke pgsql `/`, `/tentang-kami`, dan `/login` 200 (hero: "diskon hingga 17%").

**File berubah:**
- `app/Console/Commands/BuildCampaignImages.php`
- `app/Http/Controllers/CatalogController.php`
- `app/Models/{Product,User}.php`
- `resources/css/app.css`, `tailwind.config.js`
- `resources/views/public/{home,about}.blade.php`, `resources/views/partials/home/campaign-picture.blade.php`, `resources/views/layouts/{guest,navigation}.blade.php`
- `resources/views/components/{product-card,seller-card,icon}.blade.php`
- `resources/views/partials/product/purchase-panel.blade.php`, `resources/views/public/sellers/show.blade.php`
- `lang/{id,en}/public.php`
- tes di atas

## 2026-12-04 — Eksperimen: parallax di landing page ❌ dibatalkan user

Semua dihapus atas permintaan user: `partials/home/showcase`, `resources/js/parallax.js`, `public/images/showcase/`, kunci lang `showcase_*`/`angle_*`, dan tesnya. Catatan di bawah hanya arsip.

- Bagian baru "Lihat dari setiap sudut" tepat setelah hero (`partials/home/showcase`, latar `bg-deep`):
  - sneakers tampak samping di tengah, tampak atas di belakang, sol di depan; masing-masing bergeser dengan kecepatan berbeda saat scroll
  - kata besar transparan di latar bergeser ke samping
  - deretan 4 sudut (samping, atas, belakang, sol) bergeser bertingkat
  - tombol "Belanja sneakers" memakai URL kategori yang sudah ada (fallback ke katalog)
- Gambar: 5 PNG dari `public/images/shoes` (±2 MB per file) dipotong ke area yang terlihat lalu diubah ke WebP transparan di `public/images/showcase/` (16–91 KB; 640/1280 px untuk foto lebar, 320/640 px untuk foto tegak). Dibuat dengan skrip GD sekali jalan.
- `resources/js/parallax.js` tanpa library:
  - atribut `data-parallax-scene` (bagian) dan `data-parallax` / `data-parallax-x` (geseran px)
  - hanya mengubah `transform`, paling banyak sekali per frame, hanya saat bagian terlihat (IntersectionObserver)
  - mati total bila `prefers-reduced-motion`; tanpa JS susunannya statis
- Copy ID/EN di `public.home.showcase_*` dan `angle_*`.
- Tes baru di `HomePageTest` (1). Suite **236/236**, Pint bersih, build sukses, halaman `/` di pgsql 200.

## 2026-12-03 — Fase 7 (redesign URBANRA) ✅ selesai (menunggu cek visual user)

Spec: [superpowers/specs/2026-12-03-fase7-redesign-design.md](superpowers/specs/2026-12-03-fase7-redesign-design.md) · Rencana: [superpowers/plans/2026-12-03-fase7-redesign.md](superpowers/plans/2026-12-03-fase7-redesign.md). Acuan visual `docs/design-system/` (URBANRA, hijau hutan, menggantikan rencana "monokrom").

### Task 1 — Token, font, Tailwind ✅
- Token warna URBANRA (terang + gelap) di `resources/css/app.css` sebagai channel RGB, dipetakan ke nama semantik (`background`, `foreground`, `card`, `primary`, `muted`, `accent`, `destructive`, `success`, `border`, `input`, `ring`, `forest/deep/sage`) di `tailwind.config.js`. Radius dari `--radius` 0.625rem.
- Font Archivo (judul) + Manrope (UI), dimuat sekali di `app.css`; link Figtree (bunny.net) di 3 layout dihapus. Kelas `font-display` → `font-heading`.
- Tes `DesignTokenContrastTest` (11): semua pasangan teks/latar ≥ 4.5:1 di kedua tema. Dua token design-system **gagal AA** dan diubah (dicatat di `design-system/colors.md`): muted-foreground terang `#747B76` (3,94:1) → `#666D68`; teks di tombol merah gelap putih (3,26:1) → `#17251F`. Uji mutasi: nilai lama ditolak tes.
- daisyUI dihapus (`npm uninstall`). Efek `data-reveal` (JS + atribut) dihapus.
- Kelas lama diganti nama secara mekanis di semua view: `text-muted`→`text-muted-foreground`, `text-ink`→`text-foreground`, `bg-page`→`bg-background`, `bg-surface`→`bg-card`, aksen biru/kuning lama → token baru, `bg-hero-glow` dan `shadow-soft/card` dihapus.
- Tes: **186/186**, Pint bersih, `npm run build` sukses.

### Task 2 — Foto kampanye responsif ✅
- Command `media:campaign {source=public/images/hoodie.jpg} {--name=hoodie}` (PHP GD): WebP 800/1200/1600 px (kualitas 78) + JPEG 1200 px (80) di `public/images/campaign/` (config `marketplace.campaign_image_dir`). Tidak pernah memperbesar sumber kecil; sumber bukan JPEG → gagal tanpa menulis file.
- Dijalankan pada `hoodie.jpg` (3008×4512, 1,6 MB) → WebP 24/44/64 KB, JPEG 128 KB.
- Tes baru `BuildCampaignImagesTest` (3). Suite **189/189**.

### Task 3 — Komponen dasar ✅
- `x-button`: varian `default|secondary|outline|ghost|destructive|inverse`, ukuran `sm|default|lg|icon` (min. 44 px, icon 44×44). Nama lama (`primary`, `accent`, `quiet`, `danger`) diterima sebagai alias. `x-primary-button`, `x-secondary-button`, `x-danger-button` jadi pembungkus tipis.
- Baru: `x-icon` (SVG Lucide stroke 1.5, `aria-hidden`; nama tak dikenal → error), `x-price` (Rp + harga coret dengan teks pembaca layar), `x-rating` (kosong bila belum ada ulasan), `x-swatch` (hex divalidasi, nama warna sebagai teks), `x-select`, `x-textarea`, `x-section-heading`.
- Disesuaikan ke token: `x-badge` (varian new/sale/soldout + status), `x-text-input` (`:invalid` → `aria-invalid`), `x-input-label` (penanda wajib), `x-input-error` (`role="alert"`), `x-empty-state` (slot `actions`), `nav-link` (garis bawah + `aria-current`), `responsive-nav-link`, `dropdown`, `dropdown-link`, `modal`, `theme-toggle` (ikon sun/moon), `application-logo` (wordmark teks URBANRA).
- Tes baru `UiComponentsTest` (8). Suite **197/197**.

### Task 4 — Kartu produk ✅ (I-30)
- Scope `Product::withCardData()`: relasi kartu + varian aktif + rata-rata/jumlah **ulasan yang tidak disembunyikan** (`rating_avg`, `rating_count`). Dipakai di home, katalog, produk terkait, profil penjual, dan wishlist. Jumlah query tetap walau produk bertambah (ada tesnya).
- `Product::cardSwatches()` (warna unik varian aktif) dan `cardBadge()` (satu badge: habis → diskon → baru ≤ 14 hari).
- `x-product-card` ditulis ulang:
  - foto 4:5 tanpa zoom/naik saat hover
  - brand/toko, judul (seluruh kartu bisa diklik, satu tab stop), harga + harga coret, maks. 4 swatch + "+N warna", rating
  - tombol WhatsApp dihapus dari kartu
- Tes baru `ProductCardTest` (5). Uji mutasi: rating tanpa filter ulasan tersembunyi → tertangkap. Suite **202/202**.

### Task 5 — Header, menu HP, footer ✅
- `App\View\Composers\StorefrontComposer` (menggantikan closure di `AppServiceProvider`): `$showCart` (hanya tamu/customer), `$cartCount`, `$navCategories`. Link Sneakers/Hoodie memakai `?category=sneakers` / `?category=hoodie` dan jatuh ke `/katalog` bila kategori itu diganti nama atau dihapus admin.
- Header baru (`partials/site-header`):
  - skip link ke `#main`, wordmark URBANRA
  - nav Belanja / Sneakers / Hoodie / Tentang dengan `aria-current`
  - pencarian (input di layar lebar, ikon di layar kecil)
  - wishlist (customer), akun/masuk, keranjang dengan badge jumlah (disembunyikan bila 0, label "Keranjang, N item"), toggle tema, ganti bahasa
- Menu HP: drawer dialog (`aria-modal`), fokus pindah ke tombol tutup, Tab terkunci di dalam, Esc menutup, fokus kembali ke tombol menu.
- Footer baru (`partials/site-footer`, panel hijau tua): Belanja / Bantuan / URBANRA, pilihan bahasa.
- Judul halaman `… — URBANRA`; akhiran "| Bussiness Development" di semua view dihapus. Teks `brand`, `nav`, `footer` ID/EN ditulis ulang.
- Bug logika yang ditemukan (tidak diubah, dicatat **I-35**): relasi `cart` User tidak diperbarui setelah `currentOrCreate()`.
- Tes baru `StorefrontLayoutTest` (6); `CartTest` memakai label keranjang baru. Suite **208/208**.

### Task 6 — Home ✅
- Hero opsi A:
  - panel hijau tua (eyebrow "New drop", judul besar uppercase Archivo, copy singkat, tombol "Belanja sekarang" + link "Cara belanja")
  - foto `hoodie` di samping (`<picture>` WebP 800/1200/1600 + JPEG, `fetchpriority="high"`)
  - di HP foto di atas, panel di bawah
- Urutan section: entri kategori Sneakers/Hoodie (gambar = produk terbaru kategori itu, placeholder bila kosong) → Baru masuk (8) → banner koleksi hoodie (crop foto berbeda, teks di panel hijau) → Paling dicari (8) → cerita URBANRA + ajakan buka toko.
- `App\Services\Catalog\BestSellers::get(8)`: urut jumlah terjual dari order `paid/processing/shipped/completed` (unpaid & batal tidak dihitung), diisi produk terbaru tanpa duplikat agar grid penuh. Relasi baru `Product::orderItems()`.
- "Pilihan BizDev", langkah pesan via WhatsApp, dan kontak admin dihapus dari home. Teks `home` ID/EN ditulis ulang.
- Tes baru `HomePageTest` (4). Suite **212/212**.

### Task 7 — Copy ID/EN dan halaman About ✅ (I-08)
- Semua teks kampus di `lang/{id,en}/public.php` diganti: `catalog`, `seller` (direktori toko), dan `about` ditulis ulang untuk URBANRA. Key yang tidak terpakai dihapus; kedua bahasa punya key yang sama persis (ada tesnya).
- About baru:
  - judul besar + lead + foto (crop ketiga)
  - **Cara belanja** (`#cara-belanja`, 4 langkah: pilih ukuran → bayar via Midtrans → lacak resi → konfirmasi & ulasan, dana ke toko setelah selesai)
  - **Buka toko** (`#buka-toko`, panel hijau tua, 3 poin + tombol hubungi admin; peringatan nomor demo tetap)
- Kartu toko, direktori toko, profil toko, dan 404 memakai token baru. Kartu toko menampilkan nama toko (bukan nama pemilik). Wordmark di layout guest dan dashboard → URBANRA.
- Tes baru `LocaleCopyTest` (4): key ID = EN, tidak ada istilah kampus/BizDev/HMPS/Polmed di lang dan view storefront, locale EN, anchor About. `PublicCatalogVisibilityTest` sekarang mencari nama toko (maksud tes sama). Suite **216/216**.

### Task 8 — Katalog ✅
- Header: judul kategori aktif (atau "Semua produk"), jumlah produk (`aria-live`), urutan (auto-submit; tombol cadangan di `<noscript>`).
- Satu form filter (`partials/catalog/filters`): sidebar di desktop, drawer layar penuh di HP (tombol "Filter (N aktif)", tutup dengan tombol atau Esc), tanpa ID ganda.
  - kategori, ukuran, warna (swatch + nama), gender: chip radio dengan teks, ada pilihan "Semua"
  - brand (select), rentang harga
  - "Hapus semua filter" hanya muncul bila ada filter aktif
- Nama field filter tidak berubah. Daftar warna sekarang membawa hex untuk swatch (query baca-saja).
- Grid 2/3/4 kolom, hasil kosong dengan tombol hapus filter.
- Tes baru di `CatalogFilterTest` (3). `ProductCardTest` batas swatch kini diuji di home (sidebar filter juga menampilkan nama warna). Suite **219/219**.

### Task 9 — Detail produk ✅
- `public/catalog/show` ditulis ulang. Bagiannya ada di `partials/product/{gallery,purchase-panel,reviews}`.
- Galeri:
  - gambar utama 4:5
  - thumbnail berupa tombol dengan label "Tampilkan foto N" dan `aria-pressed`
- Panel beli:
  - warna dipilih dengan swatch + nama
  - ukuran berupa chip radio `variant_id`. Ukuran habis dicoret, `disabled`, dan berteks "habis". Bila stok ≤ 3 tampil "sisa N".
  - jumlah dengan tombol − dan +, maksimal sebesar stok
  - "Tambah ke tas", wishlist (ikon + teks)
  - `<details>` panduan ukuran dan bahan & deskripsi, kartu toko (WhatsApp hanya untuk bertanya)
- Tanpa JS: pemilih warna disembunyikan dan semua ukuran dari setiap warna tampil, jadi form tetap bisa dipakai.
- Seller/admin melihat teks "Pembelian hanya untuk akun pembeli" sebagai pengganti tombol beli. Bar WhatsApp mengambang di HP dihapus.
- Tes baru: `ProductDetailPageTest` (4). Asersi lama ('42 · Hitam', 'sisa 2', 'habis', 'Panjang kaki', wishlist, ulasan) tetap lulus tanpa diubah. Suite **223/223**.

### Task 10 — Keranjang & checkout (ID/EN) ✅
- Teks keranjang dan checkout ada di `lang/{id,en}/shop.php` dengan key yang sama di kedua bahasa. Pesan validasi dari service tetap bahasa Indonesia.
- Komponen baru:
  - `x-order-summary`: subtotal, ongkir ("Dihitung saat checkout" bila belum diketahui), diskon (bila ada), total. Mode `live` mengikuti pilihan kurir lewat Alpine.
  - `x-cart-item`: foto 4:5, varian, harga satuan, ubah jumlah, tombol hapus berteks + ikon.
- Keranjang: item dikelompokkan per toko, ringkasan menempel di kanan (desktop), tombol "Lanjut ke checkout".
- Checkout: alamat, pengiriman per toko dengan kartu kurir (radio), voucher dan ringkasan di kolom kanan.
  - Tarif termurah tiap toko kini terpilih otomatis, jadi total lengkap tampil tanpa JS. Server tetap memvalidasi ulang.
- `partials/destination-picker`: token dan label untuk pembaca layar, teks lewat `shop.destination.*`.
- Tes baru: `CartCheckoutPageTest` (4). `CartTest`, `CheckoutTest`, `VoucherTest` tetap hijau. Suite **227/227**.

### Task 11 — Akun customer & auth (ID/EN) ✅
- Route tamu dan verifikasi di `routes/auth.php` kini memakai `SetLocale`. Login, daftar, dan verifikasi email ikut bahasa yang dipilih.
- `layouts/guest`:
  - `lang` mengikuti locale, ada tombol tema dan bahasa, tautan "Kembali ke toko"
  - di desktop dua kolom: form kiri, panel `bg-deep` dengan foto hoodie dekoratif (`alt=""`, `aria-hidden`) di kanan. Di HP satu kolom tanpa foto.
- Form auth:
  - `autocomplete` email / name / current-password / new-password
  - komponen `x-password-input` dengan tombol tampilkan/sembunyikan (`aria-pressed`, tersembunyi bila JS mati)
  - `x-text-input` punya `error-id`, jadi error per field terhubung lewat `aria-describedby`
- Komponen baru:
  - `x-account-shell`: tab akun Pesanan / Alamat / Wishlist / Profil dengan `aria-current`, judul, pesan status dan error. Menggantikan `customer/partials/account-nav` (dihapus).
  - `x-status-badge`: status pesanan/pembayaran sebagai badge berteks, label dari `shop.status.*` / `shop.payment_status.*`
- Pesanan, detail pesanan (ringkasan memakai `x-order-summary`, form ulasan berlabel), alamat, form alamat (autocomplete tel/postal-code/street-address), dan wishlist: semua ditulis ulang dengan token dan `__('shop.account.*')`.
- `profile/**` dan `partials/order-detail` (seller/admin) hanya diganti gayanya: token, `x-password-input`, badge status.
- Tes baru: `AccountPagesLocaleTest` (3). Suite **230/230**.

### Task 12 — Dashboard seller/admin, grafik, pembersihan gaya lama ✅
- `partials/sales-daily` kini grafik batang SVG:
  - `<figure>` dengan `role="img"`, `aria-labelledby` judul + `<desc>` ringkasan total
  - `<title>` per batang. Hari tanpa penjualan tampil sebagai batang 1 px abu.
  - label tanggal tiap 5 hari, tabel lengkap di `<details>` "Lihat sebagai tabel"
  - daftar terlaris dirapikan
- `layouts/navigation` ditulis ulang:
  - wordmark URBANRA + badge peran
  - satu baris tab berteks (bisa digulir di HP, 10 menu admin muat), item aktif dengan `aria-current="page"` + garis bawah
  - dropdown akun, tautan "Lihat toko"
  - customer di halaman profil mendapat tab Pesanan / Alamat / Wishlist / Profil
- `layouts/app`: `lang` sesuai locale, skip link, judul "… — URBANRA". `<main>` ganda di view seller/admin/profil diganti `<div>`.
- Semua view seller/admin dipetakan ke token secara mekanis:
  - warna `slate/blue/amber/rose/emerald/gray` → `border-border`, `text-primary`, `text-destructive`, `bg-success/10`, dst.
  - kelas `dark:` warna dihapus karena token sudah menangani mode gelap
  - radius besar → `rounded-lg`/`rounded-md`
- Panel "Akses cepat" admin pindah ke `bg-deep`, supaya teks putih tetap kontras di mode gelap.
- `dashboard.blade.php` dan `welcome.blade.php` (sisa Breeze, tidak di-route) dihapus.
- Tes baru: `SalesChartTest`, `NoLegacyStylesTest` (seluruh view + `app.css` + `tailwind.config.js` bebas kelas lama). Suite **232/232**.

### Task 13 — QA akhir ✅
- Tes **233/233**, Pint bersih, `npm run build` sukses. Grep istilah kampus di `resources` + `lang` kosong (satu sisa "mahasiswa" di admin seller diganti).
- Smoke HTTP di pgsql (`php artisan serve` + curl, locale `id` dan `en`): tamu, customer, seller, admin.
  - Semua halaman 200, kecuali `/akun/checkout` 302 saat keranjang kosong (perilaku benar). Tidak ada "Exception".
  - Checkout dengan 1 item juga dirender. Item uji dihapus lagi dari keranjang.
- Temuan smoke: dashboard ikut `APP_LOCALE=en` (error #17), sudah diperbaiki dengan `SetLocale:id` + tes.
- Belum dilakukan: cek visual di browser oleh user (I-38).

---

## 2026-12-03 — L7 selesai (Fase 8 ✅) — seluruh rencana logika selesai

### L7a — Data dashboard ✅
- Service baru `App\Services\Report\SalesReport`. Semua angka dari query agregat terbatas (tanpa N+1). Definisi:
  - **Terjual** = order `paid`, `processing`, `shipped`, `completed`.
  - **GMV** = `grand_total` checkout lunas (yang benar-benar dibayar customer, setelah voucher). Ditampilkan juga biaya voucher yang ditanggung platform.
  - **Komisi diterima** = dari order `completed`; **komisi berjalan** = dari order terjual yang belum selesai.
- Dashboard admin (`/admin/index`): GMV, jumlah checkout lunas, komisi diterima/berjalan, pencairan menunggu (jumlah + nominal), refund manual terbuka, jumlah order per status (link ke filter pesanan), penjualan 30 hari, 5 produk terlaris.
- Dashboard seller (`/seller/index`): perlu diproses, saldo dan saldo bisa dicairkan, pendapatan selesai/berjalan, varian aktif dengan stok ≤ `marketplace.low_stock_threshold` (3), penjualan 30 hari, produk terlaris. Semua query dibatasi `seller_id` / pemilik produk.
- Penjualan harian: satu query untuk rentang 30 hari, dikelompokkan per tanggal **zona `Asia/Jakarta`** (`marketplace.report_timezone`), hari tanpa penjualan diisi 0. Tampil sebagai tabel batang polos (`partials/sales-daily`), grafik sungguhan di Fase 7.

### L7b — Kelola kategori, brand, moderasi ulasan ✅ (I-13, I-28)
- `/admin/kategori`: tambah/ubah/hapus kategori, slug otomatis dari nama (bisa diisi manual, unik), **size chart default kategori** (format teks sama dengan size chart produk, divalidasi). Mengosongkan size chart menghapusnya.
- `/admin/brand`: tambah dan ganti nama (slug ikut nama, unik).
- Kategori/brand yang masih dipakai produk **tidak bisa dihapus**, dengan pesan jelas.
- `/admin/ulasan`: daftar ulasan, filter "hanya yang disembunyikan", tombol sembunyikan/tampilkan lagi (`hidden_at`). Ulasan tidak pernah dihapus supaya jatah 1 ulasan per pembelian tetap terpakai.
- Link Kategori, Brand, Ulasan di navigasi admin.

### Verifikasi
- **Tes: 175/175 lulus.** Baru: `DashboardReportTest` (5: angka admin sesuai fixture, harian zero-fill + batas hari Jakarta, produk terlaris, isolasi data seller, akses role) dan `AdminCatalogManagementTest` (7).
- Uji mutasi 9 aturan (hapus kategori/brand yang dipakai, validasi size chart, cakupan seller, cakupan dan ambang stok menipis, zona waktu, GMV hanya lunas, toggle ulasan): semuanya tertangkap.
- Smoke test pgsql (tanpa migration baru): semua halaman admin baru 200, seller ke `/admin/kategori` 403. GMV dev **Rp 1.717.000** (2 checkout lunas), saldo bisa dicairkan Northlane **Rp 240.100** (cocok dengan payout L5). Kategori uji dibuat lewat form (beserta size chart) lalu dihapus; tidak ada size chart yatim.

**File baru:** `app/Services/Report/SalesReport.php`, `app/Http/Controllers/Admin/{Category,Brand,Review}Controller.php`, view `admin/{categories/index,categories/form,brands/index,reviews/index}`, `partials/sales-daily`, tes `DashboardReportTest`, `AdminCatalogManagementTest`
**File berubah:** `app/Http/Controllers/{Admin,Seller}/DashboardController.php`, `config/marketplace.php` (`report_timezone`, `low_stock_threshold`), `routes/web.php`, view `admin/index`, `seller/index`, `layouts/navigation`

---

## 2026-12-03 — L6 selesai (Fase 6 ✅)

### L6d — Voucher ✅ (dikerjakan terakhir, sesuai permintaan)
- Tabel `vouchers`: kode unik (disimpan huruf besar, input tidak peka huruf), jenis persen/potongan tetap, maks diskon, min. belanja (tanpa ongkir), kuota total, batas per customer (default 1), periode, aktif/nonaktif. `checkouts` + `voucher_id`, `voucher_code`.
- **Pemakaian dihitung dari checkout yang `pending` atau `paid`**, bukan dari kolom `used_count`. Checkout yang expired/batal/gagal otomatis mengembalikan kuota tanpa kode tambahan.
- `VoucherService::apply` di dalam transaksi checkout **mengunci baris voucher**. Uji balapan nyata di pgsql: dua proses memakai voucher kuota 1 bersamaan → satu diterima, satu "Kuota voucher ini sudah habis" (data uji dihapus).
- Diskon hanya dari subtotal produk, **ditanggung platform**: `seller_net` dan komisi tetap dari subtotal penuh. Diskon dibagi ke order secara proporsional, sisa pembulatan ke order terakhir, sehingga jumlah per order = total. `grand_total` = produk + ongkir − diskon. Baris `item_details` Midtrans tetap berjumlah sama dengan `grand_total` (ada tesnya).
- Checkout: kolom kode voucher dengan pratinjau diskon (dicek ulang saat pesanan dibuat). Detail pesanan customer menampilkan diskon; detail order seller/admin menulis "ditanggung platform".
- Admin: `/admin/voucher` (daftar dengan jumlah pemakaian, buat, ubah, nonaktifkan; tidak ada hapus agar riwayat checkout tetap terhubung). Validasi: kode `A-Z0-9_-`, persen ≤ 100, tanggal berakhir setelah mulai.
- Seeder `VoucherSeeder`: `HEMAT20` (Rp 20.000, min. Rp 200.000, kuota 100) dan `DISKON10` (10%, maks Rp 50.000). Sudah dijalankan di DB dev.
- Smoke test pgsql: checkout dengan `hemat20` → `CO261203NTX5MM` produk Rp 629.000 + ongkir Rp 30.000 − Rp 20.000 = **Rp 639.000**.
- **Tes: 163/163 lulus.** Baru: `VoucherTest` (8) dan 1 tes jumlah item Midtrans dengan diskon di `PaymentTest`. Uji mutasi 7 aturan voucher: semuanya tertangkap.

**File baru (L6 seluruhnya):** `app/Models/{Review,Voucher}.php` + factory, `app/Enums/VoucherType.php`, `app/Services/Voucher/VoucherService.php`, `app/Events/OrderStatusChanged.php`, `app/Listeners/SendOrderStatusNotifications.php`, `app/Notifications/{PaymentReceived,NewPaidOrder,OrderShipped,OrderCancelled,PayoutProcessed}.php`, `app/Http/Controllers/Customer/{Wishlist,Review}Controller.php`, `app/Http/Controllers/Admin/VoucherController.php`, `app/Http/Requests/VoucherRequest.php`, `database/seeders/VoucherSeeder.php`, 4 migration `2026_12_03_1523*`/`1533*`, view `customer/wishlist/index`, `admin/vouchers/*`, tes `WishlistAndReviewTest`, `OrderNotificationTest`, `VoucherTest`
**File berubah (L6):** `app/Services/{Checkout/CheckoutService,Order/OrderStatusService,Payout/PayoutService}.php`, `app/Http/Controllers/{CatalogController,Customer/CheckoutController,Customer/OrderController}.php`, `app/Models/{User,Product,OrderItem}.php`, `routes/web.php`, `database/seeders/DatabaseSeeder.php`, view checkout, pesanan customer, produk, `partials/order-detail`, navigasi, `tests/Feature/PaymentTest.php`

### L6a — Wishlist ✅
- Tabel `wishlists` (unik user+produk). Tombol "Simpan ke wishlist" di halaman produk, halaman `/akun/wishlist`. Hanya customer; **tidak** perlu email terverifikasi. Produk yang tidak publik tidak bisa disimpan dan otomatis hilang dari daftar.

### L6b — Ulasan ✅
- Tabel `reviews` dengan `order_item_id` unik: hanya pembeli, hanya dari pesanan sendiri yang `completed`, satu ulasan per baris pembelian. Rating 1–5, teks opsional (maks 2.000).
- Halaman produk: rata-rata rating, jumlah ulasan, 10 ulasan terbaru (hanya nama depan + ukuran/warna yang dibeli). Form ulasan ada di detail pesanan customer.
- Kolom `hidden_at` untuk moderasi (ulasan tersembunyi tidak tampil dan tidak dihitung). UI admin untuk menyembunyikan belum ada (I-28).

### L6c — Notifikasi email ✅
- Event `OrderStatusChanged` (dikirim **setelah commit**) dari `OrderStatusService`, listener `SendOrderStatusNotifications`. Semua notifikasi masuk antrean (`ShouldQueue`, `afterCommit`).
  - order dibayar → seller "Pesanan baru sudah dibayar"; customer "Pembayaran diterima" **sekali per checkout**
  - order dikirim → customer, dengan nomor resi dan info auto-selesai
  - admin membatalkan order dibayar → customer dan seller; pembatalan/expired pesanan belum dibayar tidak mengirim email
  - payout ditransfer/ditolak → seller (dari `PayoutService`)
- **Perlu worker antrean** (`QUEUE_CONNECTION=database`): `php artisan queue:work`. Mailer dev `log`, jadi email tertulis di `storage/logs/laravel.log`.
- **DB dev (pgsql):** 2 migration baru. Smoke test: wishlist, pesanan baru `CO261203ERPOFZ` (Kaliber Supply) → simulasi lunas → `queue:work` mengirim 2 email ke log; ulasan 5★ untuk pesanan lama tampil "5,0 dari 5" di halaman produk.
- **Tes: 154/154 lulus.** Baru: `WishlistAndReviewTest` (7), `OrderNotificationTest` (6). Uji mutasi 6 aturan: semua tertangkap (satu setelah tesnya diperbaiki).

---

## 2026-12-03 — L5 selesai (Fase 5 ✅)

### L5 — Komisi, saldo, payout ✅
- **Komisi bisa diubah admin** di `/admin/pengaturan` (0–50%, maks 2 desimal, disimpan dalam basis point di tabel `settings` lewat `Setting::put` + cache). `CheckoutService` kini mengambil `Setting::commissionBp()`, dengan default `config('marketplace.commission_bp')` = 5%. Pesanan lama tidak berubah karena komisinya disnapshot.
- **Ledger seller (`seller_ledger_entries`, `App\Services\Payout\SellerLedger`):**
  - hanya bisa ditambah (append-only): kredit saat order `completed`, debit saat payout ditransfer
  - `balance_after` adalah saldo berjalan; setiap penulisan mengunci baris user seller
  - kredit per order dan debit per payout dijaga **unik di database** dan juga dicek di kode, jadi tidak mungkin dobel
  - `OrderStatusService` mengkredit `seller_net` otomatis setiap kali order menjadi `completed` (konfirmasi customer maupun auto-complete); order yang dibatalkan tidak pernah dikredit
- **Payout (`payouts`, `PayoutService`):**
  - seller mengajukan dari `/seller/saldo`: minimal Rp 50.000 (`MARKETPLACE_MIN_PAYOUT`), maksimal saldo yang bisa dicairkan (saldo − pengajuan yang belum diproses); data rekening diisi otomatis dari pengajuan terakhir
  - admin memproses di `/admin/pencairan`: "Sudah ditransfer" wajib dengan bukti (JPG/PNG/WebP/PDF ≤ 4 MB, disimpan **private** di disk `local`) dan mendebit ledger; "Tolak" wajib dengan alasan dan mengembalikan dana menjadi bisa dicairkan
  - payout yang sudah diproses tidak bisa diproses lagi; file bukti dihapus bila transaksi gagal
  - bukti hanya bisa diunduh admin dan seller pemiliknya (seller lain 404)
- **I-22 selesai:** admin bisa menandai checkout "Perlu refund manual" sebagai sudah direfund, dengan catatan (`refund_completed_at/by/note`).
- **Command `ledger:credit-completed`:** mengkredit order `completed` yang belum punya kredit (untuk data sebelum L5). Aman dijalankan berulang.
- **Menu:** seller "Saldo"; admin "Pencairan" dan "Pengaturan".
- **DB dev (pgsql):**
  - `migrate` (4 migration baru), lalu `ledger:credit-completed` mengkredit pesanan `CO2612034RKX6T-1` (Rp 1.240.100)
  - **uji balapan nyata:** dua proses mengajukan Rp 1.000.000 bersamaan → satu diterima, satu menunggu lock lalu ditolak ("hanya Rp 240.100")
  - smoke test HTTP: admin mentransfer payout #1 dengan bukti PDF, ledger terdebit, seller melihat "Sudah ditransfer" dan bisa mengunduh bukti, seller lain 404
  - **sisa data uji:** payout #1 (Rp 1.000.000, sudah ditransfer) milik `northlane@seller.test`, saldo tersisa Rp 240.100
- **Tes: 141/141 lulus.** Baru: `SellerBalanceTest` (13) dan 1 tes komisi dari setting di `CheckoutTest`. Uji mutasi pada 6 pengaman (dedupe kredit, saldo tersedia, batas saldo, proses ganda, hapus file yatim, kredit saat selesai): semuanya tertangkap.

**File baru:** `app/Enums/{PayoutStatus,LedgerEntryType}.php`, `app/Models/{Setting,SellerLedgerEntry,Payout}.php` + factory, `app/Services/Payout/{SellerLedger,PayoutService}.php`, `app/Console/Commands/CreditCompletedOrders.php`, `app/Http/Controllers/Seller/BalanceController.php`, `app/Http/Controllers/Admin/{PayoutController,SettingController}.php`, 4 migration `2026_12_03_15015*`, view `seller/balance/index`, `admin/payouts/*`, `admin/settings/edit`, `tests/Feature/SellerBalanceTest.php`
**File berubah:** `app/Services/Order/OrderStatusService.php`, `app/Services/Checkout/CheckoutService.php` (satu baris komisi), `app/Models/{User,Order,Checkout}.php`, `app/Http/Controllers/Admin/OrderController.php`, `routes/web.php`, `config/marketplace.php`, `resources/views/admin/orders/index.blade.php`, `resources/views/layouts/navigation.blade.php`, `tests/Feature/CheckoutTest.php`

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
