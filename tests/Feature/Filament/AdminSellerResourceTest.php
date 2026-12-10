<?php

namespace Tests\Feature\Filament;

use App\Filament\Admin\Resources\Sellers\Pages\CreateSeller;
use App\Filament\Admin\Resources\Sellers\Pages\ListSellers;
use App\Models\User;
use App\Notifications\SellerApplicationDecided;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class AdminSellerResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->admin()->create());
        Filament::setCurrentPanel('admin');
    }

    public function test_the_list_shows_only_sellers_with_their_status(): void
    {
        $pending = User::factory()->seller()->pendingSeller()->create();
        $approved = User::factory()->seller()->create();
        $customer = User::factory()->customer()->create();

        Livewire::test(ListSellers::class)
            ->assertCanSeeTableRecords([$pending, $approved])
            ->assertCanNotSeeTableRecords([$customer])
            ->filterTable('seller_status', User::SELLER_PENDING)
            ->assertCanSeeTableRecords([$pending])
            ->assertCanNotSeeTableRecords([$approved]);
    }

    public function test_admin_approves_a_pending_seller_and_the_seller_is_notified(): void
    {
        Notification::fake();
        $seller = User::factory()->seller()->pendingSeller()->create();

        Livewire::test(ListSellers::class)->callAction(TestAction::make('approve')->table($seller));

        $seller->refresh();
        $this->assertTrue($seller->isApprovedSeller());
        $this->assertNotNull($seller->seller_reviewed_at);
        Notification::assertSentTo($seller, SellerApplicationDecided::class, fn ($n) => $n->approved === true);
    }

    public function test_admin_rejects_with_a_reason_and_can_approve_again(): void
    {
        Notification::fake();
        $seller = User::factory()->seller()->pendingSeller()->create();

        Livewire::test(ListSellers::class)
            ->callAction(TestAction::make('reject')->table($seller), ['reason' => ''])
            ->assertHasFormErrors(['reason' => 'required']);
        Livewire::test(ListSellers::class)
            ->callAction(TestAction::make('reject')->table($seller), ['reason' => 'Foto toko tidak jelas.']);

        $seller->refresh();
        $this->assertSame([User::SELLER_REJECTED, 'Foto toko tidak jelas.'], [$seller->seller_status, $seller->seller_rejection_reason]);
        Notification::assertSentTo($seller, SellerApplicationDecided::class, fn ($n) => $n->approved === false && $n->reason === 'Foto toko tidak jelas.');

        Livewire::test(ListSellers::class)->callAction(TestAction::make('approve')->table($seller));
        $seller->refresh();
        $this->assertTrue($seller->isApprovedSeller());
        $this->assertNull($seller->seller_rejection_reason);
    }

    public function test_sellers_created_by_the_admin_are_approved_active_and_verified(): void
    {
        Livewire::test(CreateSeller::class)->fillForm([
            'name' => 'Rani', 'email' => 'rani@example.test', 'password' => 'rahasia-banget-1', 'password_confirmation' => 'rahasia-banget-1',
            'bussiness_name' => 'Rani Kicks', 'whatsapp_number' => '0812 3456 7890', 'bussiness_description' => 'Sneakers pilihan.',
        ])->call('create')->assertHasNoFormErrors();

        $seller = User::where('email', 'rani@example.test')->sole();
        $this->assertTrue($seller->isApprovedSeller());
        $this->assertTrue($seller->is_active && $seller->hasVerifiedEmail());
        $this->assertSame('6281234567890', $seller->whatsapp_number);
        $this->assertTrue(Hash::check('rahasia-banget-1', $seller->password));
    }

    public function test_admin_resets_a_seller_password(): void
    {
        $seller = User::factory()->seller()->create();

        Livewire::test(ListSellers::class)
            ->callAction(TestAction::make('resetPassword')->table($seller), ['password' => 'sandi-baru-aman-9', 'password_confirmation' => 'sandi-baru-aman-9'])
            ->assertHasNoFormErrors();

        $this->assertTrue(Hash::check('sandi-baru-aman-9', $seller->fresh()->password));
    }
}
