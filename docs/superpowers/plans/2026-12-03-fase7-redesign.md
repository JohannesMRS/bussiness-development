# Fase 7 — Redesign URBANRA Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [x]`) syntax for tracking.

**Goal:** Mengganti seluruh tampilan katalog kampus dengan identitas URBANRA (*Modern Fashion Editorial × Minimalist Streetwear*) tanpa mengubah logika bisnis.

**Architecture:**
- Token warna, radius, dan font sebagai CSS variable (channel RGB) di `resources/css/app.css`, dipetakan ke nama semantik shadcn di `tailwind.config.js` (Tailwind v3).
- UI dibangun dari komponen Blade anonim `x-*` yang memakai token tersebut. Halaman publik, auth, dan customer dirakit ulang dari komponen itu dengan copy ID/EN lewat `__()`. Dashboard seller/admin hanya diganti tokennya.
- Logika baru terbatas pada query baca-saja untuk tampilan (best sellers, rating, swatch) dan satu command pengolah foto.

**Tech Stack:** Laravel 13, Blade, Alpine 3, Tailwind 3.4 + `@tailwindcss/forms`, Vite 8, PHP GD (WebP), PHPUnit 12.

**Spec:** [`docs/superpowers/specs/2026-12-03-fase7-redesign-design.md`](../specs/2026-12-03-fase7-redesign-design.md); acuan visual [`docs/design-system/`](../../design-system/); daftar periksa ui-ux-pro-max (`/mnt/data/Polmed/mobiledev/sisdik/.claude/skills/ui-ux-pro-max/SKILL.md`, bagian Quick Reference §1–§8).

## Global Constraints
- Token dari `docs/design-system/theme.css`:
  - **Terang:** background `#F5F4EF`, foreground `#202522`, card `#FFFFFF`, primary `#244C3D` / primary-foreground `#FFFFFF`, secondary `#E8EEE8` / `#18382E`, muted `#EFF0EB` / muted-foreground `#747B76`, accent `#E4ECE5` / `#18382E`, destructive `#B42318`, border `#E4E7E2`, input `#D7DDD7`, ring `#557C67`
  - **Gelap:** background `#17251F`, foreground `#F5F4EF`, card `#20352B`, primary `#A9C4AE` / `#18382E`, secondary `#2C4337`, muted `#263A30` / muted-foreground `#B2BDB4`, accent `#30483A`, destructive `#E06B61`, border/input `#3A5044`, ring `#A9C4AE`
  - **Brand:** forest `#244C3D`, deep `#18382E`, sage `#8EAD96`; success `#28734D`
- Radius dasar `0.625rem`. sm = ×0.6, md = ×0.8, lg = ×1, xl = ×1.4. `rounded-full` hanya untuk swatch dan avatar.
- Font: Archivo 600/700/800 (judul) + Manrope 400/500/600/700 (UI), Google Fonts `display=swap`, dimuat **sekali** di `app.css`.
- Motion: 150 ms state, 200 ms drawer/dropdown; hanya `opacity`/`transform`; nonaktif di `prefers-reduced-motion`.
- Dilarang: gradien dekoratif, efek kaca, `hover:-translate-y`, `group-hover:scale`, bayangan tebal, emoji sebagai ikon, uppercase raksasa di form/keranjang/checkout, teks langsung di atas foto.
- Kontrol interaktif utama tinggi minimal 44 px (`min-h-11`), `focus-visible:ring-2 ring-ring ring-offset-2`.
- Teks belanja: ID "Tambah ke tas" / EN "Add to Bag"; ID "Belanja sekarang" / EN "Shop Now".
- Wordmark teks `URBANRA`; tidak ada sisa "Bussiness Development", "HMPS", "kampus", "mahasiswa", "Polmed".
- Tidak ada paket Composer/npm baru. **daisyUI dihapus** dari `package.json` dan `tailwind.config.js`.
- Kolom `bussiness_*` tidak diganti nama. Tidak ada migration.
- Seller/admin tetap bahasa Indonesia. Publik, auth, dan customer memakai `__()` dengan file `lang/{id,en}/public.php` dan `lang/{id,en}/shop.php`.
- Aturan proyek:
  - Setelah tiap task, perbarui `docs/progress.md`, `docs/error.md`, `docs/issue.md`, dan `docs/phase/phase-7-redesign.md`.
  - Commit **hanya bila user meminta**.
  - Berhenti di akhir fase untuk dicek user.
- Verifikasi tiap task: `php artisan test --compact`, `vendor/bin/pint --dirty --format agent`, `npm run build`.

