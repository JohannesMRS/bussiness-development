# Fase 10 — Onboarding seller & dashboard Filament

Revisi user (2026-12-10): (1) dashboard seller & admin pindah ke Filament dengan gaya visual KLASO; (2) pendaftaran dua pilihan; (4) seller wajib verifikasi email lalu persetujuan admin.

## 10A — Onboarding seller ✅
- `/register` dan `/register/seller`, switch akun (`x-account-type-switch`), ringkasan error fokus + error inline.
- `users.seller_status` (pending|approved|rejected), `RoleMiddleware` gating, halaman `/seller/menunggu`.
- Admin approve/reject + email `SellerApplicationDecided`.
- Tes: `tests/Feature/SellerOnboardingTest.php`.

## 10B — Panel admin Filament (belum)
Filament 5 butuh Livewire 4 dan Tailwind 4.1; proyek di Tailwind 3.4, jadi perlu jalur build tema sendiri. Perlu rencana tersendiri.

## 10C — Panel seller Filament (belum)
