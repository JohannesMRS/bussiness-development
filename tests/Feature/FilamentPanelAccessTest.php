<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FilamentPanelAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admins_open_the_admin_panel(): void
    {
        $this->get('/admin')->assertRedirect(route('login'));
        $this->actingAs(User::factory()->customer()->create())->get('/admin')->assertForbidden();
        $this->actingAs(User::factory()->seller()->create())->get('/admin')->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get('/admin')->assertOk()->assertSee('klaso-panel.css', false);
    }

    public function test_only_approved_verified_active_sellers_open_the_seller_panel(): void
    {
        $this->get('/seller')->assertRedirect(route('login'));
        $this->actingAs(User::factory()->customer()->create())->get('/seller')->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get('/seller')->assertForbidden();
        $this->actingAs(User::factory()->seller()->pendingSeller()->create())->get('/seller')->assertRedirect(route('seller.pending'));
        $this->actingAs(User::factory()->seller()->create(['is_active' => false]))->get('/seller')->assertForbidden();
        $this->actingAs(User::factory()->seller()->create())->get('/seller')->assertOk();
    }

    public function test_the_user_menu_signs_out_through_the_shared_logout_and_links_to_the_storefront(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get('/admin')->assertOk()
            ->assertSee(route('logout'), false)->assertSee(route('home'), false)->assertSee(route('profile.edit'), false);
    }
}