## Review Focus
1. **Produk tanpa foto** di kartu 4:5, blok kategori home, dan galeri detail. Harus tampil placeholder (`ProductImage::urlFor(null)`) dengan rasio tetap, bukan gambar rusak atau kotak kolaps. (Task 4, Task 6)
2. **Kategori `sneakers`/`hoodie` diganti nama atau dihapus admin.** Link nav dan blok kategori home tidak boleh 404 atau error; jatuh ke `/katalog` tanpa filter. (Task 5)
3. **Judul produk atau nama toko sangat panjang di 375 px.** Teks membungkus (`break-words`/`min-w-0`), tanpa scroll horizontal. (Task 4)
4. **Kontras token di tema gelap.** Pasangan teks/latar harus ≥ 4.5:1 juga di `.dark`, bukan hanya di terang. (Task 1)
5. **Badge jumlah keranjang.** Tamu dengan keranjang session dan user login sama-sama melihat jumlah yang benar; jumlah 0 tidak menampilkan badge. (Task 5)

---

### Task 1: Token, font, Tailwind config, lepas daisyUI

**Files:**
- Modify: `resources/css/app.css` (ganti seluruh blok `:root`/`.dark`, `@layer base`, komponen lama `.dashboard-card`, `.form-control`, `.page-container`)
- Modify: `tailwind.config.js`
- Modify: `package.json` (hapus `daisyui`, lalu `npm install`)
- Modify: `resources/js/app.js` (hapus efek `data-reveal`)
- Modify: `resources/views/layouts/public.blade.php:19-20`, `layouts/app.blade.php`, `layouts/guest.blade.php` (hapus link font bunny/Figtree)
- Test: `tests/Unit/DesignTokenContrastTest.php`

**Interfaces:**
- Produces: kelas Tailwind
  - `bg-background`, `text-foreground`, `bg-card`, `text-card-foreground`, `bg-primary`, `text-primary-foreground`, `bg-secondary`, `text-secondary-foreground`, `bg-muted`, `text-muted-foreground`, `bg-accent`, `text-accent-foreground`, `bg-destructive`, `text-destructive-foreground`
  - `border-border`, `border-input`, `ring-ring`
  - `bg-forest`, `bg-deep`, `bg-sage`, `text-success`
  - `font-heading`, `font-sans`; `rounded-sm|md|lg|xl` dari `--radius`
- Produces: alias transisi (dihapus di Task 12)
  - `ink` → foreground, `page` → background, `surface` → card, `muted` → muted-foreground (sebagai warna teks)
  - `.dashboard-card`, `.form-control`, `.page-container` tetap ada, dengan isi memakai token baru
- Produces: variable CSS berformat `--background: 245 244 239;` (channel RGB tanpa koma), dipakai `rgb(var(--x) / <alpha-value>)`

- [x] **Step 1: Tulis tes kontras yang gagal**

`tests/Unit/DesignTokenContrastTest.php` membaca `resources/css/app.css`, mengambil blok `:root` dan `.dark`, mengubah channel RGB menjadi luminans relatif (rumus WCAG 2.x), lalu menguji:

```php
public static function pairs(): array
{
    return [
        ['foreground', 'background'], ['foreground', 'card'], ['muted-foreground', 'background'],
        ['muted-foreground', 'card'], ['primary-foreground', 'primary'], ['secondary-foreground', 'secondary'],
        ['accent-foreground', 'accent'], ['destructive-foreground', 'destructive'],
    ];
}

#[DataProvider('pairs')]
public function test_text_pairs_meet_aa_in_both_themes(string $fg, string $bg): void
{
    foreach (['root', 'dark'] as $theme) {
        $this->assertGreaterThanOrEqual(4.5, $this->ratio($theme, $fg, $bg), "$theme: $fg on $bg");
    }
}

public function test_white_text_on_deep_green_meets_aa(): void // hero & footer panel
{
    $this->assertGreaterThanOrEqual(4.5, $this->ratioHex('#FFFFFF', '#18382E'));
}
```

- [x] **Step 2: Jalankan, pastikan gagal**

Run: `php artisan test --compact tests/Unit/DesignTokenContrastTest.php`
Expected: FAIL (token `--foreground` belum ada).

- [x] **Step 3: Tulis token di `app.css` dan peta di `tailwind.config.js`**

- `@import` Google Fonts Archivo + Manrope di baris pertama.
- `--radius: 0.625rem`.
- `@layer base`:
  - `body { @apply bg-background text-foreground font-sans }`
  - `h1,h2,h3 { @apply font-heading }`
  - `:focus-visible` ring
  - `@media (prefers-reduced-motion: reduce) { *,*::before,*::after { animation-duration:.01ms !important; transition-duration:.01ms !important; scroll-behavior:auto !important } }`
- Hapus `backgroundImage.hero-glow`, `boxShadow.soft/card`, plugin dan opsi `daisyui`. Tambah `boxShadow.popover: '0 8px 24px -12px rgb(32 37 34 / .25)'`.
- **Dua token design-system gagal AA** (sudah dihitung):
  - `muted-foreground` terang `#747B76` di atas `#F5F4EF` = **3,94:1** (di atas putih 4,34:1). Gelapkan seminimal mungkin sampai lulus di kedua latar (mulai dari `#646B66`).
  - `destructive` gelap `#E06B61` dengan teks putih = **3,26:1**. Ganti `destructive-foreground` gelap dengan `#18382E` atau gelapkan `destructive` sampai lulus.
  - Catat kedua penyimpangan di `docs/design-system/colors.md` (aturan `claude-instructions.md`: "Update this documentation when an approved design decision changes"). Nilai akhir harus dibuktikan oleh tes.
