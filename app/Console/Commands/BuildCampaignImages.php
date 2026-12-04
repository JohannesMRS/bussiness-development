<?php

namespace App\Console\Commands;

use GdImage;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

#[Signature('media:campaign {source=public/images/casualmodel.png : JPEG or PNG source photo} {--name=casualmodel : Output file prefix} {--trim : Crop transparent margins before resizing} {--widths= : Comma-separated WebP widths (default 800,1200,1600)} {--fallback-width=1200 : Width of the JPEG/PNG fallback}')]
#[Description('Build responsive WebP (default 800/1200/1600 px) and a fallback (JPEG, or PNG for transparent cut-outs) of a campaign photo')]
class BuildCampaignImages extends Command
{
    /** @var list<int> */
    private const WIDTHS = [800, 1200, 1600];

    public function handle(): int
    {
        $source = (string) $this->argument('source');
        $source = File::exists($source) ? $source : base_path($source);
        $name = (string) $this->option('name');

        if (! function_exists('imagewebp')) {
            $this->error('GD tanpa dukungan WebP.');

            return self::FAILURE;
        }

        $type = File::exists($source) ? (@getimagesize($source)[2] ?? null) : null;
        $image = match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($source),
            IMAGETYPE_PNG => @imagecreatefrompng($source),
            default => false,
        };

        if (! $image instanceof GdImage) {
            $this->error("Sumber bukan file JPEG/PNG yang bisa dibaca: $source");

            return self::FAILURE;
        }

        // Cut-outs ship with generous transparent margins; the trimmed box is what layouts position.
        if ($this->option('trim')) {
            $image = $this->trimmed($image);
        }

        $widths = array_values(array_filter(array_map('intval', explode(',', (string) $this->option('widths')))));
        $widths = $widths === [] ? self::WIDTHS : $widths;
        $fallbackWidth = (int) $this->option('fallback-width');

        $directory = (string) config('marketplace.campaign_image_dir');
        File::ensureDirectoryExists($directory);

        // PNG cut-outs keep their alpha channel in every output.
        $transparent = $type === IMAGETYPE_PNG;

        foreach ($this->targetWidths(imagesx($image), $widths) as $width) {
            imagewebp($this->resize($image, $width, $transparent), "$directory/$name-$width.webp", 78);
            $this->line("$name-$width.webp");
        }

        $fallback = $this->resize($image, min($fallbackWidth, imagesx($image)), $transparent);
        $transparent
            ? imagepng($fallback, "$directory/$name-$fallbackWidth.png", 9)
            : imagejpeg($fallback, "$directory/$name-$fallbackWidth.jpg", 80);

        return self::SUCCESS;
    }

    /** Crops to the box of pixels that are not (almost) fully transparent. */
    private function trimmed(GdImage $image): GdImage
    {
        [$width, $height] = [imagesx($image), imagesy($image)];
        [$left, $top, $right, $bottom] = [$width, $height, -1, -1];

        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                if (((imagecolorat($image, $x, $y) >> 24) & 0x7F) < 120) {
                    $left = min($left, $x);
                    $right = max($right, $x);
                    $top = min($top, $y);
                    $bottom = max($bottom, $y);
                }
            }
        }

        if ($right < 0) {
            return $image;
        }

        $cropped = imagecrop($image, ['x' => $left, 'y' => $top, 'width' => $right - $left + 1, 'height' => $bottom - $top + 1]);

        return $cropped instanceof GdImage ? $cropped : $image;
    }

    private function resize(GdImage $image, int $width, bool $transparent): GdImage
    {
        $resized = imagescale($image, $width);

        if ($transparent) {
            imagealphablending($resized, false);
            imagesavealpha($resized, true);
        }

        return $resized;
    }

    /**
     * Each standard width the source can fill, plus the source width itself when it falls between two (never upscaled).
     *
     * @param  list<int>  $standard
     * @return list<int>
     */
    private function targetWidths(int $sourceWidth, array $standard): array
    {
        $widths = array_values(array_filter($standard, fn (int $width): bool => $width <= $sourceWidth));

        if ($widths === [] || ($sourceWidth < max($standard) && ! in_array($sourceWidth, $widths, true))) {
            $widths[] = $sourceWidth;
        }

        return $widths;
    }
}
