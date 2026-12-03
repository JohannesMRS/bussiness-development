<?php

namespace Tests\Feature\Components;

use Illuminate\View\ViewException;
use Tests\TestCase;

class UiComponentsTest extends TestCase
{
    public function test_button_renders_a_link_or_a_button_with_touch_height(): void
    {
        $this->blade('<x-button href="/katalog">Belanja</x-button>')
            ->assertSee('<a href="/katalog"', false)
            ->assertSee('min-h-11', false)
            ->assertDontSee('<button', false);

        $this->blade('<x-button type="submit" variant="destructive" size="lg">Hapus</x-button>')
            ->assertSee('<button type="submit"', false)
            ->assertSee('bg-destructive', false)
            ->assertSee('min-h-12', false);
    }

    public function test_legacy_button_variants_map_to_design_system_variants(): void
    {
        $this->blade('<x-button variant="quiet">x</x-button>')->assertSee('hover:bg-accent', false)->assertDontSee('bg-primary', false);
        $this->blade('<x-button variant="danger">x</x-button>')->assertSee('bg-destructive', false);
        $this->blade('<x-primary-button>Simpan</x-primary-button>')->assertSee('bg-primary', false)->assertSee('type="submit"', false);
    }

    public function test_icon_button_keeps_its_accessible_name(): void
    {
        $this->blade('<x-button size="icon" aria-label="Buka menu"><x-icon name="menu" /></x-button>')
            ->assertSee('aria-label="Buka menu"', false)
            ->assertSee('h-11 w-11', false)
            ->assertSee('aria-hidden="true"', false);
    }

    public function test_unknown_icon_name_fails_loudly(): void
    {
        $this->expectException(ViewException::class);

        $this->blade('<x-icon name="does-not-exist" />');
    }

    public function test_price_shows_the_compare_price_only_when_it_is_higher(): void
    {
        $this->blade('<x-price :amount="399000" :compare="459000" />')
            ->assertSee('Rp 399.000')
            ->assertSee('<s class', false)
            ->assertSee('Rp 459.000')
            ->assertSee('tabular-nums', false);

        $this->blade('<x-price :amount="399000" :compare="300000" />')->assertDontSee('<s class', false)->assertDontSee('Rp 300.000');
    }

    public function test_rating_renders_nothing_without_reviews(): void
    {
        $this->assertSame('', trim((string) $this->blade('<x-rating :average="null" :count="0" />')));

        $this->blade('<x-rating :average="4.5" :count="12" />')->assertSee('4,5')->assertSee('(12)');
    }

    public function test_input_error_is_announced_and_linkable(): void
    {
        $this->blade('<x-input-error id="email-error" :messages="[\'Email wajib diisi.\']" />')
            ->assertSee('id="email-error"', false)
            ->assertSee('role="alert"', false)
            ->assertSee('Email wajib diisi.');

        $this->blade('<x-text-input name="email" :invalid="true" aria-describedby="email-error" />')
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('border-destructive', false);
    }

    public function test_swatch_has_a_text_name(): void
    {
        $this->blade('<x-swatch hex="#111111" label="Hitam" />')
            ->assertSee('background-color: #111111', false)
            ->assertSee('<span class="sr-only">Hitam</span>', false);

        // An unsafe value never reaches the style attribute.
        $this->blade('<x-swatch hex="red;background:url(x)" label="Aneh" />')->assertDontSee('url(x)', false);
    }
}