- Hapus logika `data-reveal` (IntersectionObserver) di `resources/js/app.js` dan atribut `data-reveal` di view; pertahankan logika toggle tema.

- [x] **Step 4: Jalankan tes dan build**

Run: `php artisan test --compact tests/Unit/DesignTokenContrastTest.php && npm install && npm run build`
Expected: PASS; build sukses tanpa peringatan daisyUI.

- [x] **Step 5: Seluruh suite + catat**

Run: `php artisan test --compact` (harus tetap 175+ lulus), lalu catat di docs.

---

### Task 2: Foto kampanye responsif

**Files:**
- Create: `app/Console/Commands/BuildCampaignImages.php`
- Create (output, ikut repo): `public/images/campaign/hoodie-800.webp`, `-1200.webp`, `-1600.webp`, `hoodie-1200.jpg`
- Test: `tests/Feature/BuildCampaignImagesTest.php`

**Interfaces:**
- Produces: command `media:campaign {source=public/images/hoodie.jpg} {--name=hoodie}` dengan atribut `#[Signature]`/`#[Description]` (pola command yang ada). Menulis ke `public/images/campaign/{name}-{w}.webp` untuk w ∈ [800, 1200, 1600] dan `{name}-1200.jpg`. Kualitas WebP 78, JPEG 80. Rasio dijaga; tidak memperbesar bila sumber lebih kecil.
- Produces: path publik `images/campaign/hoodie-{800|1200|1600}.webp` dan `images/campaign/hoodie-1200.jpg` (dipakai Task 6).

- [x] **Step 1: Tes gagal.** `test_it_writes_webp_variants_at_each_width_keeping_ratio`: buat JPEG 2000×3000 dengan `imagecreatetruecolor` di direktori sementara, jalankan command dengan `--name=test` ke direktori output yang dioverride lewat `config(['marketplace.campaign_image_dir' => $tmp])` (tambah key itu, default `public_path('images/campaign')`). Assert:
  - ada 3 file webp + 1 jpg
  - `getimagesize` lebar = 800/1200/1600, tinggi = 1200/1800/2400

  `test_it_does_not_upscale_small_sources`: sumber 900×1350 menghasilkan lebar 800 dan 900 (bukan 1200/1600), dan output tidak terduplikasi.
- [x] **Step 2: Jalankan, pastikan FAIL** (command tidak ada).
- [x] **Step 3: Implementasi** dengan `imagecreatefromjpeg`, `imagescale`, `imagewebp`, `imagejpeg`. Gagal (bukan JPEG / GD tanpa WebP) → `self::FAILURE` dengan pesan jelas.
- [x] **Step 4: Tes PASS**, lalu jalankan `php artisan media:campaign`. Total ukuran ketiga webp harus < 600 KB (`du -ch public/images/campaign/*.webp`).
- [x] **Step 5: Catat di docs**, dan tambahkan issue lisensi foto `hoodie.jpg` (belum dikonfirmasi).

---

### Task 3: Komponen dasar UI

**Files:**
- Modify: `resources/views/components/{button,badge,empty-state,input-label,input-error,text-input,primary-button,secondary-button,danger-button,nav-link,responsive-nav-link,dropdown,dropdown-link,modal,theme-toggle,application-logo}.blade.php`
- Create: `resources/views/components/{select,textarea,icon,price,rating,swatch,section-heading}.blade.php`
- Test: `tests/Feature/Components/UiComponentsTest.php` (pakai `$this->blade(...)`)

