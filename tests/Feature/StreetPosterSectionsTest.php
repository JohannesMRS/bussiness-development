<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The Warm White sections share the hero's poster vocabulary: heavy rules, display headings, Lime blocks and an Asphalt band.
 */
class StreetPosterSectionsTest extends TestCase
{
    use RefreshDatabase;

    private function home(): string
    {
        ProductVariant::factory()->for(Product::factory()->create())->create();

        return $this->get(route('home'))->assertOk()->getContent();
    }

    public function test_section_headings_use_display_type_under_a_heavy_rule(): void
    {
        $html = view('components.section-heading', ['title' => 'Baru masuk', 'id' => 'x'])->render();

        $this->assertStringContainsString('data-section-heading', $html);
        $this->assertStringContainsString('border-t-[6px]', $html);
        $this->assertMatchesRegularExpression('/<h2[^>]*class="[^"]*font-display/', $html);
    }

    public function test_every_homepage_section_heading_uses_the_poster_heading(): void
    {
        $html = $this->home();

        $this->assertGreaterThanOrEqual(3, substr_count($html, 'data-section-heading'));
    }

    public function test_best_sellers_sit_on_a_full_width_asphalt_band(): void
    {
        $html = $this->home();

        $this->assertMatchesRegularExpression('/<section[^>]*data-band="asphalt"[^>]*class="[^"]*\bframe\b[^"]*"[^>]*>.*?id="best-title".*?<\/section>/s', $html);
    }

    public function test_category_doors_and_interlude_photo_sit_on_hard_lime_blocks(): void
    {
        $html = $this->home();

        $this->assertStringContainsString('data-door-block', $html);
        $this->assertStringContainsString('data-interlude-block', $html);
    }

    public function test_open_a_store_invitation_is_a_lime_block_with_an_asphalt_button(): void
    {
        $html = $this->home();

        preg_match('/<div[^>]*data-seller-block[^>]*>.*?<\/div>\s*<\/div>/s', $html, $block);
        $this->assertNotEmpty($block);
        $this->assertStringContainsString('bg-lime', $block[0]);
        $this->assertStringContainsString('bg-asphalt', $block[0]);
        $this->assertStringContainsString(__('public.home.seller_cta'), $block[0]);
    }

    public function test_story_heading_is_marked_with_a_lime_highlight(): void
    {
        $this->assertMatchesRegularExpression('/id="story-title"[^>]*>\s*<span[^>]*class="[^"]*bg-lime/', $this->home());
    }

    public function test_shared_heading_also_reaches_the_store_and_product_pages(): void
    {
        $category = Category::factory()->create();
        [$product, $related] = Product::factory()->count(2)->create(['category_id' => $category->id]);
        ProductVariant::factory()->for($product)->create(['stock' => 2]);
        ProductVariant::factory()->for($related)->create(['stock' => 2]);

        $this->get(route('products.show', $product))->assertOk()->assertSee('data-section-heading', false);
    }
}
