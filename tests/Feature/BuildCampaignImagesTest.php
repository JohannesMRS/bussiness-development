<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

class BuildCampaignImagesTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dir = storage_path('framework/testing/campaign-'.uniqid());
        File::ensureDirectoryExists($this->dir.'/out');
        config(['marketplace.campaign_image_dir' => $this->dir.'/out']);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->dir);

        parent::tearDown();
    }

    public function test_it_writes_webp_variants_at_each_width_keeping_ratio(): void
    {
        $source = $this->jpeg(2000, 3000);

        $this->artisan('media:campaign', ['source' => $source, '--name' => 'test'])->assertSuccessful();

        foreach ([800 => 1200, 1200 => 1800, 1600 => 2400] as $width => $height) {
            $file = $this->dir."/out/test-$width.webp";
            $this->assertFileExists($file);
            $this->assertSame([$width, $height, IMAGETYPE_WEBP], array_slice(getimagesize($file), 0, 3));
        }

        $this->assertSame([1200, 1800, IMAGETYPE_JPEG], array_slice(getimagesize($this->dir.'/out/test-1200.jpg'), 0, 3));
    }

    public function test_it_does_not_upscale_small_sources(): void
    {
        $source = $this->jpeg(900, 1350);

        $this->artisan('media:campaign', ['source' => $source, '--name' => 'small'])->assertSuccessful();

        $this->assertSame(800, getimagesize($this->dir.'/out/small-800.webp')[0]);
        $this->assertSame(900, getimagesize($this->dir.'/out/small-900.webp')[0]);
        $this->assertFileDoesNotExist($this->dir.'/out/small-1200.webp');
        $this->assertFileDoesNotExist($this->dir.'/out/small-1600.webp');
        $this->assertSame(900, getimagesize($this->dir.'/out/small-1200.jpg')[0]);
    }

    public function test_a_transparent_png_keeps_its_transparency_with_a_png_fallback(): void
    {
        $image = imagecreatetruecolor(2000, 1200);
        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagefill($image, 0, 0, imagecolorallocatealpha($image, 0, 0, 0, 127));
        imagefilledrectangle($image, 600, 300, 1400, 1199, imagecolorallocate($image, 30, 80, 60));
        $source = $this->dir.'/cutout.png';
        imagepng($image, $source);

        $this->artisan('media:campaign', ['source' => $source, '--name' => 'cut'])->assertSuccessful();

        foreach ([800, 1200, 1600] as $width) {
            $webp = imagecreatefromwebp($this->dir."/out/cut-$width.webp");
            // Scaling (and lossy WebP) may round full transparency (127) down by a step or two; still invisible.
            $this->assertGreaterThanOrEqual(120, (imagecolorat($webp, 2, 2) >> 24) & 0x7F, "cut-$width.webp lost its transparency");
        }
        $fallback = $this->dir.'/out/cut-1200.png';
        $this->assertSame([1200, 720, IMAGETYPE_PNG], array_slice(getimagesize($fallback), 0, 3));
        $this->assertGreaterThanOrEqual(120, (imagecolorat(imagecreatefrompng($fallback), 2, 2) >> 24) & 0x7F);
        $this->assertFileDoesNotExist($this->dir.'/out/cut-1200.jpg');
    }

    public function test_trim_crops_transparent_margins_before_resizing(): void
    {
        $source = $this->cutout(2000, 1200);

        $this->artisan('media:campaign', ['source' => $source, '--name' => 'trim', '--trim' => true])->assertSuccessful();

        // The opaque box is 801x900: 800 px wide must come out ~899 px tall, not 480.
        [$width, $height] = getimagesize($this->dir.'/out/trim-800.webp');
        $this->assertSame(800, $width);
        $this->assertEqualsWithDelta(899, $height, 2);
        // The fallback is never upscaled past the trimmed box (801 px wide).
        $this->assertSame([801, 900], array_slice(getimagesize($this->dir.'/out/trim-1200.png'), 0, 2));
    }

    public function test_widths_and_fallback_width_can_be_chosen(): void
    {
        $source = $this->cutout(2000, 1200);

        $this->artisan('media:campaign', ['source' => $source, '--name' => 'opt', '--widths' => '640,960', '--fallback-width' => 960])->assertSuccessful();

        $this->assertFileExists($this->dir.'/out/opt-640.webp');
        $this->assertFileExists($this->dir.'/out/opt-960.webp');
        $this->assertFileDoesNotExist($this->dir.'/out/opt-800.webp');
        $this->assertSame(960, getimagesize($this->dir.'/out/opt-960.png')[0]);
    }

    public function test_it_fails_on_a_source_that_is_not_an_image(): void
    {
        $source = $this->dir.'/not-an-image.jpg';
        file_put_contents($source, 'plain text');

        $this->artisan('media:campaign', ['source' => $source, '--name' => 'bad'])->assertFailed();
        $this->assertSame([], glob($this->dir.'/out/bad-*'));
    }

    private function cutout(int $width, int $height): string
    {
        $image = imagecreatetruecolor($width, $height);
        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagefill($image, 0, 0, imagecolorallocatealpha($image, 0, 0, 0, 127));
        imagefilledrectangle($image, 600, 300, 1400, 1199, imagecolorallocate($image, 30, 80, 60));
        $path = $this->dir.'/cutout-'.uniqid().'.png';
        imagepng($image, $path);

        return $path;
    }

    private function jpeg(int $width, int $height): string
    {
        $image = imagecreatetruecolor($width, $height);
        imagefill($image, 0, 0, imagecolorallocate($image, 200, 140, 40));
        $path = $this->dir."/source-{$width}.jpg";
        imagejpeg($image, $path, 90);

        return $path;
    }
}
