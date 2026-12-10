<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\SellerApplicationDecided;
use Illuminate\Auth\Events\Registered;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class SellerOnboardingTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, string> */
    private function application(array $overrides = []): array
    {
        return [
            'name' => 'Raka Penjual',
            'email' => 'raka@toko.test',
            'password' => 'password-kuat-1',
            'password_confirmation' => 'password-kuat-1',
            'whatsapp_number' => '0812 3456 7890',
            'bussiness_name' => 'Toko Raka',
            'bussiness_description' => 'Sepatu dan hoodie pilihan.',
            ...$overrides,
        ];
    }

    public function test_register_offers_two_account_types(): void
    {
        $this->get(route('register'))->assertOk()
            ->assertSee(route('register.seller'), false)
            ->assertSee('Daftar sebagai seller')
            ->assertSee('aria-current="page"', false);

        $this->get(route('register.seller'))->assertOk()
            ->assertSee(route('register'), false)
            ->assertSee('name="bussiness_name"', false)
            ->assertSee('name="whatsapp_number"', false);
    }

    public function test_a_seller_application_creates_a_pending_seller_and_asks_for_email_verification(): void
    {
        Event::fake([Registered::class]);

        $this->post(route('register.seller'), $this->application())->assertRedirect(route('verification.notice'));

        $seller = User::where('email', 'raka@toko.test')->sole();
        $this->assertSame([User::ROLE_SELLER, User::SELLER_PENDING, '6281234567890', 'Toko Raka'], [$seller->role, $seller->seller_status, $seller->whatsapp_number, $seller->bussiness_name]);
        $this->assertNull($seller->email_verified_at);
        $this->assertAuthenticatedAs($seller);
        Event::assertDispatched(Registered::class);
    }

    public function test_the_application_needs_the_business_details(): void
    {
        $this->post(route('register.seller'), $this->application(['bussiness_name' => '', 'whatsapp_number' => '123', 'bussiness_description' => '']))
            ->assertSessionHasErrors(['bussiness_name', 'whatsapp_number', 'bussiness_description']);

        $this->assertSame(0, User::count());
    }

    public function test_the_normal_register_form_still_creates_a_customer(): void
    {
        $this->post(route('register'), ['name' => 'Pembeli', 'email' => 'pembeli@test.test', 'password' => 'password-kuat-1', 'password_confirmation' => 'password-kuat-1', 'role' => 'seller']);

        $user = User::where('email', 'pembeli@test.test')->sole();
        $this->assertSame(User::ROLE_CUSTOMER, $user->role);
        $this->assertNull($user->seller_status);
    }

    public function test_an_unverified_seller_is_sent_to_verify_the_email_first(): void
    {
        $seller = User::factory()->seller()->pendingSeller()->unverified()->create();

        $this->actingAs($seller)->get(route('seller.index'))->assertRedirect(route('verification.notice'));
    }

    public function test_a_verified_but_pending_seller_waits_on_the_status_page(): void
    {
        $seller = User::factory()->seller()->pendingSeller()->create();

        $this->actingAs($seller)->get(route('seller.index'))->assertRedirect(route('seller.pending'));
        $this->actingAs($seller)->get(route('seller.product.index'))->assertRedirect(route('seller.pending'));
        $this->actingAs($seller)->get(route('seller.pending'))->assertOk()->assertSee('Menunggu persetujuan admin')->assertSee($seller->bussiness_name);
        $this->assertSame('seller.pending', $seller->homeRoute());
    }

    public function test_verifying_the_email_lands_a_pending_seller_on_the_status_page(): void
    {
        $seller = User::factory()->seller()->pendingSeller()->unverified()->create();
        $url = URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $seller->id, 'hash' => sha1($seller->email)]);

        $this->actingAs($seller)->get($url)->assertRedirectContains('seller/menunggu');
        $this->assertNotNull($seller->fresh()->email_verified_at);
    }

    public function test_a_rejected_seller_sees_the_reason_and_cannot_use_the_dashboard(): void
    {
        $seller = User::factory()->seller()->rejectedSeller('Foto toko tidak jelas.')->create();

        $this->actingAs($seller)->get(route('seller.index'))->assertRedirect(route('seller.pending'));
        $this->actingAs($seller)->get(route('seller.pending'))->assertOk()->assertSee('Pendaftaran belum disetujui')->assertSee('Foto toko tidak jelas.');
    }

    public function test_approved_sellers_and_the_status_page_for_others(): void
    {
        $approved = User::factory()->seller()->create();

        $this->get(route('seller.pending'))->assertRedirect(route('login'));
        $this->actingAs($approved)->get(route('seller.index'))->assertOk();
        $this->actingAs($approved)->get(route('seller.pending'))->assertRedirect(route('seller.index'));
        $this->actingAs(User::factory()->customer()->create())->get(route('seller.pending'))->assertForbidden();
    }

    public function test_admin_approves_a_pending_seller_and_the_seller_is_notified(): void
    {
        Notification::fake();
        $seller = User::factory()->seller()->pendingSeller()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('admin.seller.index'))->assertOk()->assertSee('Menunggu persetujuan')->assertSee($seller->bussiness_name);
        $this->actingAs($admin)->patch(route('admin.seller.approve', $seller))->assertRedirect();

        $seller->refresh();
        $this->assertSame([User::SELLER_APPROVED, true], [$seller->seller_status, $seller->seller_reviewed_at !== null]);
        Notification::assertSentTo($seller, SellerApplicationDecided::class, fn ($n) => $n->approved === true);
        $this->actingAs($seller)->get(route('seller.index'))->assertOk();
    }

    public function test_admin_rejects_with_a_reason_and_reapproval_is_possible(): void
    {
        Notification::fake();
        $seller = User::factory()->seller()->pendingSeller()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->patch(route('admin.seller.reject', $seller), ['reason' => ''])->assertSessionHasErrors('reason');
        $this->actingAs($admin)->patch(route('admin.seller.reject', $seller), ['reason' => 'Data usaha tidak lengkap.'])->assertRedirect();

        $seller->refresh();
        $this->assertSame([User::SELLER_REJECTED, 'Data usaha tidak lengkap.'], [$seller->seller_status, $seller->seller_rejection_reason]);
        Notification::assertSentTo($seller, SellerApplicationDecided::class, fn ($n) => $n->approved === false && $n->reason === 'Data usaha tidak lengkap.');

        $this->actingAs($admin)->patch(route('admin.seller.approve', $seller))->assertRedirect();
        $this->assertSame(User::SELLER_APPROVED, $seller->fresh()->seller_status);
        $this->assertNull($seller->fresh()->seller_rejection_reason);
    }

    public function test_only_admins_decide_and_only_on_sellers(): void
    {
        $pending = User::factory()->seller()->pendingSeller()->create();

        $this->actingAs(User::factory()->seller()->create())->patch(route('admin.seller.approve', $pending))->assertForbidden();
        $this->actingAs(User::factory()->customer()->create())->patch(route('admin.seller.approve', $pending))->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->patch(route('admin.seller.approve', User::factory()->customer()->create()))->assertNotFound();
        $this->assertSame(User::SELLER_PENDING, $pending->fresh()->seller_status);
    }

    public function test_sellers_created_by_the_admin_are_approved_immediately(): void
    {
        $this->actingAs(User::factory()->admin()->create())->post(route('admin.seller.store'), [
            'name' => 'Seller Admin', 'email' => 'dibuat@admin.test', 'password' => 'password-kuat-1', 'password_confirmation' => 'password-kuat-1',
            'whatsapp_number' => '081234567891', 'bussiness_name' => 'Toko Dibuat', 'bussiness_description' => 'Dibuat admin.',
        ]);

        $this->assertSame(User::SELLER_APPROVED, User::where('email', 'dibuat@admin.test')->value('seller_status'));
    }
}
