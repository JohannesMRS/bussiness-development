# Fase 9 — Eksplorasi "Street Poster" ✅ (Fase 0–6 selesai; QA manual user dinyatakan berhasil 2026-12-10)

> Arah visual baru yang sedang dieksplorasi: **Experimental Streetwear × Fashion Editorial × Oversized Typography**, panggung Electric Lime, bingkai Asphalt, lantai Warm White. Rencana lengkap (disetujui user 2026-12-04): `~/.claude/plans/pasted-content-id-1cff-sekara-abundant-eich-of-84afc22e-d8aa-40fa-ad01-669eeae5df1f.md`. Arah hijau hutan (Fase 7) tetap berlaku di situs sampai fase ini disetujui dan diterapkan.

## Peta fase
| Fase | Isi | Status |
|---|---|---|
| 0 | Validasi: ukur foto, uji font, maket hero | ✅ |
| 1 | Revisi dokumen design-system + `photography.md`, `motion.md`; tes kontras baru (merah dulu) | ✅ tes merah (10 gagal: token belum ada), hijau di Fase 2 |
| 2 | Token, font self-host, tombol/badge/header/announcement/footer | ✅ suite 262/262 hijau, build OK |
| 3 | `media:campaign` (trim), hero statis, homepage | ✅ suite 268/268 hijau; **belum dilihat di browser** |
| 4 | Motion native (CSS + IntersectionObserver) | ✅ suite 274/274 hijau; **gerak belum dilihat di browser** |
| 5 | Katalog, detail produk, keranjang, checkout, About, auth | ✅ suite 279/279 hijau; belum dilihat di browser |
| 6 | QA (375/768/1024/1440 px, terang/gelap, Lighthouse, reduced-motion) | 🟡 otomatis ✅ (291/291); manual: [phase-9-qa.md](phase-9-qa.md) |

## Hasil Fase 0
- **Foto `model.png`** (4173×5990, PNG transparan): gelap, terpotong di paha, sudut dari bawah. Dipangkas ke kotak subjek 3079×4982 (rasio 0,618); WebP 960 px hanya 95 KB.
- **Piksel subjek yang kontrasnya <1,5:1 terhadap latar** (praktis hilang):

| Latar | model.png | casualmodel.png (trio) |
|---|---:|---:|
| Asphalt | 49% | 32% |
| Graphite | 67% | 40% |
| Cool Blue | 21% | 29% |
| Concrete `#C9CCC8` | 2% | 15% |
| Warm White | 0% | 6% |
| Electric Lime | 0% | 10% |

  Kesimpulan: kedua foto membutuhkan **latar terang**. Hero Asphalt (usulan awal) gugur. Koreksi atas rencana: trio juga paling cocok di Warm White, **bukan** di Asphalt.
- **Font:** Archivo punya sumbu lebar (`wdth` 62–125) di Google Fonts (diverifikasi lewat API CSS), jadi font display condensed bisa dari keluarga yang sudah dipakai. Barlow Condensed dan Anton juga tersedia.
- **Tailwind:** `vite.config.js` hanya memakai `laravel-vite-plugin`, jadi Tailwind 3 yang aktif; `@tailwindcss/vite ^4` di `package.json` adalah sisa tak terpakai.
- **Maket:** `/tmp/claude-1000/s/311193402182/scratchpad/mock/index.html` (di luar proyek; buka lewat browser). Isi: 3 font × latar Lime, perbandingan latar Warm White dan Asphalt, versi mobile 390 px, tabel kontras, dan palet.

## Keputusan
| # | Keputusan | Status |
|---|---|---|
| 1 | Font display: **Archivo condensed** | ✅ dipilih user |
| 2 | Hero: **latar Electric Lime** | ✅ dipilih user |
| 3 | Hex Lime `#C8F03C` | ⚠️ asumsi (bisa diturunkan setelah dilihat di layar) |
| 4 | Kata hero "SIAP KE / JALAN." dan "STREET / READY." | ⚠️ asumsi, belum dijawab user |
| 5 | Radius 0.25rem kontrol + 0 bingkai foto | ⚠️ asumsi, belum dijawab user |