**Interfaces:**
- `<x-button variant="default|secondary|outline|ghost|destructive" size="sm|default|lg|icon" :href="?string" type="submit">`: memakai `<a>` bila `href`, selain itu `<button>`. Tinggi: sm `min-h-9`, default `min-h-11`, lg `min-h-12`, icon `h-11 w-11`. `size="icon"` **wajib** `aria-label` (dokumentasikan di `@props`). Atribut `disabled` → `opacity-50 cursor-not-allowed`.
- `primary-button` = `<x-button>`; `secondary-button` = `variant="outline"`; `danger-button` = `variant="destructive"` (alias tipis untuk view Breeze).
- `<x-badge variant="new|sale|soldout|neutral">`
- `<x-text-input>`, `<x-select>`, `<x-textarea>`: `min-h-11 rounded-md border-input bg-card focus-visible:ring-ring`. Prop `:invalid="bool"` menambah `aria-invalid="true"` + `border-destructive`.
- `<x-input-error :messages :id>`: `id` dipakai field untuk `aria-describedby`; `role="alert"`.
- `<x-icon name="cart|search|user|heart|menu|close|chevron-down|chevron-right|sun|moon|star|check|arrow-right|filter" class>`: SVG Lucide stroke 1.5, `aria-hidden="true"`. Nama tak dikenal → exception (`InvalidArgumentException`) agar salah ketik ketahuan di tes.
- `<x-price :amount="int" :compare="?int">`: `Rp 1.234.000` dengan `tabular-nums`; bila `compare > amount`, harga coret dalam `<s>` + `<span class="sr-only">{{ __('public.product.was') }}</span>`.
- `<x-rating :average="?float" :count="int">`: render kosong bila `count === 0`. Teks terlihat "4,5" + ikon bintang + `(12)`, plus `aria-label` = `__('public.product.rating_label', ['avg'=>…, 'count'=>…])`.
- `<x-swatch :hex="?string" :label="string" :selected="bool">`: lingkaran 20 px dengan `border-border`, nama warna di `title` dan `sr-only`.
- `<x-section-heading :title :eyebrow="?string" :href="?string" :link-label="?string">`
- `<x-empty-state :title :description>` + slot `action`.

- [x] **Step 1: Tes gagal**:
  - `test_button_renders_link_or_button_with_min_height` (`href` → `<a`, tanpa → `<button`, ada `min-h-11`)
  - `test_icon_button_keeps_aria_label`
  - `test_unknown_icon_throws`
  - `test_price_shows_compare_price_only_when_higher` (`Rp 399.000`, `<s>`, `Rp 459.000`; compare lebih kecil → tanpa `<s>`)
  - `test_rating_renders_nothing_without_reviews`
  - `test_input_error_has_alert_role_and_id`
- [x] **Step 2: FAIL.**
- [x] **Step 3: Implementasi** sesuai Interfaces. Hapus semua `rounded-full`, `rounded-3xl`, `shadow-soft`, dan `shadow-card` di komponen ini.
- [x] **Step 4: PASS** + seluruh suite + `npm run build`.
- [x] **Step 5: Catat docs.**

---

### Task 4: Data dan tampilan kartu produk

**Files:**
- Modify: `app/Http/Controllers/CatalogController.php` (`CARD_RELATIONS` dan query kartu)
- Modify: `app/Models/Product.php` (tambah `cardSwatches()`)
- Modify: `resources/views/components/product-card.blade.php`
- Modify: `lang/{id,en}/public.php` (key `product.was`, `product.rating_label`, `product.more_colors`)
- Test: `tests/Feature/ProductCardTest.php`

**Interfaces:**
- `Product::scopeWithCardData(Builder $q): Builder` memuat `seller`, `category`, `brand`, `images`, `activeVariants:id,product_id,color,color_hex,stock,is_active`, `withAvg(['reviews as rating_avg' => fn ($r) => $r->visible()], 'rating')`, dan `withCount(['reviews as rating_count' => fn ($r) => $r->visible()])`. Semua query kartu di `CatalogController` (`home`, `index`, produk terkait di `show`) dan `SellerController` publik memakai scope ini, menggantikan `with(self::CARD_RELATIONS)`.
- `Product::cardSwatches(int $limit = 4): Collection<int, array{label: string, hex: ?string}>`: warna unik dari `activeVariants` (urut kemunculan).
- `x-product-card`:
  - `aspect-[4/5]` `object-cover`, `width=800 height=1000`, `loading="lazy"`, `alt` = judul
  - badge maks satu, prioritas: `soldout` bila `totalStock() === 0`, lalu `sale` bila `isOnSale()`, lalu `new` bila dibuat ≤ 14 hari
  - nama toko (`bussiness_name ?: name`), judul (`break-words`), `x-price`, `x-rating`, swatch + teks `+N`
  - tanpa tombol WhatsApp, tanpa hover translate/scale

- [x] **Step 1: Tes gagal**:
  - `test_card_shows_compare_price_rating_and_up_to_four_swatches`: produk dengan 6 warna, compare_at 459000, 2 ulasan terlihat (4 dan 5) + 1 tersembunyi (1). Halaman katalog → `4,5`, `(2)`, `+2`, `<s>`.
  - `test_hidden_reviews_do_not_affect_card_rating`
  - `test_sold_out_badge_wins_over_sale`
  - `test_product_without_images_uses_placeholder` (src berisi path placeholder dari `ProductImage::urlFor(null)`)
  - `test_card_query_count_is_constant`: `DB::enableQueryLog`; 3 vs 12 produk menghasilkan jumlah query yang sama di `catalog.index`
- [x] **Step 2: FAIL.**
- [x] **Step 3: Implementasi.**
- [x] **Step 4: PASS**; `CatalogFilterTest` dan `PublicCatalogVisibilityTest` tetap hijau.
- [x] **Step 5: Catat docs**, tandai I-30 selesai.

---

### Task 5: Layout publik — header, drawer HP, footer

