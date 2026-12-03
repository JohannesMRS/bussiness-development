# Issue

Daftar masalah dan pekerjaan. Pindahkan item antar bagian sesuai statusnya. Item yang selesai dicatat di [progress.md](progress.md).

---

## 🟡 Sedang dikerjakan

_(kosong. L4 selesai, menunggu user mengecek sebelum lanjut ke L5)_

## ⬜ Akan dikerjakan

- **L5** Komisi, saldo seller (ledger), payout. Rincian di [phase/logic-plan.md](phase/logic-plan.md).
- **I-13 (L7)** Belum ada UI admin untuk kelola kategori, brand, dan size chart kategori (sekarang hanya lewat seeder).
- **I-14** Tukar ukuran/warna antar dua varian dalam satu kali simpan (A: 40→41 dan B: 41→40) melanggar unique index dan error 500. Kasus jarang; solusinya simpan lewat nilai sementara atau validasi dengan pesan yang jelas.
- **I-15** File bukti transfer lama di `storage/app/private/payment-proofs/` tidak lagi direferensikan. Hapus manual bila tidak dibutuhkan untuk arsip.
- **I-16** Format respons ongkir RajaOngkir (nama field `code/name/service/description/cost/etd`) dan path `calculate/domestic-cost` belum diuji dengan API key asli; ada juga varian `calculate/district/domestic-cost`. Parser sudah defensif, tapi cek sekali dengan key sandbox/asli sebelum dipakai. Butuh `RAJAONGKIR_API_KEY` dari user.
- **I-17** Asal pengiriman seller dan alamat demo di seeder memakai ID wilayah `FlatShippingRateProvider` (1–8). Begitu `RAJAONGKIR_API_KEY` diisi, ID ini tidak berarti apa-apa: seller harus memilih ulang asal kirim di Profil, dan customer membuat alamat baru.
- **I-19** `destination_id` dan `destination_label` dari form alamat/profil diterima apa adanya (dipilih dari hasil pencarian, tidak dicek ulang ke API). Dampaknya hanya ke data user itu sendiri, dan ongkir selalu dihitung dari ID. Bisa diperketat nanti bila perlu.
- **I-21 (Fase 7)** Pembayaran memakai Snap mode redirect. Popup `snap.js` (butuh `MIDTRANS_CLIENT_KEY`) dipasang saat redesign.
- **I-22 (L5/L7)** Checkout dengan `refund_required_at` belum bisa ditandai "sudah direfund" dari UI admin. Sekarang hanya tampil sebagai daftar.
- **I-23** Uji end-to-end dengan Midtrans sandbox asli: isi `MIDTRANS_SERVER_KEY` / `MIDTRANS_CLIENT_KEY` di `.env`, jalankan tunnel, set Payment Notification URL ke `https://<tunnel>/payment/midtrans/notification`, lalu bayar lewat simulator. Butuh key dari user.
- **I-24** Notifikasi Midtrans hanya dicatat di log (`storage/logs`), belum ada tabel audit. Pertimbangkan tabel `payment_events` bila perlu jejak yang bisa dicari.
- **I-25 (keputusan)** Seller tidak bisa membatalkan pesanan sendiri (misalnya karena stok fisik habis); seller harus menghubungi admin. Bisa ditambah nanti bila diinginkan.
- **I-08 (sisa)** Copy bertema kampus di landing, Tentang Kami, dan lang (eyebrow "karya kampus", "Usaha mahasiswa Polmed", dll.) diganti di Fase 7.

## ✅ Selesai
- I-01 s.d. I-06 (L1).
- I-07 Seeder bertema sepatu & hoodie (L2).
- I-09 Pencarian `ILIKE` → `whereLike` (L2).
- I-10 DB dev diisi ulang dengan `migrate:fresh --seed` (L3, atas izin user).
- I-11 Varian yang sudah dipesan diarsipkan, bukan dihapus (L3).
- I-12 Filter status admin tahan terhadap query array (L3).
- I-18 Stok pesanan yang tidak dibayar kembali lewat `orders:expire-unpaid` (L4).
- I-20 Customer bisa membatalkan pesanan belum dibayar; seller punya halaman pesanan masuk (L4).
- I-08 (sebagian) Pesan WA produk tidak lagi menyebut BizDev HMPS MI (L2).

## ❓ Menunggu keputusan user

- ~~**Q-01**~~ ✅ Komisi 5%. Saldo seller masuk saat order selesai (auto 3 hari setelah dikirim), lalu dicairkan manual oleh admin.
- **Q-02** Login Google? (✅ Verifikasi email **wajib** sebelum checkout)
- **Q-03** Ada retur / tukar ukuran?
- **Q-04** Nama brand dan logo marketplace.
- ~~**Q-05**~~ ✅ Bug baseline diperbaiki di L1.
