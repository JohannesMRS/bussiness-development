# Daftar periksa sebelum rilis

Ringkasan hal di luar kode yang harus diatur saat memindahkan KLASO dari lokal ke server sungguhan.

## Wajib
- `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://<domain>`, `APP_KEY` baru (`php artisan key:generate`).
- Database production, lalu `php artisan migrate --force`. **Jangan** menjalankan `db:seed` untuk akun demo (kata sandi `password`); buat admin sungguhan.
- **Midtrans:** server key dan client key production (bukan `SB-`), `MIDTRANS_IS_PRODUCTION=true`. Di dashboard production isi Payment Notification URL: `https://<domain>/payment/midtrans/notification`. Simulasi pembayaran (`PaymentService::simulate`) otomatis ditolak di production.
- **RajaOngkir:** `RAJAONGKIR_API_KEY` (dan `RAJAONGKIR_BASE_URL` bila berbeda). Seller harus memilih ulang asal kirim di profil (ID demo hanya untuk lokal).
- **Email:** isi `MAIL_*` (SMTP/Resend/dll.). Dengan `MAIL_MAILER=log` email verifikasi tidak terkirim dan customer tidak bisa checkout.
- **Antrean:** jalankan `php artisan queue:work` lewat supervisor/systemd (`QUEUE_CONNECTION=database`).
- **Penjadwal:** cron `* * * * * php artisan schedule:run` (pesanan kedaluwarsa dan otomatis selesai).
- Build aset: `npm ci && npm run build` (jangan memakai `npm run dev`).
- `php artisan config:cache route:cache view:cache` setelah `.env` final.
- `php artisan storage:link` (foto produk di disk `public`).

## Disarankan
- Tuning `MARKETPLACE_*` (komisi, jendela bayar, hari selesai otomatis, minimal pencairan; lihat `config/marketplace.php`).
- Cadangan database rutin; berkas bukti payout ada di `storage/app/private`.
- Ukur Lighthouse (LCP, CLS) di beranda dan detail produk; bila CLS > 0,1 tambah fallback font `size-adjust` (I-48).
- Perbarui dependensi berkala: `composer audit` harus nol advisori.

## Belum ada / keputusan produk
- Fitur retur di dalam sistem (kebijakan hanya tertulis di halaman Tentang).
- Logo gambar (header memakai tulisan KLASO) dan favicon merek.
