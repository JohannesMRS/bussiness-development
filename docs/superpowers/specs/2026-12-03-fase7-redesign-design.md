# Desain Fase 7 — Redesign URBANRA

Status: **draf, menunggu persetujuan user**
Tanggal: 2026-12-03

## 1. Maksud dan alasan
Logika marketplace (L1–L7) sudah selesai. Tampilannya masih warisan katalog kampus: biru navy + kuning, kartu membulat besar, bayangan lembut, copy "karya mahasiswa". Fase 7 mengganti seluruh tampilan agar terasa seperti **label streetwear kontemporer**, bukan marketplace generik atau situs kampus.

Acuan utama: [`docs/design-system/`](../../design-system/) (URBANRA, *Modern Fashion Editorial × Minimalist Streetwear*). Skill **ui-ux-pro-max** dipakai sebagai daftar periksa kualitas dan anti-"AI slop" (aksesibilitas, interaksi, responsif). Rekomendasi gaya otomatisnya **tidak** dipakai karena bertentangan dengan design-system.

## 2. Tujuan, non-tujuan, anti-tujuan
**Tujuan**
- Identitas URBANRA yang konsisten di semua halaman publik, customer, dan auth. Dashboard seller/admin mengikuti token yang sama dengan gaya fungsional.
- Belanja tetap jelas: harga, ukuran, warna, stok, dan tombol beli selalu mudah ditemukan.
- Copy publik ID/EN bersih dari tema kampus.
- Lolos daftar periksa (bagian 8) di 375/768/1024/1440 px, tema terang dan gelap.

**Non-tujuan**
- Perubahan logika bisnis atau skema. Bug yang ditemukan dicatat di `issue.md`, bukan diperbaiki diam-diam. *Pengecualian (keputusan Claude):* query baca-saja untuk tampilan boleh ditambah di controller, misalnya Best Sellers, rata-rata rating (`withAvg`), dan swatch warna dari varian aktif, asalkan ada tesnya.
- Migrasi ke React/shadcn atau Tailwind v4.
- Logo final (sementara wordmark teks "URBANRA").

**Anti-tujuan** (gagal walau "jalan")
- Tampilan template AI: gradien glow, efek kaca, dekorasi melayang, elemen berbentuk pil, bayangan tebal, kartu yang naik saat hover, emoji sebagai ikon, tiga kartu fitur ber-ikon.
- Judul raksasa di form, keranjang, atau checkout.
- Foto diberi filter warna, atau teks putih langsung di atas foto kuning.
- Informasi produk yang hanya muncul saat hover.

## 3. Batasan
- **Stack:** Laravel 13 Blade + Alpine 3 + Tailwind **v3** (lewat PostCSS) + `@tailwindcss/forms`. daisyUI 4 terpasang tapi praktis tidak dipakai (1 file).
- `theme.css` di design-system ditulis untuk Tailwind v4 + shadcn. Isinya diterjemahkan ke Tailwind v3, tidak disalin mentah (sesuai `README.md` design-system).
- Tidak ada paket Composer baru. Paket npm: tidak ada yang baru. daisyUI **dihapus**.
- Mode gelap/terang + toggle yang ada dipertahankan (`resources/js/app.js`, kelas `.dark`).
- Kolom `bussiness_*` tidak diganti nama.
- Satu-satunya foto kampanye: `public/images/hoodie.jpg` (3008×4512, latar dan hoodie mustard, model menghadap kiri). Foto produk berasal dari upload seller (rasio bebas).
- Lisensi foto `hoodie.jpg` belum dikonfirmasi user (dicatat di issue; bukan pemblokir dev).

## 4. Pendekatan yang dipertimbangkan
### 4a. Hero (dipilih user: **A**)
| | Pendekatan | Untung | Rugi |
|---|---|---|---|
| **A ✅** | Layar terbelah: panel hijau tua kiri (judul besar uppercase, copy singkat, Shop Now), foto penuh tinggi di kanan. HP: foto atas, panel hijau bawah | Sesuai "Homepage signature" design-system; kontras teks aman; foto potret utuh | Kurang dramatis dibanding foto penuh layar |
| B | Foto penuh, panel teks hijau di bawah | Paling dramatis | Di desktop foto potret terpotong berat; wajah atau hoodie bisa hilang |

