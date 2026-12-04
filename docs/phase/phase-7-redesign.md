# Fase 7 — Redesign URBANRA ✅

> Arah visual diganti dari "monokrom" ke design-system URBANRA (`docs/design-system/`, hijau hutan). Spec: [../superpowers/specs/2026-12-03-fase7-redesign-design.md](../superpowers/specs/2026-12-03-fase7-redesign-design.md).

## Tujuan
Tampilan estetik URBANRA (hijau hutan, Archivo + Manrope) yang cocok untuk sepatu dan hoodie casual, ID/EN, aksesibel (kontras AA, fokus keyboard, target 44 px).

## Batasan
**In scope**
- Design token URBANRA untuk tema terang dan gelap (lihat `docs/design-system/`). Mode gelap/terang yang ada dipertahankan.
- Tipografi: Archivo (judul) + Manrope (UI).
- Landing baru: hero foto besar (opsi A), kategori, produk baru, banner kampanye, terlaris.
- Restyle katalog, detail produk, keranjang, checkout, akun, login/register.
- Mengganti semua copy bertema kampus di `lang/id` dan `lang/en`, termasuk halaman Tentang Kami.

**Out of scope**
- Perubahan logika atau skema (laporkan dulu bila menemukan bug).
- Nama brand dan logo final (menunggu Q-04), sementara pakai placeholder.

## Checklist
- [x] Token warna + `tailwind.config.js`.
- [x] Komponen: product-card, badge, button, empty-state disesuaikan.
- [x] Halaman publik.
- [x] Halaman customer dan auth.
- [x] Dashboard admin dan seller (gaya fungsional).
- [x] Copy ID/EN.
- [x] `npm run build`, tes kontras token (AA) di kedua tema, smoke HTTP pgsql (ID & EN).
- [x] Lanjutan 2026-12-04: revisi mengikuti design-system + ui-ux-pro-max (radius kembali 0.625rem, hero editorial, announcement bar, kartu tanpa border, foto `casualmodel`).
- [ ] Cek visual 375px–1440px, terang dan gelap, oleh user (I-38, I-43).

## Kriteria selesai
- Tidak ada lagi warna atau copy bertema kampus. Lolos cek responsif dan kontras di kedua tema.
