<?php

namespace App\Console\Commands;

use GdImage;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

#[Signature('media:campaign {source=public/images/casualmodel.png : JPEG or PNG source photo} {--name=casualmodel : Output file prefix}')]
#[Description('Build responsive WebP (800/1200/1600 px) and a 1200 px fallback (JPEG, or PNG for transparent cut-outs) of a campaign photo')]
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

        $directory = (string) config('marketplace.campaign_image_dir');
        File::ensureDirectoryExists($directory);

        // PNG cut-outs keep their alpha channel in every output.
        $transparent = $type === IMAGETYPE_PNG;

        foreach ($this->targetWidths(imagesx($image)) as $width) {
            imagewebp($this->resize($image, $width, $transparent), "$directory/$name-$width.webp", 78);
            $this->line("$name-$width.webp");
        }

        $fallback = $this->resize($image, min(self::FALLBACK_WIDTH, imagesx($image)), $transparent);
        $transparent
            ? imagepng($fallback, "$directory/$name-".self::FALLBACK_WIDTH.'.png', 9)
            : imagejpeg($fallback, "$directory/$name-".self::FALLBACK_WIDTH.'.jpg', 80);

        return self::SUCCESS;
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
