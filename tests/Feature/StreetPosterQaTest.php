<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Fase 9 / Fase 6: checks that can run without a browser. Visual, motion and Lighthouse checks live in docs/phase/phase-9-qa.md.
 */
class StreetPosterQaTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_image_on_the_storefront_reserves_its_space(): void
    {
        $product = Product::factory()->create();
        ProductVariant::factory()->for($product)->create(['stock' => 3]);

        foreach ([route('home'), route('catalog.index'), route('about'), route('login'), route('products.show', $product)] as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            preg_match_all('/<img\s[^>]*>/s', $html, $images);

            foreach ($images[0] as $image) {
                $this->assertMatchesRegularExpression('/\swidth="\d+"/', $image, "$url: $image");
                $this->assertMatchesRegularExpression('/\sheight="\d+"/', $image, "$url: $image");
                $this->assertMatchesRegularExpression('/\salt="/', $image, "$url: $image");
            }
        }
    }

    public function test_layout_heights_use_dynamic_viewport_units(): void
    {
        $hits = [];

        foreach (File::allFiles(resource_path('views')) as $file) {
            if (preg_match('/\b(min-h|h)-screen\b|\[\d+vh\]/', File::get($file->getPathname()), $match)) {
                $hits[] = str_replace(base_path().'/', '', $file->getPathname()).': '.$match[0];
            }
        }

        $this->assertSame([], $hits, 'Use dvh/svh so mobile browser chrome does not clip layouts.');
    }

    public function test_lime_is_never_used_for_text_or_lines(): void
    {
        $pattern = '/\b(text|border|ring|stroke|fill|decoration|divide|outline)-(lime|accent)\b(?!-foreground)/';
        $allowedOnDark = ['components/button.blade.php', 'public/about.blade.php'];
        $hits = [];

        foreach (File::allFiles(resource_path('views')) as $file) {
            $relative = str_replace('\\', '/', $file->getRelativePathname());

            if (! in_array($relative, $allowedOnDark, true) && preg_match($pattern, File::get($file->getPathname()), $match)) {
                $hits[] = "$relative: {$match[0]}";
            }
        }

        $this->assertSame([], $hits, 'Lime text is only allowed on Asphalt (stage button, About store box).');
    }

    public function test_hero_text_never_depends_on_hover_or_decorative_layers(): void
    {
        $html = $this->get(route('home'))->assertOk()->getContent();
        preg_match('/<section data-hero.*?<\/section>/s', $html, $hero);

        // Only the outline echo is a hidden text layer (icons are hidden SVGs); CTA and lead stay outside it.
        $this->assertSame(1, preg_match_all('/<(?!svg)[a-z]+[^>]*aria-hidden="true"/', $hero[0]));
        $this->assertStringContainsString(__('public.home.cta'), $hero[0]);
        $this->assertStringNotContainsString('group-hover', $hero[0]);
    }
}
