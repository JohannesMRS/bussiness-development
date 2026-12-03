# Fase 7 — Redesign minimalis monokrom ⬜

## Tujuan
Tampilan estetik bergaya minimalis monokrom yang cocok untuk sepatu dan hoodie casual.

## Batasan
**In scope**
- Design token baru (hitam/putih/abu + satu aksen netral) untuk tema terang dan gelap. Mode gelap/terang yang ada dipertahankan.
- Tipografi tegas (mis. Inter / Space Grotesk).
- Landing baru: hero foto besar, "New Drop", kategori, produk unggulan.
- Restyle katalog, detail produk, keranjang, checkout, akun, login/register.
- Mengganti semua copy bertema kampus di `lang/id` dan `lang/en`, termasuk halaman Tentang Kami.

**Out of scope**
- Perubahan logika atau skema (laporkan dulu bila menemukan bug).
- Nama brand dan logo final (menunggu Q-04), sementara pakai placeholder.

## Checklist
- [ ] Token warna + `tailwind.config.js`.
- [ ] Komponen: product-card, badge, button, empty-state disesuaikan.
- [ ] Halaman publik.
- [ ] Halaman customer dan auth.
- [ ] Dashboard admin dan seller (gaya fungsional).
- [ ] Copy ID/EN.
- [ ] Cek 375px dan desktop, terang dan gelap, `npm run build`.

## Kriteria selesai
- Tidak ada lagi warna atau copy bertema kampus. Lolos cek responsif dan kontras di kedua tema.
