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
        // Each of these puts Lime text only on an Asphalt block: stage button, About store box, the hero carousel counter chip.
        $allowedOnDark = ['components/button.blade.php', 'public/about.blade.php', 'public/home.blade.php'];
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

        // Decorative layers (outline echoes, colour block) are aria-hidden and hold no links, buttons or images.
        preg_match_all('/<(?!svg)([a-z]+)[^>]*aria-hidden="true"[^>]*>(.*?)<\/\1>/s', $hero[0], $hidden, PREG_SET_ORDER);
        $this->assertGreaterThanOrEqual(3, count($hidden));

        foreach ($hidden as $layer) {
            $this->assertDoesNotMatchRegularExpression('/<(a|button|img|input)\b/', $layer[2], 'Essential content sits inside a hidden decorative layer.');
        }

        $this->assertStringContainsString(__('public.home.cta'), preg_replace('/<([a-z]+)[^>]*aria-hidden="true"[^>]*>.*?<\/\1>/s', '', $hero[0]));
        $this->assertStringNotContainsString('group-hover', $hero[0]);
    }

    public function test_hero_keeps_a_height_when_its_layers_are_absolutely_positioned(): void
    {
        $html = $this->get(route('home'))->assertOk()->getContent();
        preg_match('/<section data-hero[^>]*class="([^"]*)"/', $html, $section);

        // On lg the stage and the CTA block are both absolute, so only the section itself can give the hero a height.
        $this->assertMatchesRegularExpression('/lg:min-h-\[min\(calc\(100svh/', $section[1]);
    }

    public function test_hero_depth_comes_from_a_flat_block_and_repeated_outline_words(): void
    {
        $html = $this->get(route('home'))->assertOk()->getContent();
        preg_match('/<section data-hero.*?<\/section>/s', $html, $hero);

        // The model measured fine on light colours only (docs/design-system/photography.md): the block behind it is Warm White, never Asphalt.
        $this->assertMatchesRegularExpression('/<div[^>]*data-hero-block[^>]*class="[^"]*bg-warm-white|<div[^>]*class="[^"]*bg-warm-white[^"]*"[^>]*data-hero-block/', $hero[0]);
        $this->assertStringNotContainsString('bg-asphalt', substr($hero[0], 0, (int) strpos($hero[0], 'data-hero-model')));
        $this->assertGreaterThanOrEqual(2, substr_count($hero[0], 'text-outline'));
        $this->assertLessThan(strpos($hero[0], 'data-hero-model'), strpos($hero[0], 'data-hero-block'), 'The block sits behind the model.');
        $this->assertStringNotContainsString('gradient', $hero[0]);
    }

    public function test_the_brand_is_called_klaso_everywhere_users_can_see_it(): void
    {
        $hits = [];
        $paths = [resource_path('views'), base_path('lang'), resource_path('css'), resource_path('js')];

        foreach ($paths as $path) {
            foreach (File::allFiles($path) as $file) {
                if (stripos(File::get($file->getPathname()), 'urbanra') !== false) {
                    $hits[] = str_replace(base_path().'/', '', $file->getPathname());
                }
            }
        }

        $this->assertSame([], $hits, 'The brand name is KLASO.');
        $this->get(route('home'))->assertOk()->assertSee('KLASO')->assertDontSee('URBANRA');
    }
}
