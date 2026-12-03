<?php

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Text/background token pairs in resources/css/app.css must meet WCAG AA (4.5:1) in both themes.
 */
class DesignTokenContrastTest extends TestCase
{
    /** @var array<string, array<string, array{int, int, int}>>|null */
    private static ?array $themes = null;

    /**
     * @return list<array{string, string}>
     */
    public static function pairs(): array
    {
        return [
            ['foreground', 'background'],
            ['foreground', 'card'],
            ['muted-foreground', 'background'],
            ['muted-foreground', 'card'],
            ['muted-foreground', 'muted'],
            ['primary-foreground', 'primary'],
            ['secondary-foreground', 'secondary'],
            ['accent-foreground', 'accent'],
            ['destructive-foreground', 'destructive'],
            ['success-foreground', 'success'],
        ];
    }

    #[DataProvider('pairs')]
    public function test_text_pairs_meet_aa_in_both_themes(string $foreground, string $background): void
    {
        foreach (['root', 'dark'] as $theme) {
            $ratio = $this->ratio($this->token($theme, $foreground), $this->token($theme, $background));

            $this->assertGreaterThanOrEqual(4.5, $ratio, sprintf('%s: %s on %s is %.2f:1', $theme, $foreground, $background, $ratio));
        }
    }

    public function test_white_text_on_deep_green_meets_aa(): void
    {
        // Hero and footer panels put white text on the deep brand green in both themes.
        $this->assertGreaterThanOrEqual(4.5, $this->ratio([255, 255, 255], $this->token('root', 'brand-deep')));
    }

    /**
     * @return array{int, int, int}
     */
    private function token(string $theme, string $name): array
    {
        $themes = self::$themes ??= $this->parseThemes();
        $this->assertArrayHasKey($name, $themes[$theme], "Token --$name is missing from the $theme theme.");

        return $themes[$theme][$name];
    }

    /**
     * @return array<string, array<string, array{int, int, int}>>
     */
    private function parseThemes(): array
    {
        $css = (string) file_get_contents(dirname(__DIR__, 2).'/resources/css/app.css');
        $themes = [];

        foreach (['root' => '/:root\s*\{(.*?)\}/s', 'dark' => '/\.dark\s*\{(.*?)\}/s'] as $theme => $pattern) {
            preg_match($pattern, $css, $block);
            preg_match_all('/--([a-z-]+):\s*(\d{1,3})\s+(\d{1,3})\s+(\d{1,3})\s*;/', $block[1] ?? '', $matches, PREG_SET_ORDER);

            foreach ($matches as $match) {
                $themes[$theme][$match[1]] = [(int) $match[2], (int) $match[3], (int) $match[4]];
            }
        }

        // The dark theme only overrides what changes.
        $themes['dark'] = array_merge($themes['root'] ?? [], $themes['dark'] ?? []);

        return $themes + ['root' => []];
    }

    /**
     * @param  array{int, int, int}  $a
     * @param  array{int, int, int}  $b
     */
    private function ratio(array $a, array $b): float
    {
        [$lighter, $darker] = [max($this->luminance($a), $this->luminance($b)), min($this->luminance($a), $this->luminance($b))];

        return ($lighter + 0.05) / ($darker + 0.05);
    }

    /**
     * @param  array{int, int, int}  $rgb
     */
    private function luminance(array $rgb): float
    {
        $channels = array_map(function (int $value): float {
            $channel = $value / 255;

            return $channel <= 0.04045 ? $channel / 12.92 : (($channel + 0.055) / 1.055) ** 2.4;
        }, $rgb);

        return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
    }
}
