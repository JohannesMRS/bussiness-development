<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * The hero cut-out rotates sideways on its own (docs/design-system/motion.md "Hero carousel").
 * Auto-moving content must be pausable (WCAG 2.2.2), stoppable by hover/focus, and static under reduced motion.
 */
class HeroCarouselTest extends TestCase
{
    use RefreshDatabase;

    private function hero(): string
    {
        $html = $this->get(route('home'))->assertOk()->getContent();
        preg_match('/<section data-hero.*?<\/section>/s', $html, $hero);

        return $hero[0];
    }

    public function test_hero_has_a_labelled_carousel_with_three_model_slides(): void
    {
        $hero = $this->hero();

        $this->assertMatchesRegularExpression('/<div[^>]*data-carousel[^>]*aria-roledescription="carousel"[^>]*aria-label="'.preg_quote(__('public.home.carousel_label'), '/').'"/', $hero);
        $this->assertSame(3, substr_count($hero, 'data-slide'));
        $this->assertSame(3, substr_count($hero, 'aria-roledescription="slide"'));
        $this->assertStringContainsString('images/campaign/model2-548.png', $hero);
        $this->assertStringContainsString('images/campaign/model-960.png', $hero);
        $this->assertStringContainsString('images/campaign/casualmodel-1200.png', $hero);
        $this->assertStringContainsString('alt="'.e(__('public.home.hero_alt')).'"', $hero);
        $this->assertStringContainsString('alt="'.e(__('public.home.interlude_alt')).'"', $hero);
    }

    public function test_only_the_first_slide_is_eager_and_high_priority(): void
    {
        $hero = $this->hero();

        $this->assertSame(1, substr_count($hero, 'fetchpriority="high"'));
        $this->assertGreaterThanOrEqual(1, substr_count($hero, 'loading="lazy"'));
        $this->assertLessThan(strpos($hero, 'casualmodel-1200.png'), strpos($hero, 'fetchpriority="high"'));
    }

    public function test_controls_are_real_buttons_with_names_and_hidden_until_the_script_runs(): void
    {
        $hero = $this->hero();

        preg_match('/<div[^>]*data-carousel-controls[^>]*>.*?<\/div>/s', $hero, $controls);
        $this->assertNotEmpty($controls);
        $this->assertStringContainsString(' hidden', $controls[0]);

        foreach (['carousel_prev', 'carousel_next'] as $key) {
            $this->assertStringContainsString('aria-label="'.__('public.home.'.$key).'"', $controls[0]);
        }

        // No pause button: the slides keep rotating on their own (user decision 2026-12-11).
        $this->assertStringNotContainsString('data-carousel-toggle', $controls[0]);
    }

    public function test_without_scripts_only_the_first_slide_shows(): void
    {
        $css = File::get(resource_path('css/app.css'));

        $this->assertMatchesRegularExpression('/\[data-carousel\]:not\(\.is-ready\)\s+\[data-slide\]:not\(:first-child\)\s*\{\s*display:\s*none/', $css);
        $this->assertMatchesRegularExpression('/@media \(prefers-reduced-motion: no-preference\)\s*\{[^@]*\[data-carousel\]\.is-ready \[data-slide\]\s*\{[^}]*transition/s', $css);
    }

    public function test_script_rules_for_autoplay(): void
    {
        $js = File::get(resource_path('js/carousel.js'));

        $this->assertStringContainsString("import './carousel'", File::get(resource_path('js/app.js')));
        $this->assertStringContainsString('prefers-reduced-motion: reduce', $js);
        $this->assertStringContainsString('setInterval', $js);
        $this->assertStringContainsString('mouseenter', $js);
        $this->assertStringContainsString('focusin', $js);
        $this->assertStringContainsString('visibilitychange', $js);
        $this->assertStringContainsString('inert', $js);
        $this->assertStringContainsString('aria-live', $js);
    }

    public function test_rotation_is_quicker(): void
    {
        $this->assertStringContainsString('const INTERVAL = 4500;', File::get(resource_path('js/carousel.js')));
        $this->assertMatchesRegularExpression('/transition: transform 500ms/', File::get(resource_path('css/app.css')));
    }

    public function test_hovering_the_picture_does_not_freeze_autoplay_but_the_controls_do(): void
    {
        $js = File::get(resource_path('js/carousel.js'));

        // The carousel covers the whole hero, so a resting mouse must not stop it; only the controls (and keyboard focus) pause it.
        $this->assertStringContainsString("controls?.addEventListener('mouseenter'", $js);
        $this->assertStringNotContainsString("root.addEventListener('mouseenter'", $js);
    }

    public function test_the_hidden_attribute_wins_over_display_utilities(): void
    {
        // `flex` on the controls would otherwise override [hidden] and show dead buttons before the script runs.
        $this->assertMatchesRegularExpression('/\[hidden\]\s*\{\s*display:\s*none\s*!important/', File::get(resource_path('css/app.css')));
    }

    public function test_decorative_layers_stay_free_of_content(): void
    {
        $hero = $this->hero();

        preg_match_all('/<(?!svg)([a-z]+)[^>]*aria-hidden="true"[^>]*>(.*?)<\/\1>/s', $hero, $hidden, PREG_SET_ORDER);

        foreach ($hidden as $layer) {
            $this->assertDoesNotMatchRegularExpression('/<(a|button|img|input)\b/', $layer[2]);
        }
    }
}
