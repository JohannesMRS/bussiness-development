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
}
