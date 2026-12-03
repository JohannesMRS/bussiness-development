# Fase 0 — Persiapan ✅

## Tujuan
Menyiapkan lingkungan kerja dan membuang aturan proyek lama yang bertentangan dengan pivot.

## Batasan
**In scope**
- Memperbarui panduan agen (Laravel Boost / `AGENTS.md`).
- Mencatat kondisi awal (baseline) tes.

**Out of scope**
- Perubahan kode aplikasi, skema, atau tampilan.

## Checklist
- [x] Laravel Boost sudah terpasang (`boost.json`, `laravel/boost` di `require-dev`).
- [x] `php artisan boost:update`: `AGENTS.md` bersih dari aturan katalog kampus.
- [x] Cek ejaan `bussiness_*`: disengaja, tidak diubah.
- [x] Baseline tes dicatat: 31 lulus, 11 gagal (lihat [../error.md](../error.md) #1).

## Kriteria selesai
- `AGENTS.md` tidak lagi memuat aturan "tanpa transaksi / tanpa login pembeli".
- Kondisi tes awal terdokumentasi.
