<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReturnPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_about_page_states_the_return_policy_in_both_languages(): void
    {
        $this->get(route('about'))->assertOk()
            ->assertSee('Retur dan tukar ukuran')
            ->assertSee('tidak sesuai dengan katalog')
            ->assertSee('salah memilih ukuran');

        $this->withSession(['locale' => 'en'])->get(route('about'))->assertOk()
            ->assertSee('Returns and exchanges')
            ->assertSee('does not match the catalogue')
            ->assertSee('wrong size');
    }
}
