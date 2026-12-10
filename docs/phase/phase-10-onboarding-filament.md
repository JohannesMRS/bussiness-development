# Fase 10 — Onboarding seller & dashboard Filament

Revisi user (2026-12-10): (1) dashboard seller & admin pindah ke Filament dengan gaya visual KLASO; (2) pendaftaran dua pilihan; (4) seller wajib verifikasi email lalu persetujuan admin.

## 10A — Onboarding seller ✅
- `/register` dan `/register/seller`, switch akun (`x-account-type-switch`), ringkasan error fokus + error inline.
- `users.seller_status` (pending|approved|rejected), `RoleMiddleware` gating, halaman `/seller/menunggu`.
- Admin approve/reject + email `SellerApplicationDecided`.
- Tes: `tests/Feature/SellerOnboardingTest.php`.

## 10B — Panel admin Filament ✅ (`/admin`, dashboard lama sudah dicabut)
Kulit KLASO berupa CSS biasa di atas variabel Filament (tanpa Tailwind 4). Resource: seller (tinjau saja; admin tidak membuat akun seller), brand, kategori, produk, pesanan, refund, pencairan, voucher, ulasan, jejak pembayaran; halaman Pengaturan; dashboard. Tes: `tests/Feature/Filament/*`.

## 10C — Panel seller Filament ✅ (`/seller`, dashboard lama sudah dicabut)
Kulit KLASO yang sama dengan panel admin. Resource: Produk (ajukan/ubah, perubahan penting → menunggu persetujuan), Pesanan (proses, kirim + resi), Saldo & pencairan (ajukan, rekening pertama disimpan, bukti transfer), Mutasi saldo; dashboard (saldo, statistik, grafik 30 hari, produk terlaris + PDF, stok menipis). Seller yang belum verifikasi email diarahkan ke `verification.notice`, yang belum disetujui ke `seller.pending` (`App\Filament\Seller\Http\AuthenticateSeller`). Route biasa tersisa: `seller.report.pdf`, `seller.balance.proof`, `seller.pending`. Tes: `tests/Feature/Filament/SellerPanelTest.php` + tes lama yang dialihkan ke Livewire.
