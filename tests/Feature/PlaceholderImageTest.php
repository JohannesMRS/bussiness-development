<?php

namespace Tests\Feature;

use App\Models\ProductImage;
use Tests\TestCase;

/** The placeholder ships with the code (public/), so it shows even on a fresh host whose upload volume is empty. */
class PlaceholderImageTest extends TestCase
{
    public function test_missing_images_fall_back_to_a_placeholder_shipped_in_public(): void
    {
        $this->assertSame(asset(ProductImage::PLACEHOLDER_PATH), ProductImage::urlFor(null));
        $this->assertSame(asset(ProductImage::PLACEHOLDER_PATH), ProductImage::urlFor('products/missing.jpg'));
        $this->assertFileExists(public_path(ProductImage::PLACEHOLDER_PATH));
    }
}
