<?php

namespace Database\Seeders;

use App\Enums\Gender;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ProductSeeder extends Seeder
{
    private const SHOE_SIZES = ['39', '40', '41', '42', '43', '44'];

    private const TOP_SIZES = ['S', 'M', 'L', 'XL', 'XXL'];

    public function run(): void
    {
        $categories = Category::pluck('id', 'slug');
        $brands = Brand::pluck('id', 'slug');
        $sellers = User::sellers()->pluck('id', 'email');

        // [seller email, kategori, brand, judul, gender, harga, harga coret, warna => hex, status, featured, alasan reject]
        $rows = [
            ['northlane@seller.test', 'sneakers', 'northlane', 'Northlane Court Low', Gender::Unisex, 549000, 649000, ['Putih' => '#f5f5f5', 'Hitam' => '#111111'], 'approved', true, null],
            ['northlane@seller.test', 'sneakers', 'northlane', 'Northlane Runner 02', Gender::Men, 629000, null, ['Abu' => '#8a8a8a'], 'approved', false, null],
            ['northlane@seller.test', 'casual-shoes', 'northlane', 'Northlane Loafer Suede', Gender::Men, 489000, null, ['Cokelat' => '#6b4a2b'], 'pending', false, null],
            ['kaliber@seller.test', 'hoodie', 'kaliber', 'Kaliber Heavyweight Hoodie', Gender::Unisex, 399000, 459000, ['Hitam' => '#111111', 'Abu' => '#9a9a9a'], 'approved', true, null],
            ['kaliber@seller.test', 'crewneck', 'kaliber', 'Kaliber Fleece Crewneck', Gender::Unisex, 329000, null, ['Krem' => '#e9dfc9'], 'approved', false, null],
            ['senja@seller.test', 'casual-shoes', 'senja-footwear', 'Senja Canvas Slip-On', Gender::Women, 279000, null, ['Putih' => '#f5f5f5', 'Navy' => '#1f2a44'], 'approved', false, null],
            ['senja@seller.test', 'sneakers', 'senja-footwear', 'Senja High Top Canvas', Gender::Unisex, 319000, 359000, ['Hitam' => '#111111'], 'approved', true, null],
            ['rupa@seller.test', 'zip-hoodie', 'rupa-studio', 'Rupa Boxy Zip Hoodie', Gender::Women, 429000, null, ['Sage' => '#9caf88', 'Krem' => '#e9dfc9'], 'approved', false, null],
            ['rupa@seller.test', 'crewneck', 'rupa-studio', 'Rupa Washed Crewneck', Gender::Unisex, 349000, null, ['Cokelat' => '#6b4a2b'], 'rejected', false, 'Foto produk buram. Mohon unggah foto yang lebih jelas.'],
            ['monokrom@seller.test', 'hoodie', 'monokrom-co', 'Monokrom Essential Hoodie', Gender::Unisex, 359000, null, ['Hitam' => '#111111', 'Putih' => '#f5f5f5'], 'approved', true, null],
            ['monokrom@seller.test', 'sneakers', 'monokrom-co', 'Monokrom Triple Black', Gender::Men, 599000, null, ['Hitam' => '#111111'], 'approved', false, null],
            ['arah@seller.test', 'sneakers', 'arah', 'Arah Retro Trainer', Gender::Unisex, 579000, 699000, ['Putih' => '#f5f5f5', 'Hijau' => '#2f5d3a'], 'approved', false, null],
            ['arah@seller.test', 'hoodie', 'arah', 'Arah Oversized Hoodie', Gender::Women, 389000, null, ['Abu' => '#9a9a9a'], 'pending', false, null],
        ];

        foreach ($rows as $index => [$sellerEmail, $categorySlug, $brandSlug, $title, $gender, $price, $compareAt, $colors, $status, $featured, $reason]) {
            $slug = Str::slug($title);

            if (Product::where('slug', $slug)->exists()) {
                continue;
            }

            $isShoe = in_array($categorySlug, ['sneakers', 'casual-shoes'], true);
            $product = new Product([
                'category_id' => $categories[$categorySlug],
                'brand_id' => $brands[$brandSlug],
                'gender' => $gender,
                'title' => $title,
                'short_description' => $isShoe ? 'Sepatu nyaman untuk dipakai seharian.' : 'Hoodie hangat dengan potongan rapi.',
                'full_description' => $isShoe
                    ? "Upper berkualitas, insole empuk, dan outsole karet anti-slip.\nCocok untuk kuliah, kerja, maupun jalan santai."
                    : "Bahan cotton fleece tebal, jahitan rapi, dan sablon awet.\nNyaman untuk cuaca dingin maupun ruangan ber-AC.",
                'material' => $isShoe ? 'Kanvas / suede, sol karet' : 'Cotton fleece 330 gsm',
                'price' => $price,
                'compare_at_price' => $compareAt,
                'weight_grams' => $isShoe ? 1200 : 800,
            ]);
            $product->user_id = $sellers[$sellerEmail];
            $product->slug = $slug;
            $product->status = $status;
            $product->rejection_reason = $reason;
            $product->is_featured = $featured;
            $product->views_count = ($index * 37) % 400;
            $product->save();

            $product->images()->create(['path' => ProductImage::PLACEHOLDER_PATH, 'sort_order' => 0]);

            foreach ($colors as $color => $hex) {
                foreach ($isShoe ? self::SHOE_SIZES : self::TOP_SIZES as $sizeIndex => $size) {
                    $variant = $product->variants()->make([
                        'size' => $size,
                        'color' => $color,
                        'color_hex' => $hex,
                        // A few variants are sold out so the stock filter has something to hide.
                        'stock' => ($index + $sizeIndex) % 5 === 0 ? 0 : 3 + (($index + $sizeIndex) % 9),
                    ]);
                    $variant->sku = ProductVariant::makeSku($product->id, $size, $color);
                    $variant->is_active = true;
                    $variant->save();
                }
            }
        }
    }
}
