<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Models\ProductImage;
use GdImage;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

#[Signature('media:dummy-products')]
#[Description('Give every product that only has the placeholder a set of demo 4:5 photos (shoe angles or hoodie crops from public/images); real uploads are never touched')]
class SeedDummyProductImages extends Command
{
    private const WIDTH = 800;

    private const HEIGHT = 1000;

    private const DIRECTORY = 'products/dummy';

    /** @var list<string> Backdrops that keep the neon-lime shoe readable. */
    private const BACKDROPS = ['EDEAE0', '2B2F2C', 'E9E7DF', 'D8DEE9', 'F1D9C9', 'CFD8D0', '3A3F3B'];

    /** @var list<array{int, int, int}> Colourize offsets that make each hoodie photo look like another colourway. */
    private const TINTS = [[0, 0, 0], [-70, -20, 40], [30, -60, -40], [-40, 30, -50], [-20, -40, 60], [50, 40, -20]];

    /** @var list<string> */
    private const SHOE_ANGLES = ['sampingkiri', 'belakang', 'atas', 'bawah'];

    /** @var list<string> */
    private const SHOE_CATEGORIES = ['sneakers', 'casual-shoes'];

    public function handle(): int
    {
        $hoodie = $this->loadHoodie();
        $index = 0;
        $updated = 0;

        foreach (Product::with(['images', 'category'])->orderBy('id')->get() as $product) {
            $index++;

            if (! $this->onlyPlaceholders($product)) {
                continue;
            }

            $files = in_array($product->category?->slug, self::SHOE_CATEGORIES, true)
                ? $this->shoePhotos($product, $index)
                : $this->hoodiePhotos($product, $index, $hoodie);

            $product->images()->delete();

            foreach ($files as $order => $path) {
                $product->images()->create(['path' => $path, 'sort_order' => $order]);
            }

            $updated++;
        }

        $this->info("Demo photos set for $updated product(s).");

        return self::SUCCESS;
    }

    /** Only products showing nothing but the placeholder or earlier demo photos are replaced. */
    private function onlyPlaceholders(Product $product): bool
    {
        return $product->images->every(fn (ProductImage $image): bool => $image->path === ProductImage::PLACEHOLDER_PATH
            || str_starts_with($image->path, self::DIRECTORY.'/'));
    }

    /** @return list<string> */
    private function shoePhotos(Product $product, int $index): array
    {
        $backdrop = self::BACKDROPS[$index % count(self::BACKDROPS)];
        $paths = [];

        foreach (self::SHOE_ANGLES as $order => $angle) {
            $canvas = $this->canvas($backdrop);
            $shoe = imagecreatefrompng(public_path("images/shoes/$angle.png"));
            [$w, $h] = [imagesx($shoe), imagesy($shoe)];
            $scale = min(self::WIDTH * 0.86 / $w, self::HEIGHT * 0.86 / $h);
            [$dw, $dh] = [(int) round($w * $scale), (int) round($h * $scale)];
            imagecopyresampled($canvas, $shoe, intdiv(self::WIDTH - $dw, 2), intdiv(self::HEIGHT - $dh, 2), 0, 0, $dw, $dh, $w, $h);
            $paths[] = $this->store($canvas, $product, $order);
        }

        return $paths;
    }

    /**
     * @return list<string>
     */
    private function hoodiePhotos(Product $product, int $index, GdImage $hoodie): array
    {
        [$r, $g, $b] = self::TINTS[$index % count(self::TINTS)];
        [$w, $h] = [imagesx($hoodie), imagesy($hoodie)];
        // Three crops of the same shoot: full figure, upper body, lower body/sleeve.
        $crops = [[1.0, 0.0], [0.62, 0.12], [0.62, 0.55]];
        $paths = [];

        foreach ($crops as $order => [$zoom, $offsetY]) {
            $cropW = (int) round($w * $zoom);
            $cropH = (int) round($cropW * self::HEIGHT / self::WIDTH);
            $cropH = min($cropH, $h);
            $cropW = (int) round($cropH * self::WIDTH / self::HEIGHT);
            $x = intdiv($w - $cropW, 2);
            $y = (int) round(($h - $cropH) * $offsetY);
            $canvas = imagecreatetruecolor(self::WIDTH, self::HEIGHT);
            imagecopyresampled($canvas, $hoodie, 0, 0, $x, $y, self::WIDTH, self::HEIGHT, $cropW, $cropH);

            if ([$r, $g, $b] !== [0, 0, 0]) {
                imagefilter($canvas, IMG_FILTER_COLORIZE, $r, $g, $b);
            }

            $paths[] = $this->store($canvas, $product, $order);
        }

        return $paths;
    }

    private function canvas(string $hex): GdImage
    {
        $canvas = imagecreatetruecolor(self::WIDTH, self::HEIGHT);
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))));

        return $canvas;
    }

    private function store(GdImage $image, Product $product, int $order): string
    {
        ob_start();
        imagejpeg($image, null, 84);
        $path = self::DIRECTORY."/product-{$product->id}-".($order + 1).'.jpg';
        Storage::disk('public')->put($path, (string) ob_get_clean());

        return $path;
    }

    /** The 3008x4512 source is shrunk once; every crop is cut from the smaller master. */
    private function loadHoodie(): GdImage
    {
        $source = imagecreatefromjpeg(public_path('images/hoodie.jpg'));
        $master = imagescale($source, 1200);

        return $master instanceof GdImage ? $master : $source;
    }
}