## Hasil Fase 1 (dokumen saja; tidak ada kode situs yang berubah)
- Direvisi: `design.md`, `colors.md`, `typography.md`, `components.md`, `layout.md`, `ux-guidelines.md`, `README.md`, `claude-instructions.md`, `theme.css`.
- Baru: `photography.md` (aset, aturan latar terukur, grading, foto seller, alt text) dan `motion.md` (token, anggaran, matriks per halaman, reduced-motion).
- `tests/Unit/DesignTokenContrastTest.php`: ditambah pasangan Street Poster (token `asphalt`, `warm-white`, `lime`, `graphite`, `signal`), larangan Lime-di-Warm-White, cincin fokus ≥3:1 di dua tema, `signal` di-override di `.dark`. **RED terverifikasi:** 10 gagal ("Token --x is missing"), 11 lulus.
- Tes `test_white_text_on_deep_green_meets_aa` dihapus karena token `brand-deep` akan dibuang di Fase 2.
- Nilai netral (secondary/muted/border) di `theme.css` bertanda *(verify)*: divalidasi saat dimasukkan ke `app.css`.

## Hasil Fase 2
- `resources/css/app.css`: token Street Poster (terang, gelap, dan scope `.frame` untuk bingkai Asphalt yang sama di dua tema), radius 0.25rem, `@font-face` self-host Archivo (sumbu `wdth` 62–125%, 100–900) dan Manrope di `public/fonts/*.woff2` (subset Latin), utilitas `.font-display`. `@import` Google Fonts dihapus.
- `tailwind.config.js`: warna `asphalt`, `warm-white`, `lime`, `graphite`, `signal`; alias `forest`/`deep`/`sage` dibuang.
- Komponen: `button` (varian `stage` Asphalt+Lime, `inverse` kini Warm White), `badge` sale = Lime + Asphalt; announcement bar, header, footer memakai `frame`; wordmark `font-display`; footer memakai token (bukan `text-white/xx`); layout publik preload satu font display.
- Pengganti sementara untuk halaman yang dibangun ulang di fase berikut: `bg-forest/deep` → `bg-asphalt` di home, About, panel auth, admin.
- `@tailwindcss/vite` dihapus dari `package.json` dan lockfile (I-47 selesai).
- Tes baru `tests/Feature/StreetPosterFoundationTest.php` (7 tes, RED dulu: 8 gagal termasuk radius) dan `NoLegacyStylesTest` radius 0.25rem. Tes kontras Fase 1 kini hijau.
- Belum dikerjakan (sengaja, fase berikut): bingkai foto radius 0 (Fase 3/5), kode voucher berwarna Lime di announcement bar, fallback `size-adjust`.

## Hasil Fase 3
- `media:campaign`: opsi baru `--trim` (pangkas margin transparan lewat bounding box piksel), `--widths=`, `--fallback-width=`. 2 tes baru (RED dulu). Dijalankan: `php -d memory_limit=2G artisan media:campaign public/images/model.png --name=model --trim --widths=640,960,1280,1600 --fallback-width=960` → `public/images/campaign/model-{640,960,1280,1600}.webp` + `model-960.png` (anggaran: WebP 1280 = 131 KB ≤ 180 KB).
- `partials/home/campaign-picture` kini generik (`$name`, `$widths`, `$fallback`, `$ratio`).
- Homepage (`public/home.blade.php`): hero Lime (`data-hero`; `<h1>` terbaca penuh, kata kedua outline `aria-hidden`; model cut-out berdiri di atas strip; CTA Asphalt+Lime di kiri-bawah), strip nilai Asphalt (`data-value-strip`), pintu kategori asimetris 7/5 tanpa radius (`data-category-doors`), baru masuk, interlude Warm White dengan foto trio dan tawaran nyata (`data-interlude`), terlaris, cerita. Footer: wordmark raksasa dekoratif (`data-footer-wordmark`).
- Salinan baru `public.home.title_a/title_b/interlude_alt`, `hero_alt` kini mendeskripsikan model (ID/EN).
- Tes: `HomePageTest` (5 tes baru, 1 diganti), `BuildCampaignImagesTest` (+2).
- Belum: animasi (Fase 4), About/auth/katalog/PDP (Fase 5), radius 0 untuk kartu produk (Fase 5).

