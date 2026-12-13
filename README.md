# KLASO

Marketplace multi-seller untuk **sneakers dan hoodie** dari brand dan toko lokal. Customer bisa belanja dari banyak toko dalam satu checkout, seller mengelola toko lewat panel sendiri, dan admin menyetujui seller serta produk.

**Demo live:** https://bussiness-development-production.up.railway.app

## Fitur utama

| Peran | Yang bisa dilakukan |
|---|---|
| **Customer** | Katalog dengan filter (kategori, gender, harga, ukuran), wishlist, keranjang multi-toko, checkout dengan ongkir otomatis (RajaOngkir), bayar lewat Midtrans, lacak pesanan, ulasan, chat dengan penjual, dan mengajukan diri menjadi seller |
| **Seller** (`/seller`) | Kelola produk dan varian (ukuran, warna, stok), proses pesanan (kemas, kirim, input resi), lihat saldo dan ajukan pencairan, laporan penjualan PDF, chat dengan customer |
| **Admin** (`/admin`) | Setujui atau tolak seller dan produk, kelola kategori, brand, dan voucher, proses pencairan dana seller, laporan PDF |

Catatan perilaku:
- Seller mendaftar sendiri. Email harus diverifikasi, lalu akun menunggu persetujuan admin.
- Chat hanya bisa dibaca oleh customer dan seller yang bersangkutan. Pesan baru muncul otomatis (polling setiap 4 detik), dan penerima mendapat email untuk pesan pertama yang belum dibaca.
- Tampilan tersedia dalam Bahasa Indonesia dan Inggris, dengan mode terang dan gelap.

## Teknologi

- **Backend:** PHP 8.4+, Laravel 13, Filament 5 (panel admin dan seller), Livewire 4
- **Frontend:** Blade, Tailwind CSS 3, Alpine.js, Vite
- **Database:** PostgreSQL (production), SQLite in-memory (tes)
- **Layanan pihak ketiga:** Midtrans (pembayaran), RajaOngkir/Komerce (ongkir), SMTP Gmail (email)
- **Desain:** sistem desain "Street Poster", dijelaskan di [`docs/design-system/`](docs/design-system/)

## Menjalankan di lokal

### Prasyarat
- PHP 8.4+ dengan ekstensi `gd`, `intl`, `zip`, `pdo_pgsql` (atau `pdo_sqlite`)
- Composer 2
- Node.js 20+ dan npm
- PostgreSQL (atau SQLite untuk mencoba cepat)

### Langkah

```bash
git clone https://github.com/JohannesMRS/bussiness-development.git
cd bussiness-development

composer install
cp .env.example .env
php artisan key:generate
```

Atur database di `.env`, misalnya PostgreSQL:

```env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=klaso
DB_USERNAME=postgres
DB_PASSWORD=rahasia
```

Lalu siapkan database, aset, dan data demo:

```bash
php artisan migrate
php artisan db:seed                # brand, kategori, akun demo, dan produk demo
php artisan media:dummy-products   # foto produk demo
php artisan storage:link           # hanya bila public/storage belum ada

npm install
npm run build
```

Jalankan aplikasi. Setiap perintah di terminal terpisah:

```bash
php artisan serve          # http://127.0.0.1:8000
npm run dev                # hot reload CSS/JS (opsional)
php artisan queue:work     # mengirim email (verifikasi, pesanan, chat)
php artisan schedule:work  # membatalkan pesanan tak dibayar, menyelesaikan pesanan otomatis
```

### Akun demo

Semua akun demo memakai password **`password`**. Ganti password admin sebelum situs dipakai orang lain.

| Peran | Email |
|---|---|
| Admin | `admin@bizdev.test` |
| Customer | `customer@bizdev.test` |
| Seller | `northlane@seller.test`, `kaliber@seller.test`, `senja@seller.test`, `rupa@seller.test`, `monokrom@seller.test`, `arah@seller.test` |

## Variabel environment

Selain variabel standar Laravel (`APP_*`, `DB_*`), isi bagian berikut di `.env`:

| Variabel | Keterangan |
|---|---|
| `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME` | SMTP pengirim email. Untuk Gmail, pakai **App Password**, bukan password akun. Dengan `MAIL_MAILER=log`, email tidak terkirim dan hanya ditulis ke log. |
| `RAJAONGKIR_API_KEY`, `RAJAONGKIR_BASE_URL` | Kunci API ongkir. Kalau kosong, ongkir memakai tarif datar untuk pengembangan. |
| `RAJAONGKIR_COURIERS` | Opsional, bawaan `jne:sicepat:jnt:pos` |
| `MIDTRANS_SERVER_KEY`, `MIDTRANS_CLIENT_KEY`, `MIDTRANS_IS_PRODUCTION` | Kunci Midtrans. Pakai kunci sandbox (`SB-…`) dan `false` untuk uji coba. |
| `MARKETPLACE_COMMISSION_BP` | Opsional. Komisi dalam basis poin, bawaan `500` (5%). |
| `MARKETPLACE_PAYMENT_WINDOW_HOURS` | Opsional. Batas waktu bayar, bawaan `24` jam. |
| `MARKETPLACE_AUTO_COMPLETE_DAYS` | Opsional. Pesanan otomatis selesai setelah dikirim, bawaan `3` hari. |
| `MARKETPLACE_MIN_PAYOUT` | Opsional. Minimal pencairan saldo seller, bawaan `50000`. |

