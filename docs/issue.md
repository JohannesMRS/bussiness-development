# Issue

Daftar masalah dan pekerjaan. Pindahkan item antar bagian sesuai statusnya. Item yang selesai dicatat di [progress.md](progress.md).

---

## 🟡 Sedang dikerjakan

_(kosong. I-16 dan I-23 selesai 2026-12-10; sisa: cek visual user I-38/I-43/I-49 dan item terbuka lain di bawah)_

## ⬜ Akan dikerjakan

- **Fase 7** Redesign monokrom + copy ID/EN (ditunda sampai logika selesai, sekarang bisa dimulai).
- ~~**I-14**~~ ✅ 2026-12-10: dua varian yang bertukar ukuran/warna dalam satu simpan tidak lagi error 500; `ProductService::syncVariants` memarkir baris yang berubah pada kunci sementara lebih dulu (tes `test_two_variants_can_swap_size_and_colour_in_one_save`).
- **I-15** File bukti transfer lama di `storage/app/private/payment-proofs/` tidak lagi direferensikan. Hapus manual bila tidak dibutuhkan untuk arsip.
- ~~**I-16**~~ ✅ 2026-12-10: dicoba dengan API key asli. `destination/domestic-destination` dan `calculate/domestic-cost` bekerja; format `code/name/service/description/cost/etd` cocok (16 tarif untuk Medan Baru → 1 kg). Catatan kecil: J&T mengembalikan `etd` kosong; POS mengembalikan `description` berupa angka ("240").
- ~~**I-17**~~ ✅ 2026-12-10: `UserSeeder` memakai ID kecamatan RajaOngkir asli bila `RAJAONGKIR_API_KEY` terisi, dan menjalankan ulang seeder memperbaiki akun demo yang masih berisi ID flat (1–8). Catatan: akun yang asalnya sudah dipilih ulang lewat profil dengan ID asli bernilai 1–8 (sangat jarang) akan ikut tertimpa.
- **I-19** `destination_id` dan `destination_label` dari form alamat/profil diterima apa adanya (dipilih dari hasil pencarian, tidak dicek ulang ke API). Dampaknya hanya ke data user itu sendiri, dan ongkir selalu dihitung dari ID. Bisa diperketat nanti bila perlu.
- ~~**I-21 (Fase 7)**~~ ✅ 2026-12-10: tombol Bayar membuka popup Snap bila `MIDTRANS_CLIENT_KEY` terisi dan JS aktif (`resources/js/snap.js`); tanpa itu, atau bila gagal, tetap redirect ke halaman Midtrans. **Belum dicoba di browser** (tes memeriksa respons JSON dan atribut form saja).
- ~~**I-23**~~ ✅ 2026-12-10: uji end-to-end Midtrans sandbox berhasil: checkout → Snap → bayar lewat simulator → notifikasi webhook (via tunnel Cloudflare) diterima dan status pesanan berubah. Tombol tes Midtrans tetap menampilkan galat karena tanda tangan contoh ditolak 403 (perilaku benar).
- ~~**I-24**~~ ✅ 2026-12-10: tabel `payment_events` (migrasi `2026_12_10_120000`) menyimpan setiap notifikasi/cek status/simulasi: order, status, jenis pembayaran, nominal, validitas tanda tangan, hasil (`processed`/`amount_mismatch`/`rejected_signature`/`unknown_order`), dan payload (hanya bila tanda tangan sah). Kegagalan menulis audit hanya dicatat di log, tidak pernah memblokir pembayaran. **Jalankan `php artisan migrate`** di DB dev. Halaman admin read-only: `/admin/jejak-pembayaran` (menu "Jejak bayar", filter hasil).
- ~~**I-25**~~ ✅ Keputusan user 2026-12-10: pesanan boleh dibatalkan sebelum dibayar (customer); setelah dibayar tidak ada pembatalan oleh customer/seller; admin tetap boleh membatalkan pesanan berbayar hanya dalam situasi darurat (alur refund yang ada). Tidak ada perubahan kode.
- ~~**I-26**~~ ✅ Keputusan user 2026-12-10 (opsi A): pesanan `completed` tidak bisa dibatalkan; sengketa di luar sistem. Retur mengikuti kebijakan Q-03.
- ~~**I-27**~~ ✅ 2026-12-10 (keputusan user: rekening disimpan sekali, bisa diedit): kolom `payout_bank_name/_account_name/_account_number` di `users`, diisi lewat profil seller (semua atau tidak sama sekali) atau otomatis dari pencairan pertama. Pencairan berikutnya memakai rekening tersimpan; isian rekening yang dikirim diabaikan. Tiap payout tetap menyimpan salinan rekening yang dipakai.
- ~~**I-28 (sisa)**~~ ✅ 2026-12-10: customer dapat mengubah ulasannya sendiri dari halaman pesanan (`PATCH /akun/ulasan/{orderItem}`). Ulasan yang disembunyikan admin tidak bisa diubah (agar moderasi tidak terlewati).
- **I-32** Laporan dashboard memakai zona `Asia/Jakarta` untuk batas hari; bila ada seller/customer di WITA/WIT, angka per hari tetap mengikuti WIB.
- ~~**I-36**~~ ✅ 2026-12-10 (keputusan user: PDF saja): `barryvdh/laravel-dompdf` ditambahkan; tautan "Unduh laporan penjualan (PDF)" di dashboard seller (`/seller/laporan.pdf`, toko sendiri) dan admin (`/admin/laporan.pdf`, seluruh marketplace), 30 hari terakhir, throttle 10/menit. Isi: ringkasan, pesanan per status, produk terlaris, penjualan per hari. Catatan: `composer audit` melaporkan 34 advisori pada laravel/framework, nesbot/carbon, symfony/* (sudah ada sebelum dompdf; dompdf sendiri tidak terdaftar). Perlu dicek tampilan PDF di pembaca PDF.
- ~~**I-37**~~ ✅ 2026-12-10: filter ukuran dan warna multi-pilih (checkbox, `?size[]=40&size[]=42`; cocok bila salah satu; ukuran + warna tetap harus cocok pada varian yang sama). Format lama `?size=42` tetap bekerja. Kategori, merek, dan gender tetap satu pilihan (sengaja).
- ✅ (QA manual user: berhasil 2026-12-10) **I-38 (Fase 7)** Cek visual oleh user belum dilakukan (tidak ada browser headless di mesin ini). Yang perlu dicek:
  - lebar 375 / 768 / 1024 / 1440 px, tema terang dan gelap
  - fokus keyboard, drawer menu dan filter, tanpa scroll horizontal, hero
- ~~**I-39**~~ ✅ 2026-12-10: profil customer dipindah ke layout toko (`profile/customer`, `x-account-shell`); seller/admin tetap di dashboard.
- **I-29** Worker antrean harus berjalan (`php artisan queue:work`, di production lewat supervisor) agar email terkirim. Mailer masih `log`; untuk email sungguhan isi `MAIL_*` (SMTP/Resend/dll).
- ~~**I-35**~~ ✅ 2026-12-10: `CartService::currentOrCreate()` kini mengisi relasi `cart` pada User (tes `test_a_cart_created_for_a_user_is_visible_on_the_same_user_object`).
- ~~**I-34**~~ Lisensi `hoodie.jpg`: tidak relevan lagi, foto sudah tidak dipakai (diganti `casualmodel.png`, lihat I-42).
- ~~**I-40**~~ Foto sneakers `public/images/shoes`: tidak dipakai lagi setelah parallax dibatalkan. File asli masih ada di folder; hapus bila tidak diperlukan.
- ~~**I-41**~~ Parallax dibatalkan user.
- ~~**I-42**~~ ✅ 2026-12-10: user menyatakan foto tidak berlisensi/bebas dipakai.
- ~~**I-45**~~ ✅ 2026-12-10: user menyatakan foto tidak berlisensi/bebas dipakai.
- ~~**I-48**~~ ✅ Diterima user 2026-12-10 (hover Lime oke; CLS font belum diukur, dilakukan bila Lighthouse menunjukkan CLS >0,1). Catatan lama: Fase 9 / Fase 2: (a) fallback font dengan `size-adjust` belum dibuat karena nilainya harus diukur di browser (CLS belum terukur; cek di Fase 6); (b) `accent` = Lime membuat hover tombol outline/ghost dan item menu di halaman terang berwarna Lime: perlu dinilai user secara visual; (c) bingkai foto radius 0: selesai di Fase 5 (kartu, galeri, pintu kategori).
- ✅ (QA manual user: berhasil 2026-12-10) **I-49** Fase 9 / Fase 3: komposisi hero (posisi model ±44% kiri, lebar 34%, kata outline di kanan-bawah, tinggi hero, tumpang-tindih kata/model/CTA di 768–1100 px) disusun dari perhitungan, **belum dilihat di browser**. Perlu cek visual user pada 375/768/1024/1440 px; fine-tuning di Fase 6. `model-960.png` (fallback browser tanpa WebP) 1,5 MB: hanya dipakai browser lama.\n- **I-50** Fase 9 / Fase 4: perilaku JS motion (reveal, parallax, reduced-motion) tidak bisa diuji PHPUnit; hanya struktur dan isi file yang dites. Perlu cek manual di browser (termasuk emulasi `prefers-reduced-motion` dan lebar <768 px) pada Fase 6.\n- **I-51** Fase 9 / Fase 6: QA visual, gerak, Lighthouse (LCP/CLS), dan zoom belum dijalankan; user perlu mengisi daftar di [phase/phase-9-qa.md](phase/phase-9-qa.md). Tanpa itu, Fase 9 belum boleh dianggap final.\n- **I-52** Foto demo produk (`media:dummy-products`) memakai `public/images/shoes/*.png` (sepatu bermerek, logo terlihat) dan `hoodie.jpg` (model, tinta warna berbeda per produk). Hanya untuk demo/dev: ganti dengan foto asli seller atau bersihkan lisensinya sebelum rilis (seperti I-42/I-45). Perintah hanya mengganti produk yang masih berisi placeholder atau foto demo; unggahan asli tidak disentuh.\n- **I-46** Fase 9: font (Archivo condensed) dan hero Lime sudah dipilih user. Masih asumsi (bisa diubah): hex Lime `#C8F03C`, kata hero "SIAP KE / JALAN." / "STREET / READY.", radius 0.25rem kontrol + 0 bingkai foto. Lihat [phase/phase-9-street-poster.md](phase/phase-9-street-poster.md).
- **I-47** `@tailwindcss/vite ^4.3.3` di `package.json` tidak dipakai (Tailwind 3 aktif lewat PostCSS). Bersihkan saat Fase 2. **Selesai di Fase 2.**
- ✅ (QA manual user: berhasil 2026-12-10) **I-43** Revisi toko (hero editorial, announcement bar, kartu tanpa border, detail produk) belum dicek di browser: 375–1440 px, terang dan gelap. Perlu dilihat: cut-out menempel pas di tepi bawah hero, tinggi hero di layar pendek, bar pengumuman tidak menutupi header sticky, dan kontras teks putih di atas `bg-forest`.
- ~~**I-44**~~ Diterima apa adanya 2026-12-10: `casualmodel-1200.png` (1,28 MB) dan `model-960.png` (1,5 MB) hanya dimuat browser tanpa WebP (praktis tidak ada lagi); semua browser modern memakai WebP 74–240 KB. Dikecilkan hanya bila ada kebutuhan dukungan browser lama.
- **I-31** Voucher tidak bisa dihapus (sengaja); voucher salah ketik cukup dinonaktifkan.

## ✅ Selesai
- I-01 s.d. I-06 (L1).
- I-07 Seeder bertema sepatu & hoodie (L2).
- I-09 Pencarian `ILIKE` → `whereLike` (L2).
- I-10 DB dev diisi ulang dengan `migrate:fresh --seed` (L3, atas izin user).
- I-11 Varian yang sudah dipesan diarsipkan, bukan dihapus (L3).
- I-12 Filter status admin tahan terhadap query array (L3).
- I-18 Stok pesanan yang tidak dibayar kembali lewat `orders:expire-unpaid` (L4).
- I-20 Customer bisa membatalkan pesanan belum dibayar; seller punya halaman pesanan masuk (L4).
- I-22 Admin bisa menandai refund manual selesai (L5).
- I-30 Rating rata-rata tampil di kartu produk (Fase 7).
- I-13 Admin mengelola kategori (+ size chart kategori) dan brand (L7).
- I-28 (sebagian) Admin bisa menyembunyikan/menampilkan ulasan (L7).
- I-08 Seluruh copy bertema kampus diganti copy URBANRA (L2 sebagian, Fase 7 selesai).
- I-33 Penjualan harian kini grafik batang SVG yang aksesibel (judul per batang, ringkasan `<desc>`, tabel di `<details>`) di dashboard seller & admin (Fase 7). Export dipindah ke I-36.
- **I-53** Fase 10B: kulit KLASO untuk Filament (`public/css/klaso-panel.css`) perlu QA visual user di `/admin` dan `/seller` (Fase 10C) (sidebar Asphalt, item aktif Lime, mode terang/gelap, form produk, tabel). Selektor kelas `fi-*` ditulis dari dokumentasi Filament 5; bagian yang belum pas dirapikan setelah dilihat.
- ~~**I-54**~~ ✅ Dashboard admin lama dicabut; panel Filament di `/admin`. Dashboard seller lama juga sudah dicabut (Fase 10C, panel di `/seller`).
- ~~**I-55**~~ ✅ Email verifikasi tidak sampai: `.env` memakai `MAIL_MAILER=log`. Kini SMTP Gmail (lokal saja, `.env` tidak di-commit), `APP_URL=http://127.0.0.1:8000` agar tautan verifikasi memakai host sesi login.
- **I-56** Email verifikasi masuk folder Spam penerima. Sudah dikurangi (email KLASO berbahasa Indonesia, tanpa gambar jarak jauh, `APP_NAME=KLASO`), tetapi Gmail pribadi sebagai pengirim tidak menjamin inbox. Untuk peluncuran: layanan transaksional (Resend/Brevo/Mailgun) + domain sendiri dengan SPF/DKIM.
- **I-57** Customer pemilik toko: menonaktifkan toko lewat toggle "Aktif" di admin juga mengubah `is_active` akun, sehingga customer itu tidak bisa login sama sekali (termasuk untuk belanja). Perlu diputuskan apakah status aktif toko dipisah dari status akun.

## ❓ Menunggu keputusan user

- ~~**Q-01**~~ ✅ Komisi 5%. Saldo seller masuk saat order selesai (auto 3 hari setelah dikirim), lalu dicairkan manual oleh admin.
- **Q-02** ✅ Keputusan user: login hanya dengan email (tanpa Google).
- **Q-03** ✅ Keputusan user: retur hanya bila barang tidak sesuai katalog (model/warna/ukuran berbeda dari pesanan); salah memilih ukuran bukan alasan retur. Tertulis di halaman Tentang (ID/EN). Fitur retur di sistem belum dibuat.
- **Q-04** Nama brand dan logo marketplace.
- ~~**Q-05**~~ ✅ Bug baseline diperbaiki di L1.


## I-58 — Carousel hero tanpa tombol jeda (WCAG 2.2.2)
User memutuskan menghapus tombol jeda. Mitigasi: autoplay mati untuk reduced-motion, berhenti saat fokus keyboard/hover kontrol. Status: diterima sebagai keputusan desain.


## I-59 — Email notifikasi chat memakai antrean
`NewChatMessage` implements ShouldQueue; `QUEUE_CONNECTION` bukan sync, jadi `php artisan queue:work` harus berjalan agar email terkirim. Pesan di web tetap tampil tanpa worker.
