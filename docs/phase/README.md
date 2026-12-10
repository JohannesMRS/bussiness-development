# Fase Pengerjaan

Pivot: marketplace kampus → marketplace multi-seller **sepatu & hoodie casual**, gaya KLASO "Street Poster" (Lime / Asphalt / Warm White; Archivo + Manrope; lihat `docs/design-system/`).

Status: ⬜ belum · 🟡 berjalan · ✅ selesai

| # | Fase | Status | File |
|---|---|---|---|
| 0 | Persiapan | ✅ | [phase-0-persiapan.md](phase-0-persiapan.md) |
| 1 | Role customer + auth | ✅ | [phase-1-customer-auth.md](phase-1-customer-auth.md) |
| 2 | Katalog sepatu & hoodie | ✅ | [phase-2-katalog.md](phase-2-katalog.md) |
| 3 | Keranjang & checkout | ✅ | [phase-3-cart-checkout.md](phase-3-cart-checkout.md) |
| 4 | Pembayaran (Midtrans sandbox) | ✅ | [phase-4-pembayaran.md](phase-4-pembayaran.md) |
| 5 | Komisi, saldo, payout | ✅ | [phase-5-komisi-payout.md](phase-5-komisi-payout.md) |
| 6 | Fitur belanja | ✅ | [phase-6-fitur-belanja.md](phase-6-fitur-belanja.md) |
| 7 | Redesign (arah awal, digantikan fase 9) | ✅ (cek visual user: I-38) | [phase-7-redesign.md](phase-7-redesign.md) |
| 8 | Dashboard | ✅ | [phase-8-dashboard.md](phase-8-dashboard.md) |
| 9 | Eksplorasi "Street Poster" | ✅ (QA manual user: berhasil 2026-12-10) | [phase-9-street-poster.md](phase-9-street-poster.md) |
| 10 | Onboarding seller (10A ✅), panel Filament admin (10B) & seller (10C) | 10A ✅ 2026-12-10 | [phase-10-onboarding-filament.md](phase-10-onboarding-filament.md) |

## Urutan kerja saat ini: logika dulu
Rencana rinci: [logic-plan.md](logic-plan.md). Fase 7 (redesign URBANRA) dikerjakan setelah L1–L7 selesai.

| Langkah logika | Mencakup fase | Status |
|---|---|---|
| L1 Role customer + auth | 1 | ✅ |
| L2 Katalog: brand, varian, gambar, size chart | 2 | ✅ |
| L3 Keranjang, alamat, ongkir, checkout | 3 | ✅ |
| L4 Pembayaran & status pesanan | 4 | ✅ |
| L5 Komisi, saldo, payout | 5 | ✅ |
| L6 Voucher, wishlist, ulasan, notifikasi | 6 | ✅ |
| L7 Data dashboard | 8 | ✅ |

## Keputusan yang sudah diambil

| Topik | Keputusan |
|---|---|
| Model bisnis | Tetap multi-seller, khusus sepatu & hoodie |
| Customer | Keranjang + checkout di web, alamat, status & riwayat pesanan |
| Pembayaran | Payment gateway (Midtrans Snap), sandbox dulu |
| Aliran dana | Platform terima semua → saldo seller → admin cairkan manual |
| Fee seller | Fee listing dihapus, diganti komisi % per transaksi |
| Order & ongkir | Satu pesanan per seller, ongkir via API (RajaOngkir) |
| Produk | Varian ukuran + warna + stok, multi-gambar, size chart, diskon & voucher |
| Gaya visual | URBANRA: editorial streetwear, hijau hutan + off-white (`docs/design-system/`) |
| Komisi | 5% dari subtotal produk (tanpa ongkir), bisa diubah admin, disnapshot per order |
| Batas bayar | 24 jam, lalu checkout expired dan stok kembali |
| Auto selesai | 3 hari setelah `shipped` |
| Syarat checkout | Login + email terverifikasi; keranjang guest digabung saat login |
| Voucher | Ditanggung platform (saldo seller tidak berkurang) |

## Aturan kerja
1. Kerjakan hanya yang **in scope** di fase aktif. Ide di luar itu dicatat ke [../issue.md](../issue.md).
2. Setiap langkah selesai: centang checklist di file fase, tambah entri di [../progress.md](../progress.md), catat error di [../error.md](../error.md).
3. Fase dianggap selesai bila kriteria selesainya terpenuhi, `vendor/bin/pint` bersih, dan `php artisan test` hijau.
4. Berhenti di akhir setiap fase supaya user bisa mengecek.