## Hasil Fase 4
- `resources/js/motion.js` (diimpor di `app.js`, tanpa library): reveal berbasis IntersectionObserver (stagger 40 ms, maks 8 item, sekali) dan parallax hero (`data-parallax`, `data-parallax-x/-y`, memakai properti CSS `translate` agar tidak bentrok dengan animasi `transform`, rAF, mati di <768 px dan saat reduced-motion). Tanpa IntersectionObserver atau saat reduced-motion, semua langsung terlihat; error apa pun → `revealAll()`.
- `resources/css/app.css`: token `--motion-*`, `--ease-*`, `--stagger`; `hero-rise`/`hero-fade` (CSS saja, 560 ms) dan reveal `.js [data-reveal]`, **hanya** di dalam `@media (prefers-reduced-motion: no-preference)`.
- Layout publik menambah kelas `js` di `<html>` lebih awal; tanpa JS tidak ada yang disembunyikan.
- Homepage: kata kiri (pembungkus) dan kata outline bergeser ±5%, model −3% vertikal; `<h1>` tidak pernah menjadi lapisan parallax. Pintu kategori dan dua grid produk memakai `data-reveal`.
- Katalog, keranjang, checkout: tanpa hook gerak (dites). Interlude drift tidak dibuat (opsional di `motion.md`).
- Tes baru `MotionFoundationTest` (6 tes; RED dulu). Logika JS hanya diuji lewat pemeriksaan isi file; belum ada uji perilaku di browser (I-50).

## Hasil Fase 5
- **Bingkai foto radius 0:** kartu produk dan galeri PDP (`rounded-lg` dibuang). Katalog, keranjang, dan isi PDP sudah memakai token baru dari Fase 2 dan tidak punya hook gerak.
- **Checkout:** `@section('minimal_chrome')` → `partials/checkout-header` (logo, "Checkout aman", kembali ke keranjang); tanpa announcement bar, tanpa navigasi, tanpa footer/wordmark, tanpa animasi. Kunci lang `shop.checkout.secure` dan `back_to_cart` (ID/EN).
- **Announcement bar:** kode voucher berwarna Lime di Asphalt (`<strong data-announcement-code>`, kedua sisi di-escape lebih dulu). Komposer berbagi `announcementCode`. (Menutup bagian I-48.)
- **About:** judul `font-display` besar dengan `hero-rise` (tanpa parallax), foto trio di lantai Warm White dengan garis bawah, kotak toko Asphalt tanpa radius.
- **Auth:** panel samping jadi panggung Lime dengan cut-out model (`model-640/960`).
- Tes baru `StreetPosterPagesTest` (5 tes, RED dulu); `StorefrontLayoutTest` disesuaikan karena kode voucher kini dibungkus `<strong>`.
- Belum: halaman akun/dashboard seller/admin (di luar lingkup toko; memakai token baru otomatis); wishlist/akun tidak diubah.

## Hasil Fase 6 (QA)
- Tes baru: `StreetPosterQaTest` (4 tes) dan kontras bingkai `.frame` di `DesignTokenContrastTest` (8 pasangan). Temuan nyata dari tes: `min-h-screen` (layout app/guest) dan `65vh` (404) → `dvh`/`svh`.
- Daftar cek manual (14 butir) di [phase-9-qa.md](phase-9-qa.md). Lighthouse, tangkapan layar, dan uji gerak **tidak** dijalankan oleh saya (belum ada izin browser; percobaan sebelumnya ditolak).

## Perubahan setelah QA awal user
- About: foto hero diganti dari `casualmodel.png` (trio) ke `model.png` (cut-out tunggal, `model-*.webp`, alt `public.home.hero_alt`), wadah 4:5. Tes About dan `LocaleCopyTest` disesuaikan. Suite hijau.