**Files:**
- Modify: `resources/views/layouts/public.blade.php`
- Create: `resources/views/partials/site-header.blade.php`, `partials/site-footer.blade.php`
- Create: `app/View/Composers/StorefrontComposer.php`; daftarkan di `AppServiceProvider::boot()` untuk `layouts.public`
- Modify: `lang/{id,en}/public.php` (`brand`, `nav`, `footer`)
- Test: `tests/Feature/StorefrontLayoutTest.php`

**Interfaces:**
- `StorefrontComposer` mengirim:
  - `$cartCount` (int, via `CartService::count(auth()->user())`)
  - `$navCategories`: array berkunci `sneakers`/`hoodies` → URL. Isinya `route('catalog.index', ['category' => $slug])` bila kategori slug `sneakers`/`hoodie` ada, selain itu `route('catalog.index')`. Satu query `Category::whereIn('slug', [...])->pluck('slug')`, di-cache per request.
- Header:
  - skip link `#main` (sr-only, tampil saat fokus)
  - wordmark `URBANRA` (link home)
  - nav Shop, Sneakers, Hoodies, About
  - search (form GET ke `catalog.index`, `name="q"`)
  - wishlist (customer), akun / Masuk, keranjang + badge jumlah (disembunyikan bila 0, `aria-label` "Keranjang, 3 item"), toggle tema, toggle bahasa
  - HP: tombol menu `size="icon"` membuka drawer Alpine (`x-trap` tidak tersedia tanpa plugin; kunci fokus manual dengan `@keydown.tab`), ditutup dengan Esc atau tombol close, `aria-expanded` di tombol
- `<main id="main">`.
- Footer `bg-deep text-white`: kolom Belanja / Bantuan / URBANRA, bahasa, ©.
- `<title>`: `{halaman} — URBANRA`; meta description dari `__('public.brand.description')`.

- [x] **Step 1: Tes gagal**:
  - `test_header_has_skip_link_wordmark_and_category_links` (`href="#main"`, `URBANRA`, `category=sneakers`, `category=hoodie`)
  - `test_category_links_fall_back_when_slugs_are_missing` (hapus kategori → link `/katalog` tanpa query, status 200)
  - `test_cart_badge_counts_guest_and_customer_items` (tamu tambah 2 item → `aria-label` memuat 2; keranjang kosong → tidak ada badge)
  - `test_no_campus_branding_left_on_public_pages` (home, katalog, about, login: `assertDontSee` untuk `HMPS`, `Bussiness Development`, `kampus`, `mahasiswa`, `Polmed`)
- [x] **Step 2: FAIL.**
- [x] **Step 3: Implementasi.**
- [x] **Step 4: PASS** + suite + build.
- [x] **Step 5: Catat docs.**

---

### Task 6: Home

**Files:**
- Modify: `app/Http/Controllers/CatalogController.php::home()`
- Create: `app/Services/Catalog/BestSellers.php`
- Rewrite: `resources/views/public/home.blade.php`
- Create: `resources/views/partials/home/{hero,category-entries,campaign-banner,brand-story}.blade.php`
- Modify: `lang/{id,en}/public.php` (`home.*` ditulis ulang)
- Test: `tests/Feature/HomePageTest.php`

**Interfaces:**
- Consumes: `Product::scopeWithCardData` (Task 4), `x-section-heading`, `x-button`, `x-product-card`, path gambar Task 2, `$navCategories` (Task 5).
- `BestSellers::get(int $limit = 8): Collection<int, Product>`: produk `publiclyVisible()->withCardData()` diurutkan menurut `SUM(order_items.quantity)` dari order berstatus `SalesReport::SOLD` (subquery `withSum`/`addSelect`, satu query). Bila hasilnya < 4 produk, sisanya diisi produk terbaru yang belum ada (tanpa duplikat).
- `home()` mengirim `$newProducts` (8 terbaru), `$bestSellers`, `$categoryEntries`: list `{label, url, image}` untuk Sneakers dan Hoodies (gambar = cover produk terbaru kategori itu, `null` → placeholder). `$featuredProducts`, `$adminWhatsappUrl`, `$isDemoContact` dihapus bila view tidak lagi memakainya.
- Hero (opsi A):
  - `grid lg:grid-cols-[1fr_1fr]`
  - kiri: `bg-deep text-white`, eyebrow `NEW DROP`, judul `font-heading uppercase text-[clamp(3rem,8vw,7rem)] leading-[.9]`, copy ≤ 2 kalimat, `x-button size="lg"` ke katalog, `x-button variant="outline"` ke About (kontras di atas deep)
  - kanan: `<picture>` dengan `<source type="image/webp" srcset="…800w, …1200w, …1600w" sizes="(min-width:1024px) 50vw, 100vw">` + `<img src="hoodie-1200.jpg" width="1200" height="1800" fetchpriority="high" alt="{{ __('public.home.hero_alt') }}" class="h-full w-full object-cover object-[60%_30%]">`
  - HP: foto di atas (`order-first`, `aspect-[4/5]`), panel di bawah
