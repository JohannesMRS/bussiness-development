# Issue

Daftar masalah dan pekerjaan. Pindahkan item antar bagian sesuai statusnya. Item yang selesai dicatat di [progress.md](progress.md).

---

## 🟡 Sedang dikerjakan

_(kosong. Rencana logika L1–L7 selesai; menunggu user mengecek. Berikutnya: Fase 7 redesign, uji sandbox I-23, key RajaOngkir I-16)_

## ⬜ Akan dikerjakan

- **Fase 7** Redesign monokrom + copy ID/EN (ditunda sampai logika selesai, sekarang bisa dimulai).
- **I-14** Tukar ukuran/warna antar dua varian dalam satu kali simpan (A: 40→41 dan B: 41→40) melanggar unique index dan error 500. Kasus jarang; solusinya simpan lewat nilai sementara atau validasi dengan pesan yang jelas.
- **I-15** File bukti transfer lama di `storage/app/private/payment-proofs/` tidak lagi direferensikan. Hapus manual bila tidak dibutuhkan untuk arsip.
- **I-16** Format respons ongkir RajaOngkir (nama field `code/name/service/description/cost/etd`) dan path `calculate/domestic-cost` belum diuji dengan API key asli; ada juga varian `calculate/district/domestic-cost`. Parser sudah defensif, tapi cek sekali dengan key sandbox/asli sebelum dipakai. Butuh `RAJAONGKIR_API_KEY` dari user.
- **I-17** Asal pengiriman seller dan alamat demo di seeder memakai ID wilayah `FlatShippingRateProvider` (1–8). Begitu `RAJAONGKIR_API_KEY` diisi, ID ini tidak berarti apa-apa: seller harus memilih ulang asal kirim di Profil, dan customer membuat alamat baru.
- **I-19** `destination_id` dan `destination_label` dari form alamat/profil diterima apa adanya (dipilih dari hasil pencarian, tidak dicek ulang ke API). Dampaknya hanya ke data user itu sendiri, dan ongkir selalu dihitung dari ID. Bisa diperketat nanti bila perlu.
- **I-21 (Fase 7)** Pembayaran memakai Snap mode redirect. Popup `snap.js` (butuh `MIDTRANS_CLIENT_KEY`) dipasang saat redesign.
- **I-23** Uji end-to-end dengan Midtrans sandbox asli (sekarang termasuk 1 pesanan dengan voucher): isi `MIDTRANS_SERVER_KEY` / `MIDTRANS_CLIENT_KEY` di `.env`, jalankan tunnel, set Payment Notification URL ke `https://<tunnel>/payment/midtrans/notification`, lalu bayar lewat simulator. Butuh key dari user.
- **I-24** Notifikasi Midtrans hanya dicatat di log (`storage/logs`), belum ada tabel audit. Pertimbangkan tabel `payment_events` bila perlu jejak yang bisa dicari.
- **I-25 (keputusan)** Seller tidak bisa membatalkan pesanan sendiri (misalnya karena stok fisik habis); seller harus menghubungi admin. Bisa ditambah nanti bila diinginkan.
- **I-26** Admin membatalkan order yang sudah `completed` tidak dimungkinkan (sengaja, karena saldo sudah dikredit). Bila kelak perlu retur/refund setelah selesai, harus ada entri debit "koreksi" di ledger (terkait Q-03 retur).
- **I-27** Data rekening seller disimpan per pengajuan payout (snapshot), belum ada profil rekening tetap di akun seller.
- **I-28 (sisa)** Customer belum bisa mengubah ulasannya sendiri.
- **I-32** Laporan dashboard memakai zona `Asia/Jakarta` untuk batas hari; bila ada seller/customer di WITA/WIT, angka per hari tetap mengikuti WIB.
- **I-36** Export penjualan (Excel/PDF) belum ada. Sisa dari I-33; dikerjakan bila dibutuhkan.
- **I-37** Filter katalog hanya menerima satu nilai per filter (satu kategori/ukuran/warna). Multi-pilih butuh perubahan logika `CatalogController`.
- **I-38 (Fase 7)** Cek visual oleh user belum dilakukan (tidak ada browser headless di mesin ini). Yang perlu dicek:
  - lebar 375 / 768 / 1024 / 1440 px, tema terang dan gelap
  - fokus keyboard, drawer menu dan filter, tanpa scroll horizontal, hero
- **I-39** Halaman profil customer masih memakai layout dashboard (`x-app-layout`), sedangkan halaman akun lain memakai layout toko. Perlu dipindah ke layout toko bila diinginkan.
- **I-29** Worker antrean harus berjalan (`php artisan queue:work`, di production lewat supervisor) agar email terkirim. Mailer masih `log`; untuk email sungguhan isi `MAIL_*` (SMTP/Resend/dll).
- **I-35** `CartService::currentOrCreate()` membuat keranjang user lewat `$user->cart()->create()` tanpa mengisi relasi `cart`. Bila `current()` sudah dipanggil sebelumnya pada objek User yang sama, `count()`/`current()` berikutnya di request yang sama masih melihat `null`. Tidak terlihat di aplikasi (tiap request memuat User baru), tapi perlu `setRelation('cart', …)` saat logika disentuh lagi.
- ~~**I-34**~~ Lisensi `hoodie.jpg`: tidak relevan lagi, foto sudah tidak dipakai (diganti `casualmodel.png`, lihat I-42).
- ~~**I-40**~~ Foto sneakers `public/images/shoes`: tidak dipakai lagi setelah parallax dibatalkan. File asli masih ada di folder; hapus bila tidak diperlukan.
- ~~**I-41**~~ Parallax dibatalkan user.
- **I-42** Lisensi foto `public/images/casualmodel.png` (hero, panel login/daftar, Tentang) belum dikonfirmasi. Pastikan boleh dipakai komersial sebelum rilis.
- **I-43** Landing bento (revisi ui-ux-pro-max) belum dicek di browser: 375–1440 px, terang dan gelap. Perlu dilihat apakah cut-out pas di sel foto, apakah sel angka sejajar, dan apakah tile promo sejajar dengan 4 kartu.
- **I-44** Fallback `casualmodel-1200.png` berukuran 1,28 MB (PNG transparan). Hanya dipakai browser tanpa WebP, tapi bisa dikecilkan (mis. kuantisasi palet) bila perlu.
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

## ❓ Menunggu keputusan user

- ~~**Q-01**~~ ✅ Komisi 5%. Saldo seller masuk saat order selesai (auto 3 hari setelah dikirim), lalu dicairkan manual oleh admin.
- **Q-02** Login Google? (✅ Verifikasi email **wajib** sebelum checkout)
- **Q-03** Ada retur / tukar ukuran?
- **Q-04** Nama brand dan logo marketplace.
- ~~**Q-05**~~ ✅ Bug baseline diperbaiki di L1.
