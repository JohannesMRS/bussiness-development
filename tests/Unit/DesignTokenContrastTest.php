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

    /**
     * Street Poster palette (docs/design-system/colors.md): [foreground, background] pairs that must hold in both themes.
     *
     * @return list<array{string, string}>
     */
    public static function posterPairs(): array
    {
        return [
            ['asphalt', 'warm-white'], // body text and primary button on the shop floor
            ['warm-white', 'asphalt'], // header, announcement bar, footer
            ['asphalt', 'lime'],       // hero copy and discount badge on the Lime stage
            ['lime', 'asphalt'],       // hero button label and Lime button on Asphalt surfaces
            ['lime', 'graphite'],      // Lime accent on dark cards
            ['warm-white', 'graphite'],
            ['signal', 'warm-white'],  // links on light pages
            ['signal', 'asphalt'],     // links on dark pages
        ];
    }

    #[DataProvider('posterPairs')]
    public function test_street_poster_pairs_meet_aa(string $foreground, string $background): void
    {
        // Palette primitives are theme-independent, except `signal`, which lightens on dark pages.
        $theme = $foreground === 'signal' && $background === 'asphalt' ? 'dark' : 'root';
        $ratio = $this->ratio($this->token($theme, $foreground), $this->token($theme, $background));

        $this->assertGreaterThanOrEqual(4.5, $ratio, sprintf('%s on %s is %.2f:1', $foreground, $background, $ratio));
    }

    /**
     * The Asphalt frame re-maps tokens (`.frame` in app.css) so header, announcement bar and footer match in both themes.
     *
     * @return list<array{string, string, float}>
     */
    public static function framePairs(): array
    {
        return [
            ['foreground', 'background', 4.5],
            ['muted-foreground', 'background', 4.5],
            ['muted-foreground', 'muted', 4.5],
            ['muted-foreground', 'card', 4.5],
            ['primary-foreground', 'primary', 4.5],
            ['accent-foreground', 'accent', 4.5],
            ['primary', 'background', 4.5], // Lime accents (cart badge, icons, voucher code) on Asphalt
            ['ring', 'background', 3.0],
        ];
    }

    #[DataProvider('framePairs')]
    public function test_asphalt_frame_pairs_meet_contrast(string $foreground, string $background, float $minimum): void
    {
        $themes = self::$themes ??= $this->parseThemes();
        $frame = array_merge($themes['root'], $themes['frame'] ?? []);
        $this->assertNotEmpty($themes['frame'] ?? [], '.frame block is missing from app.css.');

        $ratio = $this->ratio($frame[$foreground], $frame[$background]);

        $this->assertGreaterThanOrEqual($minimum, $ratio, sprintf('frame: %s on %s is %.2f:1', $foreground, $background, $ratio));
    }

    public function test_lime_is_never_usable_as_text_or_line_on_warm_white(): void
    {
        // "Lime lives on dark; black lives on light": on the shop floor Lime may only be a filled block with Asphalt text.
        $ratio = $this->ratio($this->token('root', 'lime'), $this->token('root', 'warm-white'));

        $this->assertLessThan(3.0, $ratio, 'Lime on Warm White must stay a forbidden text/line pair (documented in colors.md).');
    }

    public function test_focus_ring_meets_non_text_contrast_in_both_themes(): void
    {
        foreach (['root', 'dark'] as $theme) {
            $ratio = $this->ratio($this->token($theme, 'ring'), $this->token($theme, 'background'));

            $this->assertGreaterThanOrEqual(3.0, $ratio, sprintf('%s: ring on background is %.2f:1', $theme, $ratio));
        }
    }

    public function test_dark_signal_is_lighter_than_light_signal(): void
    {
        $this->assertNotSame($this->token('root', 'signal'), $this->token('dark', 'signal'), 'signal must be overridden in .dark.');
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

        foreach (['root' => '/:root\s*\{(.*?)\}/s', 'dark' => '/\.dark\s*\{(.*?)\}/s', 'frame' => '/\.frame\s*\{(.*?)\}/s'] as $theme => $pattern) {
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
