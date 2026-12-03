<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

class NoLegacyStylesTest extends TestCase
{
    public function test_no_legacy_style_tokens_remain(): void
    {
        $pattern = '/\b(text|bg|border|ring)-(slate|blue|amber|yellow)-\d|\b(text-ink|bg-page|bg-surface|shadow-soft|shadow-card|bg-hero-glow|rounded-3xl|hover:-translate-y)\b|daisyui/';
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

    public function test_radius_follows_the_design_system_and_no_pills(): void
    {
        $css = File::get(resource_path('css/app.css'));
        $this->assertMatchesRegularExpression('/--radius:\s*0\.625rem\s*;/', $css, 'Radius comes from docs/design-system/theme.css.');
        $this->assertStringNotContainsString("DEFAULT: 'var(--radius)'", File::get(base_path('tailwind.config.js')));

        // rounded-full is only for circles: colour swatches, avatars/initials and tiny count/status dots. Never pill-shaped buttons or chips.
        $allowed = [
            'components/swatch.blade.php', 'partials/site-header.blade.php', 'admin/index.blade.php',
            'components/seller-card.blade.php', 'public/sellers/show.blade.php', 'partials/product/purchase-panel.blade.php', 'layouts/navigation.blade.php',
        ];
        $views = collect(File::allFiles(resource_path('views')));
        $hits = $views
            ->filter(fn ($file): bool => str_contains(File::get($file->getPathname()), 'rounded-full'))
            ->map(fn ($file): string => str_replace('\\', '/', $file->getRelativePathname()))
            ->reject(fn (string $path): bool => in_array($path, $allowed, true))
            ->values()
            ->all();
        $this->assertSame([], $hits);

        $this->assertStringNotContainsString('rounded-full', File::get(resource_path('views/components/button.blade.php')));
        $this->assertStringNotContainsString('rounded-full', File::get(resource_path('views/components/badge.blade.php')));
    }
}
