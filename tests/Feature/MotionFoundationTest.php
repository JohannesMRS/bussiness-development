<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Fase 9 / Fase 4: native motion (docs/design-system/motion.md).
 */
class MotionFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_layout_sets_the_js_class_so_reveals_never_hide_content_without_scripts(): void
    {
        $this->get(route('home'))->assertOk()->assertSee("classList.add('js')", false);
    }

    public function test_home_marks_parallax_layers_and_reveal_groups(): void
    {
        ProductVariant::factory()->for(Product::factory()->create())->create();
        $html = $this->get(route('home'))->assertOk()->getContent();

        $this->assertGreaterThanOrEqual(3, substr_count($html, 'data-parallax'), 'two words and the model drift.');
        $this->assertGreaterThanOrEqual(3, substr_count($html, 'data-reveal'), 'category doors and both product grids reveal.');
        $this->assertStringContainsString('hero-rise', $html);
    }

    public function test_the_headline_is_not_a_parallax_layer_that_hides_its_text(): void
    {
        // Only decorative layers drift; the heading keeps its own entrance (CSS only, no script dependency).
        $html = $this->get(route('home'))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/<h1[^>]*class="[^"]*hero-rise/', $html);
        $this->assertDoesNotMatchRegularExpression('/<h1[^>]*data-(parallax|reveal)/', $html);
    }

    public function test_commerce_pages_carry_no_motion_hooks(): void
    {
        foreach ([route('cart.index'), route('catalog.index')] as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            $this->assertStringNotContainsString('data-parallax', $html, $url);
            $this->assertStringNotContainsString('data-reveal', $html, $url);
            $this->assertStringNotContainsString('hero-rise', $html, $url);
        }

        $checkout = File::get(resource_path('views/customer/checkout/show.blade.php'));
        $this->assertDoesNotMatchRegularExpression('/data-(parallax|reveal)|hero-rise/', $checkout);
    }

    public function test_css_animates_only_when_motion_is_allowed(): void
    {
        $css = File::get(resource_path('css/app.css'));

        $this->assertMatchesRegularExpression('/@media \(prefers-reduced-motion: no-preference\)\s*\{[^@]*\.hero-rise/s', $css);
        $this->assertMatchesRegularExpression('/@media \(prefers-reduced-motion: no-preference\)\s*\{[^@]*\.js \[data-reveal\]/s', $css);
        $this->assertStringContainsString('--motion-reveal', $css);
        $this->assertStringContainsString('--ease-out', $css);
    }

    public function test_motion_module_respects_reduced_motion_and_small_screens(): void
    {
        $js = File::get(resource_path('js/motion.js'));

        $this->assertStringContainsString('prefers-reduced-motion: reduce', $js);
        $this->assertStringContainsString('(min-width: 768px)', $js);
        $this->assertStringContainsString('IntersectionObserver', $js);
        $this->assertStringContainsString('requestAnimationFrame', $js);
        $this->assertStringContainsString("import './motion'", File::get(resource_path('js/app.js')));
        $this->assertStringNotContainsString('gsap', mb_strtolower(File::get(base_path('package.json'))));
    }
}
