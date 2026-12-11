<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Login and register as Street Poster pages: a poster stage beside a hard-edged form (docs/design-system/design.md "Page identities").
 */
class AuthPagesDesignTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_has_a_lime_poster_stage_with_its_own_giant_word(): void
    {
        $html = $this->get(route('login'))->assertOk()->getContent();

        preg_match('/<aside[^>]*data-auth-stage[^>]*>.*?<\/aside>/s', $html, $stage);
        $this->assertNotEmpty($stage);
        $this->assertStringContainsString('bg-lime', $stage[0]);
        $this->assertStringContainsString('aria-hidden="true"', $stage[0]);
        $this->assertMatchesRegularExpression('/font-display[^>]*>\s*'.preg_quote(__('shop.auth.stage_login'), '/').'/', $stage[0]);
        $this->assertStringNotContainsString('data-auth-block', $stage[0]);
        $this->assertStringContainsString('images/campaign/model2-548.png', $stage[0]);
        $this->assertGreaterThanOrEqual(1, substr_count($stage[0], 'text-outline'));
    }

    public function test_register_stage_word_differs_from_login(): void
    {
        $this->assertNotSame(__('shop.auth.stage_login'), __('shop.auth.stage_register'));
        $this->get(route('register'))->assertOk()->assertSee(__('shop.auth.stage_register'));
    }

    public function test_the_stage_is_decorative_and_holds_no_controls(): void
    {
        $html = $this->get(route('login'))->assertOk()->getContent();
        preg_match('/<aside[^>]*data-auth-stage[^>]*>.*?<\/aside>/s', $html, $stage);

        $this->assertDoesNotMatchRegularExpression('/<(a|button|input|form)\b/', $stage[0]);
    }

    public function test_small_screens_keep_the_character_with_a_lime_banner(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('data-auth-banner', false);
    }

    public function test_heading_is_display_type_under_a_heavy_rule_and_the_form_is_hard_edged(): void
    {
        $html = $this->get(route('login'))->assertOk()->getContent();

        preg_match('/<h1[^>]*class="([^"]*)"/', $html, $h1);
        $this->assertStringContainsString('font-display', $h1[1]);
        $this->assertStringContainsString('data-auth-heading', $html);
        $this->assertStringContainsString('border-t-[6px]', $html);
        $this->assertMatchesRegularExpression('/<main[^>]*class="[^"]*auth-form/', $html);
        $this->assertMatchesRegularExpression('/\.auth-form\s+\.form-control\s*\{[^}]*border-width:\s*2px/s', File::get(resource_path('css/app.css')));
    }

    public function test_switching_to_register_is_a_real_button_not_a_text_link(): void
    {
        $html = $this->get(route('login'))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/<a[^>]*href="'.preg_quote(route('register'), '/').'"[^>]*class="[^"]*border[^"]*"[^>]*>\s*'.preg_quote(__('shop.auth.register_link'), '/').'/s', $html);
    }

    public function test_the_other_auth_screens_share_the_heading_component(): void
    {
        foreach (['register', 'confirm-password', 'verify-email', 'reset-password', 'forgot-password'] as $view) {
            $this->assertStringContainsString('<x-auth-heading', File::get(resource_path("views/auth/$view.blade.php")), $view);
        }
    }
}