Hijau tua (#18382E) bersanding dengan mustard pada foto dipakai sebagai kontras komplementer yang disengaja.

### 4b. Cara menerapkan token (keputusan Claude)
| | Pendekatan | Untung | Rugi |
|---|---|---|---|
| **✅** | Token sebagai CSS variable (RGB channel) di `app.css` dan dipetakan ke `tailwind.config.js` v3 dengan nama semantik shadcn (`background`, `foreground`, `card`, `primary`, `muted`, `border`, `ring`, …) | Tanpa upgrade; nama setara design-system; dukung `/alpha` | Perlu mengganti kelas lama (`ink`, `page`, `surface`, `text-slate-*`) di 84 view |
| ✗ | Upgrade ke Tailwind v4 lalu pakai `theme.css` apa adanya | Paling dekat dengan dokumen | Migrasi build + plugin di tengah redesign, risiko tinggi tanpa manfaat bagi user |
| ✗ | Pertahankan nama token lama, ganti nilainya saja | Paling cepat | Nama tidak cocok dengan design-system; warna hardcode (`text-blue-200`, `slate-*`) tetap tersebar |

## 5. Keputusan desain
### 5.1 Token
- Warna dari `colors.md` / `theme.css`, termasuk set `.dark`. Tambahan `success` (#28734D) dan `destructive` (#B42318).
- Warna brand tambahan sebagai utilitas: `forest` #244C3D, `deep` #18382E, `sage` #8EAD96.
- Radius: `--radius` 0.625rem → `rounded-sm/md/lg/xl` mengikuti rumus `theme.css`. Tidak ada `rounded-full` kecuali swatch warna dan avatar.
- Bayangan: hanya satu tingkat halus untuk popover/dropdown. Kartu memakai border, bukan bayangan.
- Spasi: skala 4/8 bawaan Tailwind. Kontainer `max-w-7xl` + gutter `px-4 sm:px-6 lg:px-8`.
- Motion: durasi 150 ms (hover/state) dan 200 ms (dropdown/drawer); hanya `opacity`/`transform`; semua mati di `prefers-reduced-motion`. Efek `data-reveal` dihapus.

### 5.2 Tipografi
- Archivo (judul, 600–800) + Manrope (UI dan teks, 400–700), dimuat satu kali di `app.css` dengan `display=swap`. Pemuatan Figtree di layout dan Geist dihapus.
- `font-heading` hanya untuk h1–h3 dan momen kampanye. Uppercase besar (`clamp`) hanya di hero, banner kampanye, dan About.
- Harga memakai `tabular-nums`. Teks badan minimal 16 px di HP.

### 5.3 Komponen Blade (`resources/views/components/`)
Disesuaikan atau dibuat; semua memakai token semantik:
- `x-button`: varian `default|secondary|outline|ghost|destructive`, ukuran `sm|default|lg|icon`. Tinggi min. 44 px, `focus-visible` ring, state disabled. Menggantikan `primary-button`, `secondary-button`, `danger-button` (komponen lama jadi alias tipis agar view Breeze tetap jalan).
- `x-badge`: `new|sale|soldout|neutral`, maksimal satu per kartu.
- `x-input`, `x-select`, `x-textarea`, `x-input-label`, `x-input-error`: tinggi, border, dan ring seragam. Error terhubung `aria-describedby`.
- `x-product-card`:
  - gambar rasio **4:5** `object-cover`
  - nama, nama toko, harga (+ harga coret bila `compare_at_price`)
  - rating rata-rata bila ada (menutup **I-30**)
  - maks. 4 swatch warna
  - satu badge
  - tanpa efek naik/zoom; hover hanya garis bawah nama
  - tombol WhatsApp lama dihapus dari kartu
- `x-empty-state`, `x-price`, `x-rating`, `x-swatch`, `x-section-heading` (baru, kecil).
- `x-icon`: sekumpulan kecil SVG inline (Lucide, stroke 1.5) untuk cart, search, user, heart, menu, close, chevron, sun/moon. Tanpa emoji.

### 5.4 Layout dan halaman
- **Header publik:**
  - wordmark URBANRA
  - nav: Shop, Sneakers, Hoodies, About
  - ikon search, wishlist, akun, keranjang (dengan jumlah item)
  - toggle tema dan bahasa
  - HP: drawer Alpine dengan fokus terkunci dan tombol tutup
  - Filter katalog hanya menerima **satu** kategori, jadi (keputusan Claude) "Sneakers" menuju `?category=sneakers` dan "Hoodies" menuju `?category=hoodie`. Casual Shoes, Zip Hoodie, dan Crewneck dijangkau lewat filter kategori di katalog. Filter multi-kategori adalah perubahan logika, dicatat sebagai issue bila dibutuhkan.
- **Footer:** panel `deep` dengan link toko, bantuan, dan bahasa.
- **Home** (urutan dari `layout.md`, disesuaikan data yang ada):
  1. Hero A
  2. Dua entri kategori Sneakers / Hoodies (blok gambar produk terbaru kategori itu + label)
  3. New Arrivals (8 produk terbaru)
  4. Banner kampanye kedua (crop berbeda dari `hoodie.jpg`, teks di panel solid)
  5. Best Sellers (berdasarkan jumlah terjual dari `order_items`; fallback ke rating/terbaru bila kosong)
  6. Cerita brand singkat + ajakan buka toko (seller)
  7. Footer
- **Katalog:**
  - judul, jumlah produk, sort
  - filter di sidebar desktop dan drawer di HP (dengan tombol "Hapus filter")
  - grid 2/3/4 kolom
  - empty state yang berguna
- **Detail produk:**
  - dua kolom: galeri (gambar utama + thumbnail berlabel) dan panel beli
  - panel beli: nama, harga, pemilih warna lalu ukuran (tersedia / habis tidak hanya dibedakan warna), stok, jumlah, Add to Bag, wishlist
  - size guide dalam disclosure
  - material/deskripsi
  - info toko
  - ulasan
- **Keranjang, checkout:** tenang, judul ukuran normal; `OrderSummary` berisi subtotal, ongkir, diskon, total, dan terlihat di samping (desktop) atau di bawah (HP).
- **Akun customer** (pesanan, alamat, wishlist, ulasan) dan **auth** (login, register, lupa/reset password, verifikasi): layout tenang, form satu kolom.
- **About:** ditulis ulang sebagai cerita URBANRA (marketplace kurasi sepatu & hoodie dari brand/seller lokal), tanpa klaim yang tidak didukung data.
- **Seller/admin:** token, tombol, form, tabel, dan kartu angka yang sama. Tanpa hero/foto. Grafik penjualan harian menjadi grafik batang SVG sederhana dengan tabel sebagai alternatif aksesibel (menutup **I-33** bagian grafik).

### 5.5 Foto
- `hoodie.jpg` diolah sekali dengan GD (WebP terdukung) menjadi `public/images/campaign/hoodie-{800,1200,1600}.webp` + fallback JPEG 1200. Hero memakai `<picture>` + `srcset`/`sizes`, `width`/`height` eksplisit, `fetchpriority="high"`, tanpa lazy.
- Banner kedua memakai crop yang sama dengan `object-position` berbeda.
- Gambar produk: `loading="lazy"`, rasio tetap, `alt` = judul produk.
- Gambar lama kampus di `public/images/products` (brownies, Arduino) tidak dipakai seeder sepatu; tidak dihapus di fase ini.

### 5.6 Copy dan bahasa
- `lang/id/public.php` dan `lang/en/public.php` ditulis ulang tanpa tema kampus (menutup **I-08**), dengan nada singkat dan percaya diri.
- Label belanja konsisten: ID "Tambah ke tas", EN "Add to Bag".
- Halaman publik + auth + customer memakai `__()` di kedua bahasa (keputusan Claude: halaman yang dilihat pembeli harus bisa dwibahasa).
- Seller/admin tetap bahasa Indonesia saja.
- Meta `<title>`/description diperbarui ke URBANRA.

### 5.7 Di luar tampilan tapi masuk fase ini
- **I-21** Popup `snap.js`: **tidak** dikerjakan sekarang (butuh `MIDTRANS_CLIENT_KEY` untuk diuji); tetap mode redirect. Dicatat ulang di issue.

## 6. Diserahkan ke pelaksana
- Copy final per kalimat (mengikuti nada di atas).
- Pemilihan ikon persis dan crop banner kedua.
- Urutan pengerjaan dan pemecahan commit.
- Penamaan kelas utilitas tambahan selama memakai token.

## 7. Risiko
- 84 view memakai kelas warna lama: mengganti token bisa membuat halaman yang terlewat terlihat rusak. Mitigasi: kelas lama (`ink`, `page`, `surface`, `muted`, `primary`) dialiaskan ke token baru selama transisi, lalu dicari sisa `slate-`/`blue-` lewat grep di akhir.
- Tes feature yang mencari teks (`assertSee`) bisa gagal saat copy diganti. Disesuaikan bersama copy, dan maksud tesnya tidak boleh dilemahkan.

## 8. Daftar periksa penerimaan (dari ui-ux-pro-max + design-system)
- [ ] Kontras teks ≥ 4.5:1 (besar ≥ 3:1) di terang dan gelap; dicek dengan skrip rasio kontras untuk setiap pasangan token.
- [ ] Fokus keyboard terlihat di semua kontrol. Ada skip link ke konten utama. Drawer HP mengunci fokus dan bisa ditutup dengan Esc.
- [ ] Target sentuh ≥ 44 px untuk kontrol utama, jarak ≥ 8 px.
- [ ] Tidak ada emoji sebagai ikon. Ikon dekoratif `aria-hidden`, tombol ikon punya `aria-label`.
- [ ] Label form terlihat, error di dekat field, input tetap terisi setelah error.
- [ ] Status tidak hanya dibedakan warna (ukuran habis, status pesanan, error/sukses).
- [ ] `prefers-reduced-motion` dihormati. Tidak ada animasi dekoratif.
- [ ] Tidak ada scroll horizontal di 375 px. Grid, filter, galeri, form, dan keranjang dicek di 375/768/1024/1440.
- [ ] Gambar punya rasio/ukuran tetap (tanpa layout shift). Hero WebP responsif.
- [ ] Tidak ada sisa copy atau warna kampus (grep `kampus|mahasiswa|Polmed|HMPS|blue-|bg-hero-glow`).
- [ ] `npm run build` sukses, `php artisan test` hijau, Pint bersih.
