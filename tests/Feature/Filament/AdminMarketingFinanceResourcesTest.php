<?php

namespace Tests\Feature\Filament;

use App\Filament\Admin\Resources\PaymentEvents\Pages\ManagePaymentEvents;
use App\Filament\Admin\Resources\Reviews\Pages\ManageReviews;
use App\Filament\Admin\Resources\Vouchers\Pages\ManageVouchers;
use App\Models\PaymentEvent;
use App\Models\Review;
use App\Models\User;
use App\Models\Voucher;
use Filament\Actions\CreateAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminMarketingFinanceResourcesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->admin()->create());
        Filament::setCurrentPanel('admin');
    }

    public function test_admin_manages_vouchers_with_validation(): void
    {
        $payload = ['code' => ' promo-akhir ', 'type' => 'percent', 'value' => 10, 'max_discount' => 25000, 'min_spend' => 100000, 'quota' => 50, 'per_customer_limit' => 1, 'is_active' => true];

        Livewire::test(ManageVouchers::class)->callAction(CreateAction::class, [...$payload, 'value' => 150])->assertHasFormErrors(['value']);
        Livewire::test(ManageVouchers::class)->callAction(CreateAction::class, $payload)->assertHasNoFormErrors();
        Livewire::test(ManageVouchers::class)->callAction(CreateAction::class, $payload)->assertHasFormErrors(['code']);

        $voucher = Voucher::sole();
        $this->assertSame('PROMO-AKHIR', $voucher->code);

        Livewire::test(ManageVouchers::class)
            ->callAction(TestAction::make('edit')->table($voucher), [...$payload, 'code' => 'PROMO-AKHIR', 'is_active' => false])
            ->assertHasNoFormErrors();
        $this->assertFalse($voucher->fresh()->is_active);
    }

    public function test_admin_hides_and_restores_a_review_without_deleting_it(): void
    {
        $review = Review::factory()->create();

        Livewire::test(ManageReviews::class)->callAction(TestAction::make('toggle')->table($review));
        $this->assertNotNull($review->fresh()->hidden_at);

        Livewire::test(ManageReviews::class)->callAction(TestAction::make('toggle')->table($review));
        $this->assertNull($review->fresh()->hidden_at);
    }

    public function test_admin_filters_payment_events_by_outcome(): void
    {
        $ok = PaymentEvent::create(['order_code' => 'CO-OK-1', 'source' => 'notification', 'gross_amount' => 406000, 'signature_valid' => true, 'outcome' => 'processed']);
        $bad = PaymentEvent::create(['order_code' => 'CO-BAD-1', 'source' => 'notification', 'gross_amount' => 406000, 'signature_valid' => false, 'outcome' => 'rejected_signature']);

        Livewire::test(ManagePaymentEvents::class)
            ->assertCanSeeTableRecords([$ok, $bad])
            ->filterTable('outcome', 'rejected_signature')
            ->assertCanSeeTableRecords([$bad])
            ->assertCanNotSeeTableRecords([$ok]);
    }
}