- Urutan section: hero → category entries (2 blok gambar 4:5 + label) → New Arrivals → campaign banner (foto yang sama, `object-[50%_15%]`, teks di panel `bg-forest` di samping) → Best Sellers → brand story + ajakan buka toko (link `about`) → footer.

- [x] **Step 1: Tes gagal**:
  - `test_best_sellers_rank_by_sold_quantity_excluding_cancelled` (A terjual 5 dalam order `completed`, B terjual 2 dalam `paid`, C 9 dalam `cancelled` → urutan A, B, lalu isian terbaru; C tidak berada di depan karena jumlahnya)
  - `test_best_sellers_fill_with_newest_without_duplicates`
  - `test_home_renders_hero_picture_with_webp_srcset_and_alt` (`image/webp`, `hoodie-1600.webp 1600w`, `fetchpriority="high"`)
  - `test_home_category_entry_without_products_uses_placeholder`
- [x] **Step 2: FAIL.**
- [x] **Step 3: Implementasi.**
- [x] **Step 4: PASS** + suite + build.
- [x] **Step 5: Catat docs.**

---

### Task 7: Copy ID/EN dan halaman About

**Files:**
- Rewrite: `lang/id/public.php`, `lang/en/public.php` (key lama yang masih dipakai tetap ada; key yang tak terpakai dihapus)
- Rewrite: `resources/views/public/about.blade.php`
- Modify: `resources/views/public/sellers/{index,show}.blade.php`, `errors/404.blade.php`, `components/seller-card.blade.php`
- Test: `tests/Feature/LocaleCopyTest.php`; perluas `PublicLocaleTest`

**Interfaces:**
- Nada copy: singkat, percaya diri, tanpa klaim tak berdasar ("terlaris di Indonesia" dll. dilarang).
- About: cerita URBANRA sebagai marketplace kurasi sepatu & hoodie dari seller lokal; cara kerja untuk pembeli (bayar aman lewat Midtrans, ongkir dihitung otomatis, dana diteruskan ke seller setelah pesanan selesai); ajakan jadi seller. Foto: crop `hoodie` ketiga (`object-[50%_60%]`).

- [x] **Step 1: Tes gagal**:
  - `test_id_and_en_public_lang_files_have_identical_keys` (`Arr::dot` kedua file: daftar key sama)
  - `test_lang_and_public_views_have_no_campus_terms` (regex `/kampus|mahasiswa|polmed|hmps|bussiness development/i` atas `lang/*/*.php` dan `resources/views/{public,layouts,components,partials,auth,customer}/**`. Atribut `bussiness_` dikecualikan dengan mencocokkan `bussiness development`, bukan `bussiness`)
  - `test_english_locale_shows_english_copy` (session `locale=en` → home berisi `Shop Now`; detail produk berisi `Add to Bag`)
- [x] **Step 2: FAIL.**
- [x] **Step 3: Tulis ulang copy dan About.**
- [x] **Step 4: PASS** + suite. Tes lama yang mencari copy lama: perbarui teksnya, maksud asersi tetap sama.
- [x] **Step 5: Catat docs**, tandai I-08 selesai.

---

### Task 8: Katalog (index)

**Files:**
- Rewrite: `resources/views/public/catalog/index.blade.php`
- Create: `resources/views/partials/catalog/filters.blade.php` (dipakai sidebar dan drawer)
- Modify: `lang/{id,en}/public.php` (`catalog.*`)
- Test: perluas `tests/Feature/CatalogFilterTest.php`

**Interfaces:**
- Layout:
  - judul kategori aktif (atau "Semua produk"), jumlah `trans_choice('public.catalog.count', $products->total())`, sort `<x-select>` (auto-submit dengan Alpine + tombol submit di `<noscript>`)
  - filter: sidebar `lg:` dan drawer di HP (tombol "Filter (n aktif)")
  - grid `grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-x-4 gap-y-8`
  - paginasi
- Filter (nama field tidak berubah: `q, category, brand, gender, size, color, min_price, max_price, sort`): fieldset + legend, ukuran sebagai checkbox-chip dengan teks (bukan hanya warna), warna dengan `x-swatch` + label. Link "Hapus semua filter" ke `catalog.index` hanya muncul bila ada filter aktif.
- Empty state: judul + saran + tombol hapus filter.

- [x] **Step 1: Tes gagal**:
  - `test_catalog_shows_product_count_and_clear_link_only_when_filtered`
  - `test_empty_result_offers_clear_filters`
- [x] **Step 2: FAIL.**
- [x] **Step 3: Implementasi.**
- [x] **Step 4: PASS**; seluruh `CatalogFilterTest` lama tetap hijau.
- [x] **Step 5: Catat docs.**

---

### Task 9: Detail produk

