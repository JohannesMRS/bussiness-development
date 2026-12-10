<?php

namespace Tests\Feature;

use App\Models\PaymentEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPaymentEventsTest extends TestCase
{
    use RefreshDatabase;

    private function event(string $outcome, string $code, bool $valid = true): PaymentEvent
    {
        return PaymentEvent::create([
            'order_code' => $code, 'source' => 'notification', 'transaction_status' => 'settlement', 'payment_type' => 'qris',
            'gross_amount' => 406000, 'signature_valid' => $valid, 'outcome' => $outcome, 'payload' => $valid ? ['order_id' => $code] : null,
        ]);
    }

    public function test_admin_sees_payment_events_and_can_filter_by_outcome(): void
    {
        $this->event('processed', 'CO-OK-1');
        $this->event('rejected_signature', 'CO-BAD-1', valid: false);

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('admin.payment-events.index'))->assertOk()
            ->assertSee('CO-OK-1')->assertSee('CO-BAD-1')->assertSee('Rp 406.000');
        $this->actingAs($admin)->get(route('admin.payment-events.index', ['outcome' => 'rejected_signature']))->assertOk()
            ->assertSee('CO-BAD-1')->assertDontSee('CO-OK-1');
        // An unknown outcome value is ignored rather than trusted.
        $this->actingAs($admin)->get(route('admin.payment-events.index', ['outcome' => 'drop table']))->assertOk()->assertSee('CO-OK-1');
    }

    public function test_only_admins_can_open_the_audit_page(): void
    {
        $this->get(route('admin.payment-events.index'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->seller()->create())->get(route('admin.payment-events.index'))->assertForbidden();
        $this->actingAs(User::factory()->customer()->create())->get(route('admin.payment-events.index'))->assertForbidden();
    }
}
