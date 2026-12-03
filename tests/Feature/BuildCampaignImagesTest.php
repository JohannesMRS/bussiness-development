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

    public function test_it_fails_on_a_non_jpeg_source(): void
    {
        $source = $this->dir.'/not-an-image.jpg';
        file_put_contents($source, 'plain text');

        $this->artisan('media:campaign', ['source' => $source, '--name' => 'bad'])->assertFailed();
        $this->assertSame([], glob($this->dir.'/out/bad-*'));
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
