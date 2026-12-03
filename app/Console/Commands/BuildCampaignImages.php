<?php

namespace App\Console\Commands;

use GdImage;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

#[Signature('media:campaign {source=public/images/hoodie.jpg : JPEG source photo} {--name=hoodie : Output file prefix}')]
#[Description('Build responsive WebP (800/1200/1600 px) and a 1200 px JPEG fallback of a campaign photo')]
class BuildCampaignImages extends Command
{
    /** @var list<int> */
    private const WIDTHS = [800, 1200, 1600];

    private const FALLBACK_WIDTH = 1200;

    public function handle(): int
    {
        $source = (string) $this->argument('source');
        $source = File::exists($source) ? $source : base_path($source);
        $name = (string) $this->option('name');

        if (! function_exists('imagewebp')) {
            $this->error('GD tanpa dukungan WebP.');

            return self::FAILURE;
        }

        $image = File::exists($source) && @getimagesize($source)[2] === IMAGETYPE_JPEG ? @imagecreatefromjpeg($source) : false;

        if (! $image instanceof GdImage) {
            $this->error("Sumber bukan file JPEG yang bisa dibaca: $source");

            return self::FAILURE;
        }

        $directory = (string) config('marketplace.campaign_image_dir');
        File::ensureDirectoryExists($directory);

        foreach ($this->targetWidths(imagesx($image)) as $width) {
            $resized = imagescale($image, $width);
            imagewebp($resized, "$directory/$name-$width.webp", 78);
            $this->line("$name-$width.webp");
        }

        $fallback = imagescale($image, min(self::FALLBACK_WIDTH, imagesx($image)));
        imagejpeg($fallback, "$directory/$name-".self::FALLBACK_WIDTH.'.jpg', 80);

        return self::SUCCESS;
    }

    /**
     * Each standard width the source can fill, plus the source width itself when it falls between two (never upscaled).
     *
     * @return list<int>
     */
    private function targetWidths(int $sourceWidth): array
    {
        $widths = array_values(array_filter(self::WIDTHS, fn (int $width): bool => $width <= $sourceWidth));

        if ($widths === [] || ($sourceWidth < max(self::WIDTHS) && ! in_array($sourceWidth, $widths, true))) {
            $widths[] = $sourceWidth;
        }

        return $widths;
    }
}
