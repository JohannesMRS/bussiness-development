<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Fase 9 / Fase 2: the Street Poster foundation (docs/design-system): palette tokens, self-hosted fonts, Asphalt frame.
 */
class StreetPosterFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_retired_forest_palette_is_gone_from_views_css_and_tailwind(): void
    {
        $pattern = '/\b(bg|text|border|ring|from|to)-(deep|forest|sage)\b|brand-(forest|deep|sage)/';
        $files = collect(File::allFiles(resource_path('views')))
            ->map(fn ($file): string => $file->getPathname())
            ->push(resource_path('css/app.css'), base_path('tailwind.config.js'));
        $hits = [];

        foreach ($files as $file) {
            if (preg_match_all($pattern, File::get($file), $matches)) {
                $hits[] = str_replace(base_path().'/', '', $file).': '.implode(', ', array_unique($matches[0]));
            }
        }

        $this->assertSame([], $hits);
    }

    public function test_fonts_are_self_hosted_with_the_width_axis(): void
    {
        $css = File::get(resource_path('css/app.css'));

        $this->assertStringNotContainsString('fonts.googleapis.com', $css);
        $this->assertStringContainsString('/fonts/archivo-latin-var.woff2', $css);
        $this->assertMatchesRegularExpression('/font-stretch:\s*62%\s+125%/', $css);
        $this->assertFileExists(public_path('fonts/archivo-latin-var.woff2'));
        $this->assertFileExists(public_path('fonts/manrope-latin-var.woff2'));
    }

    public function test_only_the_display_font_is_preloaded(): void
    {
        $html = $this->get(route('home'))->assertOk()->getContent();

        $this->assertSame(1, preg_match_all('/<link[^>]*rel="preload"[^>]*as="font"/', $html));
        $this->assertStringContainsString('fonts/archivo-latin-var.woff2', $html);
    }

    public function test_unused_tailwind_v4_vite_plugin_is_removed(): void
    {
        $this->assertStringNotContainsString('@tailwindcss/vite', File::get(base_path('package.json')));
    }

    public function test_header_uses_theme_tokens_while_footer_remains_the_asphalt_frame(): void
    {
        $html = $this->get(route('home'))->assertOk()->getContent();

        $this->assertDoesNotMatchRegularExpression('/<header[^>]*class="[^"]*\bframe\b/', $html);
        $this->assertMatchesRegularExpression('/<header[^>]*class="[^"]*bg-background[^\"]*text-foreground/', $html);
        $this->assertMatchesRegularExpression('/<footer[^>]*class="[^"]*\bframe\b/', $html);
        $this->assertStringNotContainsString('data-announcement', $html);
    }

    public function test_sale_badge_is_lime_with_asphalt_text(): void
    {
        $html = view('components.badge', ['variant' => 'sale', 'slot' => '-20%'])->render();

        $this->assertStringContainsString('bg-lime', $html);
        $this->assertStringContainsString('text-asphalt', $html);
    }

    public function test_button_has_a_stage_variant_for_the_lime_hero(): void
    {
        $html = view('components.button', ['variant' => 'stage', 'slot' => 'Go'])->render();

        $this->assertStringContainsString('bg-asphalt', $html);
        $this->assertStringContainsString('text-lime', $html);
    }
}