**Files:**
- Rewrite: `resources/views/public/catalog/show.blade.php`
- Create: `resources/views/partials/product/{gallery,purchase-panel,reviews}.blade.php`
- Modify: `lang/{id,en}/public.php` (`product.*`)
- Test: perluas `CatalogFilterTest::…show…` / buat `tests/Feature/ProductDetailPageTest.php`

**Interfaces:**
- Consumes: data `show()` yang ada (`activeVariants`, `resolvedSizeChart()`, `$reviews`, `$rating`); form tambah keranjang yang ada (route dan field tetap: `product_variant_id`, `quantity`).
- Galeri:
  - gambar utama `aspect-[4/5]`
  - thumbnail berupa `<button aria-label="{{ __('public.product.show_image', ['n' => $i]) }}" aria-pressed>` (Alpine, tanpa library)
- Panel beli:
  - brand, judul `h1` (ukuran H1, bukan display), `x-price`, `x-rating`
  - warna (radio `x-swatch` + label), ukuran (radio chip; ukuran habis dicoret, `disabled`, dan berteks "habis"), stok "sisa N" bila ≤ 3
  - jumlah (− / input / +, min 1, max stok), `x-button size="lg"` "Tambah ke tas"
  - tombol wishlist (ikon + teks)
  - `<details>` size guide (tabel dari `resolvedSizeChart()`), `<details>` material & deskripsi, kartu toko
- Pemilihan varian memakai radio native (bisa tanpa JS). Alpine hanya menyinkronkan `product_variant_id` dan stok.

- [x] **Step 1: Tes gagal**:
  - `test_sold_out_size_is_disabled_and_labelled_not_only_by_color` (`disabled` + teks `habis` pada varian stok 0)
  - `test_gallery_thumbnails_have_accessible_labels`
  - `test_size_guide_is_rendered_from_category_chart`
  - `test_add_to_bag_posts_variant_and_quantity` (POST dari form yang dirender tetap menambah item; pakai `CartTest` sebagai pola)
- [x] **Step 2: FAIL.**
- [x] **Step 3: Implementasi.**
- [x] **Step 4: PASS**; asersi lama `42 · Hitam`, `sisa 2`, `habis`, `Panjang kaki` tetap lulus atau diperbarui tanpa melemahkan maksudnya.
- [x] **Step 5: Catat docs.**

---

### Task 10: Keranjang, checkout, ringkasan pesanan (ID/EN)

**Files:**
- Rewrite: `resources/views/public/cart/index.blade.php`, `resources/views/customer/checkout/show.blade.php`, `partials/destination-picker.blade.php` (gaya saja)
- Create: `resources/views/components/order-summary.blade.php`, `components/cart-item.blade.php`
- Create: `lang/id/shop.php`, `lang/en/shop.php`
- Test: `tests/Feature/CartCheckoutPageTest.php`

**Interfaces:**
- `<x-order-summary :items-total="int" :shipping-total="?int" :discount="int" :grand-total="?int">`: `shipping-total` null → teks `__('shop.summary.shipping_pending')`; diskon tampil hanya bila > 0, dengan tanda minus.
- `<x-cart-item :item="CartItem">`: thumbnail 4:5, nama, ukuran/warna, harga satuan, form jumlah (field dan route tidak berubah), tombol hapus (`variant="ghost"`, teks + ikon).
- Semua teks di keranjang dan checkout memakai `__('shop.*')`. Pesan validasi dari service (Indonesia) tetap ditampilkan apa adanya (non-tujuan: menerjemahkan pesan logika).

- [x] **Step 1: Tes gagal**:
  - `test_cart_page_shows_summary_and_checkout_action`
  - `test_checkout_summary_matches_quote_numbers` (pakai fixture `CheckoutTest`; total di halaman = `items_total + ongkir − diskon` yang dihitung service)
  - `test_cart_and_checkout_render_in_english` (locale en → `Order summary`, `Continue to checkout`)
  - `test_shop_lang_files_have_identical_keys`
- [x] **Step 2: FAIL.**
- [x] **Step 3: Implementasi.**
- [x] **Step 4: PASS**; `CartTest`, `CheckoutTest`, `VoucherTest` tetap hijau.
- [x] **Step 5: Catat docs.**

---

### Task 11: Akun customer dan auth (ID/EN)

**Files:**
- Restyle + `__('shop.*')`: `customer/{orders/index,orders/show,addresses/index,addresses/form,wishlist/index,partials/account-nav}.blade.php`, `partials/order-detail.blade.php` (bagian yang dilihat customer), `auth/*.blade.php`, `layouts/guest.blade.php`, `profile/**` (gaya saja)
- Modify: `routes/auth.php` (bungkus route tamu dan verifikasi dengan `SetLocale::class`)
- Test: `tests/Feature/AccountPagesLocaleTest.php`