Jangan commit file `.env`.

## Tes

```bash
php artisan test --compact     # seluruh suite (SQLite in-memory, tidak menyentuh database dev)
vendor/bin/pint --dirty        # format kode
npm run build                  # pastikan aset bisa di-build
```

## Deploy ke Railway

Situs demo berjalan di [Railway](https://railway.com). Railway (Railpack) mendeteksi Laravel otomatis: memasang PHP 8.4 beserta ekstensi dari `composer.json`, menjalankan `composer install` dan `npm run build`, lalu menyajikan aplikasi di port `8080`.

### 1. Service

Dalam satu project Railway ada empat service:

| Service | Sumber | Pengaturan |
|---|---|---|
| **Postgres** | + New → Database → PostgreSQL | — |
| **App** | Repo GitHub ini | Domain publik (port `8080`), volume, pre-deploy command |
| **worker** | Repo yang sama | Start command: `php artisan queue:work --tries=3 --max-time=3600` |
| **cron** | Repo yang sama | Start command: `php artisan schedule:work` |

Simpan variabel di **Project Settings → Shared Variables** supaya ketiga service aplikasi memakai nilai yang sama.

### 2. Variabel

Variabel database menunjuk ke service Postgres, jadi tidak perlu disalin manual:

```env
DB_CONNECTION=pgsql
DB_HOST=${{Postgres.PGHOST}}
DB_PORT=${{Postgres.PGPORT}}
DB_DATABASE=${{Postgres.PGDATABASE}}
DB_USERNAME=${{Postgres.PGUSER}}
DB_PASSWORD=${{Postgres.PGPASSWORD}}
```

Variabel aplikasi:

```env
APP_NAME=KLASO
APP_ENV=production
APP_DEBUG=false
APP_KEY=base64:...                 # hasil `php artisan key:generate --show`, termasuk awalan base64:
APP_URL=https://<domain>.up.railway.app
APP_LOCALE=id
APP_FALLBACK_LOCALE=en
LOG_CHANNEL=stderr
LOG_LEVEL=info
SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
QUEUE_CONNECTION=database
FILESYSTEM_DISK=local
VIEW_COMPILED_PATH=/tmp
```

Tambahkan juga variabel `MAIL_*`, `RAJAONGKIR_*`, dan `MIDTRANS_*` dari tabel di atas.

### 3. Pengaturan service App

- **Volume:** mount path **`/app/storage/app`**. Foto produk dan bukti transfer disimpan di sini, jadi tidak hilang saat deploy ulang. Jangan pasang di `/app/storage`, karena itu akan menutupi `storage/framework` dan aplikasi crash dengan pesan *"Please provide a valid cache path"*.
- **Pre-deploy command:** `php artisan migrate --force`
- **Networking:** Generate Domain dengan port `8080`, lalu salin domainnya ke `APP_URL`.

### 4. Data demo (sekali saja)

```bash
npm i -g @railway/cli
railway login
railway link                       # pilih project dan service App
railway ssh                        # butuh SSH key; buat dengan `ssh-keygen -t ed25519` bila belum ada
php artisan db:seed --force
php artisan media:dummy-products
exit
```

Setelah itu, login ke `/admin` dan ganti password admin.

### 5. Midtrans

Di dashboard Midtrans, buka **Settings → Payment → Notification URL** dan isi:
`https://<domain>/payment/midtrans/notification`

### Masalah yang pernah muncul

| Gejala | Penyebab dan solusi |
|---|---|
| `composer install` gagal saat build | Versi PHP atau ekstensi tidak cocok. `composer.json` harus mewajibkan `php ^8.4`, `ext-intl`, `ext-gd`, dan `ext-zip`. |
| `Pre-deploy command failed` | Pakai hanya `php artisan migrate --force`. Volume tidak tersedia saat pre-deploy. |
| Crash dengan *"Please provide a valid cache path"* | Mount path volume salah. Gunakan `/app/storage/app` dan set `VIEW_COMPILED_PATH=/tmp`. |
| Gambar kosong | Placeholder ada di `public/images/products/`. Tautan `public/storage` di-commit sebagai symlink relatif ke `../storage/app/public`. Foto produk baru muncul setelah `media:dummy-products` dijalankan atau setelah seller mengunggah foto. |
| Katalog kosong padahal seeder sudah jalan | Jalankan ulang `php artisan db:seed --force`. Seeder akan menyetujui seller demo yang belum berstatus. |
| CSS/JS tidak termuat (mixed content) | `bootstrap/app.php` harus berisi `trustProxies(at: '*')` karena Railway memakai HTTPS di proxy. |
| Email tidak terkirim | Service `worker` belum berjalan, atau `MAIL_*` salah. Email Gmail kadang masuk folder Spam. |

Daftar periksa rilis yang lebih lengkap ada di [`docs/deploy.md`](docs/deploy.md).

## Struktur singkat

```
app/Filament/Admin, app/Filament/Seller   Panel admin dan seller
app/Http/Controllers                      Storefront, akun customer, checkout, webhook Midtrans
app/Livewire/ChatThread.php               Chat customer ↔ seller
app/Services                              Order, pembayaran, ongkir, saldo seller
resources/views                           Tampilan storefront (Blade)
lang/id, lang/en                          Teks dua bahasa
docs/                                     Progres, isu, fase, sistem desain, daftar periksa deploy
tests/Feature                             Tes fitur (PHPUnit)
```
