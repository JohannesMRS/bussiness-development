# Fase 9 — Daftar QA Street Poster

Pemeriksaan otomatis sudah hijau (lihat bawah). Butir di tabel **harus dicek manual di browser** karena belum pernah dilihat siapa pun. Jalankan `php artisan serve` + `npm run dev` (atau `npm run build`) lalu buka halaman.

## Sudah diperiksa otomatis (suite 332/332 per 2026-12-10)
- Kontras semua pasangan token ≥4,5:1 di tema terang, gelap, dan bingkai Asphalt (`.frame`); cincin fokus ≥3:1; Lime-di-Warm-White tetap ditandai terlarang.
- Tidak ada teks/garis Lime di permukaan terang (hanya tombol `stage` dan kotak toko About yang Asphalt).
- Semua `<img>` di beranda, katalog, About, login, dan detail produk punya `width`, `height`, `alt` (mencegah CLS gambar).
- Tidak ada `h-screen`/`vh` (diganti `dvh`/`svh`).
- Hero: hanya kata outline yang tersembunyi dari pembaca layar; CTA dan lead di luar lapisan itu.
- Motion: hanya aktif saat gerak diizinkan; tidak ada hook di katalog/keranjang/checkout; tanpa library animasi.
- Anggaran: `app.css` 55 KB (gzip ±10 KB), `app.js` 56 KB (gzip ±20 KB), `model-1280.webp` 131 KB (≤180 KB), font display 90 KB (satu berkas dipreload).

## Perlu dicek manual

| # | Cek | Lebar / kondisi | Lulus bila |
|---|---|---|---|
| 1 | Hero: kata, model, CTA tidak saling menimpa | 375, 768, 900, 1024, 1280, 1440 px | CTA terlihat penuh; model tidak menutup tombol; kata kiri terbaca ≥60% |
| 2 | Tidak ada scroll horizontal | semua lebar, semua halaman toko | `document.documentElement.scrollWidth <= innerWidth` |
| 3 | Carousel hero: slide bergulir, tombol jeda/sebelumnya/berikutnya bekerja | 375–1440 px; juga dengan reduced motion | otomatis tiap 6 dtk; jeda berfungsi; reduced motion = hanya manual; model tidak menutup CTA |
| 4 | Warna Lime dan hover Lime (I-48) | layar nyata, terang + gelap | enak dilihat; kalau terlalu neon turunkan `--lime` di `app.css` |
| 5 | Tema gelap | semua halaman toko | bingkai Asphalt sama dengan tema terang; tidak ada teks hilang |
| 6 | Parallax dan reveal | scroll beranda, lebar ≥768 px | halus, tidak ada loncatan; konten tidak menghilang |
| 7 | Reduced motion | DevTools → Rendering → `prefers-reduced-motion: reduce` | tidak ada animasi; semua konten terlihat |
| 8 | Tanpa JavaScript | matikan JS | seluruh beranda terlihat |
| 9 | Keyboard | Tab melalui header, hero, kartu | cincin fokus biru terlihat di terang dan gelap |
| 10 | Checkout | tambah produk, buka checkout | header sederhana tanpa navigasi besar, tanpa animasi |
| 11 | Lighthouse (mobile) | beranda, detail produk | LCP ≤2,5 dtk, CLS ≤0,1, aksesibilitas ≥95 (catat angka di `docs/progress.md`) |
| 12 | CLS font | muat ulang beranda throttled | tidak ada loncatan besar saat font ganti; bila ada, tambahkan fallback `size-adjust` (I-48a) |
| 13 | Zoom 200% dan lebar 320 px | beranda, detail produk | tidak ada konten terpotong |
| 14 | Foto seller | katalog dengan foto non-4:5 | terpotong rapi di kotak 4:5 netral |

## Keputusan yang masih terbuka
- Hex Lime `#C8F03C`, kata hero ("SIAP KE / JALAN." / "STREET / READY."), radius 0.25rem: asumsi bawaan, belum dikonfirmasi user.
- Lisensi foto `model.png` (I-45) dan `casualmodel.png` (I-42).