**Interfaces:**
- Layout guest: dua kolom di `lg` (form kiri, panel `bg-deep` dengan crop `hoodie` kanan, `aria-hidden` dekoratif + `alt=""`), satu kolom di HP tanpa foto.
- Form auth: `autocomplete` (`email`, `current-password`, `new-password`, `name`), tombol tampil/sembunyikan password (Alpine, `aria-pressed`), error per field dengan `aria-describedby`.
- Status pesanan: badge dengan teks label enum (tidak hanya warna).

- [x] **Step 1: Tes gagal**:
  - `test_login_and_register_render_in_english_with_autocomplete` (`Sign in`, `autocomplete="current-password"`)
  - `test_order_list_status_has_text_label`
  - `test_account_pages_have_no_legacy_colors` (regex `/(text|bg|border)-(slate|blue|amber)-/` atas file view customer dan auth)
- [x] **Step 2: FAIL.**
- [x] **Step 3: Implementasi.**
- [x] **Step 4: PASS**; tes `Auth/*`, `AddressTest`, `WishlistAndReviewTest` tetap hijau.
- [x] **Step 5: Catat docs.**

---

### Task 12: Dashboard seller/admin, grafik penjualan, pembersihan alias

**Files:**
- Modify: `layouts/app.blade.php`, `layouts/navigation.blade.php`, semua view `seller/**` dan `admin/**` (ganti kelas warna lama dengan token; tanpa perubahan struktur kecuali perlu)
- Rewrite: `partials/sales-daily.blade.php`
- Modify: `resources/css/app.css`, `tailwind.config.js` (hapus alias `ink/page/surface` dan kelas lama setelah tidak ada pemakainya)
- Test: `tests/Feature/SalesChartTest.php`, `tests/Feature/NoLegacyStylesTest.php`

**Interfaces:**
- `partials/sales-daily`:
  - `<figure>` berisi `<svg role="img" aria-labelledby="sales-chart-title sales-chart-desc" viewBox="0 0 {30*W} H">` dengan batang `fill-primary` (tinggi proporsional `revenue / max`; hari 0 → batang 1 px `fill-border`), label tanggal tiap 5 hari, `<title>` per batang (`d M: Rp x, n pesanan`)
  - `<desc>` = ringkasan total 30 hari
  - tabel lama tetap ada di `<details>` "Lihat sebagai tabel"
- Nav dashboard: wordmark URBANRA, label teks pada semua item, item aktif ditandai `aria-current="page"` + garis bawah.

- [x] **Step 1: Tes gagal**:
  - `test_sales_chart_has_accessible_svg_and_table_fallback` (dashboard seller: `role="img"`, `<desc>`, `<details>`, 30 `<rect`)
  - `test_no_legacy_style_tokens_remain`: regex atas seluruh `resources/views/**` dan `resources/css/app.css` untuk `/\b(text|bg|border|ring)-(slate|blue|amber|yellow)-\d|\b(text-ink|bg-page|bg-surface|shadow-soft|shadow-card|bg-hero-glow|rounded-3xl|hover:-translate-y)\b|daisyui/`, harus 0 kecocokan
- [x] **Step 2: FAIL.**
- [x] **Step 3: Implementasi**; hapus alias transisi dari Task 1.
- [x] **Step 4: PASS** + seluruh suite + Pint + `npm run build`.
- [x] **Step 5: Catat docs**, tandai I-33 (bagian grafik) selesai.

---

### Task 13: QA akhir dan dokumentasi fase

**Files:**
- Modify: `docs/phase/phase-7-redesign.md` (checklist ✅, ganti "monokrom" dengan URBANRA + tautan spec), `docs/phase/README.md` (Fase 7 ✅), `docs/progress.md`, `docs/issue.md` (I-08, I-30, I-33 selesai; I-21 tetap terbuka; issue baru: lisensi foto, filter multi-kategori), `docs/design-system/colors.md` (penyimpangan muted-foreground bila ada)

- [x] **Step 1: Pemeriksaan otomatis**: `php artisan test --compact` (semua lulus), Pint bersih, `npm run build` sukses, lalu `grep -rniE "kampus|mahasiswa|polmed|hmps" resources lang` harus kosong.
- [x] **Step 2: Smoke HTTP di pgsql** (`php artisan serve` + curl seperti L7): `/`, `/katalog`, `/katalog?category=sneakers`, satu detail produk, `/keranjang`, `/tentang`, `/login`, `/register`, `/akun/pesanan` (customer), `/seller/index`, `/admin/index` → 200/302 yang benar, tanpa "Exception". Ulangi dengan locale `en`.
- [x] **Step 3: Cek visual.** Di mesin ini tidak ada browser headless. Minta user membuka halaman di atas di 375/768/1024/1440 px, terang dan gelap, dengan daftar periksa spec §8 (fokus keyboard, drawer, tanpa scroll horizontal, hero). Catat temuan di `issue.md`.
- [x] **Step 4: Perbarui dokumen** di atas, lalu **berhenti** dan laporkan ke user dalam bahasa Indonesia.
