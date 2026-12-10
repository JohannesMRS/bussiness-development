<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Filament\Admin\Resources\Refunds\Pages\ManageRefunds;
use App\Models\Checkout;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PaymentEvent;
use App\Models\ProductVariant;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use RefreshDatabase;

    private const SERVER_KEY = 'SB-Mid-server-test';

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.midtrans.server_key' => self::SERVER_KEY]);
        Http::preventStrayRequests();
    }

    public function test_pay_creates_a_snap_transaction_once_and_redirects_to_it(): void
    {
        [$checkout] = $this->placedCheckout();
        Http::fake(['app.sandbox.midtrans.com/snap/v1/transactions' => Http::response(['token' => 'snap-token', 'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/snap-token'], 201)]);

        $this->actingAs($checkout->customer)->post(route('account.orders.pay', $checkout->code))
            ->assertRedirect('https://app.sandbox.midtrans.com/snap/v4/redirection/snap-token');
        $this->actingAs($checkout->customer)->post(route('account.orders.pay', $checkout->code))
            ->assertRedirect('https://app.sandbox.midtrans.com/snap/v4/redirection/snap-token');

        Http::assertSentCount(1);
        Http::assertSent(function (Request $request) use ($checkout): bool {
            $items = collect($request['item_details']);

            return $request->hasHeader('Authorization', 'Basic '.base64_encode(self::SERVER_KEY.':'))
                && $request['transaction_details'] === ['order_id' => $checkout->code, 'gross_amount' => $checkout->grand_total]
                && $items->sum(fn (array $item): int => $item['price'] * $item['quantity']) === $checkout->grand_total
                && $request['expiry']['unit'] === 'minute'
                && $request['expiry']['duration'] === 24 * 60
                && $request['callbacks']['finish'] === route('account.orders.payment.finish', $checkout->code);
        });
        $this->assertSame('snap-token', $checkout->fresh()->payment_token);
    }

    public function test_pay_returns_the_snap_token_as_json_for_the_popup(): void
    {
        [$checkout] = $this->placedCheckout();
        Http::fake(['app.sandbox.midtrans.com/snap/v1/transactions' => Http::response(['token' => 'snap-token', 'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/snap-token'], 201)]);

        $this->actingAs($checkout->customer)->postJson(route('account.orders.pay', $checkout->code))
            ->assertOk()
            ->assertExactJson([
                'token' => 'snap-token',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/snap-token',
                'finish_url' => route('account.orders.payment.finish', $checkout->code),
            ]);
    }

    public function test_pay_json_reports_an_unavailable_gateway_without_redirecting(): void
    {
        config(['services.midtrans.server_key' => '']);
        [$checkout] = $this->placedCheckout();

        $this->actingAs($checkout->customer)->postJson(route('account.orders.pay', $checkout->code))->assertStatus(422)->assertJsonValidationErrors('payment');
    }

    public function test_order_page_wires_the_snap_popup_only_when_a_client_key_exists(): void
    {
        [$checkout] = $this->placedCheckout();
        $url = route('account.orders.show', $checkout->code);

        config(['services.midtrans.client_key' => '']);
        $this->actingAs($checkout->customer)->get($url)->assertOk()->assertDontSee('data-snap-pay', false);

        config(['services.midtrans.client_key' => 'SB-Mid-client-test', 'services.midtrans.is_production' => false]);
        $this->actingAs($checkout->customer)->get($url)->assertOk()
            ->assertSee('data-snap-pay', false)
            ->assertSee('data-snap-client-key="SB-Mid-client-test"', false)
            ->assertSee('data-snap-src="https://app.sandbox.midtrans.com/snap/snap.js"', false);

        config(['services.midtrans.is_production' => true]);
        $this->actingAs($checkout->customer)->get($url)->assertSee('data-snap-src="https://app.midtrans.com/snap/snap.js"', false);
    }

    public function test_snap_items_still_add_up_when_a_voucher_discount_applies(): void
    {
        [$checkout, $order] = $this->placedCheckout(['discount_total' => 15000, 'grand_total' => 200000, 'voucher_code' => 'HEMAT15']);
        $order->forceFill(['discount' => 15000])->save();
        Http::fake(['app.sandbox.midtrans.com/snap/v1/transactions' => Http::response(['token' => 't', 'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/t'], 201)]);

        $this->actingAs($checkout->customer)->post(route('account.orders.pay', $checkout->code));

        Http::assertSent(fn (Request $request): bool => $request['transaction_details']['gross_amount'] === 200000
            && collect($request['item_details'])->sum(fn (array $item): int => $item['price'] * $item['quantity']) === 200000);
    }

    public function test_pay_is_refused_for_expired_or_other_customers_checkouts(): void
    {
        [$checkout] = $this->placedCheckout();

        $this->actingAs(User::factory()->customer()->create())->post(route('account.orders.pay', $checkout->code))->assertNotFound();

        $this->travel(25)->hours();
        $this->actingAs($checkout->customer)->post(route('account.orders.pay', $checkout->code))->assertSessionHasErrors('payment');
    }

    public function test_pay_is_unavailable_without_midtrans_keys(): void
    {
        config(['services.midtrans.server_key' => '']);
        [$checkout] = $this->placedCheckout();

        $this->actingAs($checkout->customer)->post(route('account.orders.pay', $checkout->code))->assertSessionHasErrors('payment');
        $this->actingAs($checkout->customer)->get(route('account.orders.show', $checkout->code))->assertSee('belum diaktifkan');
    }

    public function test_settlement_notification_marks_checkout_and_orders_paid_once(): void
    {
        [$checkout, $order] = $this->placedCheckout();

        $this->notify($checkout, 'settlement')->assertOk();
        $checkout->refresh();
        $paidAt = $checkout->paid_at;

        $this->assertSame(PaymentStatus::Paid, $checkout->payment_status);
        $this->assertSame(['trx-1', 'bank_transfer'], [$checkout->gateway_reference, $checkout->payment_type]);
        $this->assertSame(OrderStatus::Paid, $order->fresh()->status);

        $this->travel(5)->minutes();
        $this->notify($checkout, 'settlement')->assertOk();
        $this->assertTrue($checkout->fresh()->paid_at->equalTo($paidAt));
        $this->assertNull($checkout->fresh()->refund_required_at);
    }

    public function test_capture_needs_an_accepted_fraud_status(): void
    {
        [$checkout] = $this->placedCheckout();

        $this->notify($checkout, 'capture', ['fraud_status' => 'challenge'])->assertOk();
        $this->assertSame(PaymentStatus::Pending, $checkout->fresh()->payment_status);

        $this->notify($checkout, 'capture', ['fraud_status' => 'accept'])->assertOk();
        $this->assertSame(PaymentStatus::Paid, $checkout->fresh()->payment_status);
    }

    public function test_invalid_signature_or_wrong_amount_changes_nothing(): void
    {
        [$checkout] = $this->placedCheckout();

        $this->notify($checkout, 'settlement', ['signature_key' => str_repeat('a', 128)])->assertForbidden();
        $this->notify($checkout, 'settlement', [], amount: '1000.00')->assertStatus(422);
        $this->postJson(route('payment.midtrans.notification'), ['order_id' => $checkout->code, 'transaction_status' => 'settlement'])->assertForbidden();

        $this->assertSame(PaymentStatus::Pending, $checkout->fresh()->payment_status);
    }

    public function test_every_notification_is_kept_as_an_audit_event_with_its_outcome(): void
    {
        [$checkout] = $this->placedCheckout();

        $this->notify($checkout, 'pending')->assertOk();
        $this->notify($checkout, 'settlement')->assertOk();
        $this->notify($checkout, 'settlement')->assertOk(); // Midtrans retries: a second row, still one payment.
        $this->notify($checkout, 'settlement', [], amount: '1000.00')->assertStatus(422);
        $this->notify($checkout, 'settlement', ['signature_key' => str_repeat('a', 128)])->assertForbidden();

        $events = PaymentEvent::orderBy('id')->get();

        $this->assertSame(
            ['processed', 'processed', 'processed', 'amount_mismatch', 'rejected_signature'],
            $events->pluck('outcome')->all(),
        );
        $this->assertSame(['pending', 'settlement', 'settlement', 'settlement', 'settlement'], $events->pluck('transaction_status')->all());
        $this->assertSame([$checkout->id, $checkout->id, $checkout->id, $checkout->id, null], $events->pluck('checkout_id')->all());
        $this->assertSame([true, true, true, true, false], $events->pluck('signature_valid')->all());
        $this->assertSame('notification', $events[0]->source);
        $this->assertSame($checkout->code, $events[0]->order_code);
        $this->assertSame('trx-1', $events[1]->payload['transaction_id']);
        $this->assertNull($events[4]->payload, 'A payload with a bad signature is not stored.');
    }

    public function test_unknown_orders_and_status_checks_are_audited_too(): void
    {
        $payload = ['order_id' => 'payment_notif_test_123', 'status_code' => '200', 'gross_amount' => '10000.00', 'transaction_status' => 'settlement'];
        $payload['signature_key'] = hash('sha512', $payload['order_id'].'200'.'10000.00'.self::SERVER_KEY);
        $this->postJson(route('payment.midtrans.notification'), $payload)->assertNotFound();

        $this->assertSame('unknown_order', PaymentEvent::sole()->outcome);
    }

    public function test_a_failing_audit_write_never_blocks_the_payment(): void
    {
        [$checkout] = $this->placedCheckout();
        Schema::drop('payment_events');

        $this->notify($checkout, 'settlement')->assertOk();

        $this->assertSame(PaymentStatus::Paid, $checkout->fresh()->payment_status);
    }

    public function test_unknown_order_is_not_found(): void
    {
        $payload = ['order_id' => 'payment_notif_test_123', 'status_code' => '200', 'gross_amount' => '10000.00', 'transaction_status' => 'settlement'];
        $payload['signature_key'] = hash('sha512', $payload['order_id'].'200'.'10000.00'.self::SERVER_KEY);

        $this->postJson(route('payment.midtrans.notification'), $payload)->assertNotFound();
    }

    public function test_expire_notification_closes_the_checkout_and_returns_stock(): void
    {
        [$checkout, $order, $variant] = $this->placedCheckout();

        $this->notify($checkout, 'expire', ['status_code' => '407'])->assertOk();

        $this->assertSame(PaymentStatus::Expired, $checkout->fresh()->payment_status);
        $this->assertSame(OrderStatus::Expired, $order->fresh()->status);
        $this->assertSame(10, $variant->fresh()->stock);

        $this->notify($checkout, 'expire', ['status_code' => '407'])->assertOk();
        $this->assertSame(10, $variant->fresh()->stock);
    }

    public function test_deny_leaves_the_checkout_open_for_another_attempt(): void
    {
        [$checkout] = $this->placedCheckout();

        $this->notify($checkout, 'deny', ['status_code' => '202'])->assertOk();

        $this->assertSame(PaymentStatus::Pending, $checkout->fresh()->payment_status);
    }

    public function test_payment_after_the_checkout_closed_is_flagged_for_refund(): void
    {
        [$checkout, $order, $variant] = $this->placedCheckout();
        $this->notify($checkout, 'expire', ['status_code' => '407']);

        $this->notify($checkout, 'settlement')->assertOk();

        $checkout->refresh();
        $this->assertSame(PaymentStatus::Expired, $checkout->payment_status);
        $this->assertNotNull($checkout->refund_required_at);
        $this->assertSame(OrderStatus::Expired, $order->fresh()->status);
        $this->assertSame(10, $variant->fresh()->stock);
        $this->actingAs(User::factory()->admin()->create());
        Filament::setCurrentPanel('admin');
        Livewire::test(ManageRefunds::class)->assertCanSeeTableRecords([$checkout]);
    }

    public function test_returning_from_the_payment_page_checks_status_with_midtrans(): void
    {
        [$checkout] = $this->placedCheckout(['payment_token' => 'snap-token']);
        Http::fake(["api.sandbox.midtrans.com/v2/{$checkout->code}/status" => Http::response($this->statusPayload($checkout, 'settlement'))]);

        $this->actingAs($checkout->customer)->get(route('account.orders.payment.finish', $checkout->code))
            ->assertRedirect(route('account.orders.show', $checkout->code))
            ->assertSessionHas('status', 'Status pembayaran: Lunas.');

        $this->assertSame(PaymentStatus::Paid, $checkout->fresh()->payment_status);
    }

    public function test_customer_cancel_expires_the_gateway_transaction_and_returns_stock(): void
    {
        [$checkout, $order, $variant] = $this->placedCheckout(['payment_token' => 'snap-token']);
        Http::fake([
            "api.sandbox.midtrans.com/v2/{$checkout->code}/status" => Http::response($this->statusPayload($checkout, 'pending')),
            "api.sandbox.midtrans.com/v2/{$checkout->code}/expire" => Http::response(['status_code' => '407', 'transaction_status' => 'expire']),
        ]);

        $this->actingAs($checkout->customer)->post(route('account.orders.cancel', $checkout->code))->assertSessionHasNoErrors();

        $this->assertSame(PaymentStatus::Cancelled, $checkout->fresh()->payment_status);
        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->assertSame(10, $variant->fresh()->stock);
        Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/expire'));
    }

    public function test_customer_cannot_cancel_a_checkout_that_was_paid_meanwhile(): void
    {
        [$checkout, , $variant] = $this->placedCheckout(['payment_token' => 'snap-token']);
        Http::fake(["api.sandbox.midtrans.com/v2/{$checkout->code}/status" => Http::response($this->statusPayload($checkout, 'settlement'))]);

        $this->actingAs($checkout->customer)->post(route('account.orders.cancel', $checkout->code))->assertSessionHasErrors('payment');

        $this->assertSame(PaymentStatus::Paid, $checkout->fresh()->payment_status);
        $this->assertSame(8, $variant->fresh()->stock);
    }

    public function test_cancel_is_refused_when_midtrans_cannot_be_reached(): void
    {
        [$checkout, , $variant] = $this->placedCheckout(['payment_token' => 'snap-token']);
        Http::fake(['*' => Http::response([], 500)]);

        $this->actingAs($checkout->customer)->post(route('account.orders.cancel', $checkout->code))->assertSessionHasErrors('payment');

        $this->assertSame(PaymentStatus::Pending, $checkout->fresh()->payment_status);
        $this->assertSame(8, $variant->fresh()->stock);
    }

    public function test_expire_command_waits_for_the_grace_period_and_returns_stock(): void
    {
        [$checkout, $order, $variant] = $this->placedCheckout();

        $this->travel(24 * 60 + 10)->minutes();
        $this->artisan('orders:expire-unpaid')->assertSuccessful();
        $this->assertSame(PaymentStatus::Pending, $checkout->fresh()->payment_status);

        $this->travel(10)->minutes();
        $this->artisan('orders:expire-unpaid')->expectsOutputToContain('Checkout kedaluwarsa: 1')->assertSuccessful();

        $this->assertSame(PaymentStatus::Expired, $checkout->fresh()->payment_status);
        $this->assertSame(OrderStatus::Expired, $order->fresh()->status);
        $this->assertSame(10, $variant->fresh()->stock);
    }

    public function test_expire_command_records_a_last_minute_payment_instead_of_expiring(): void
    {
        [$checkout, $order] = $this->placedCheckout(['payment_token' => 'snap-token']);
        Http::fake(["api.sandbox.midtrans.com/v2/{$checkout->code}/status" => Http::response($this->statusPayload($checkout, 'settlement'))]);

        $this->travel(25)->hours();
        $this->artisan('orders:expire-unpaid')->expectsOutputToContain('Checkout kedaluwarsa: 0')->assertSuccessful();

        $this->assertSame(PaymentStatus::Paid, $checkout->fresh()->payment_status);
        $this->assertSame(OrderStatus::Paid, $order->fresh()->status);
    }

    public function test_expire_command_skips_a_checkout_when_midtrans_is_down(): void
    {
        [$checkout] = $this->placedCheckout(['payment_token' => 'snap-token']);
        Http::fake(['*' => Http::response([], 503)]);

        $this->travel(25)->hours();
        $this->artisan('orders:expire-unpaid')->assertSuccessful();

        $this->assertSame(PaymentStatus::Pending, $checkout->fresh()->payment_status);
    }

    public function test_simulate_command_marks_a_checkout_paid_locally(): void
    {
        [$checkout] = $this->placedCheckout();

        $this->artisan('payments:simulate', ['code' => $checkout->code])->expectsOutputToContain('Lunas')->assertSuccessful();

        $this->assertSame(PaymentStatus::Paid, $checkout->fresh()->payment_status);
    }

    /**
     * A pending checkout for one order of 2 pcs, with the variant's stock already reduced from 10 to 8.
     *
     * @param  array<string, mixed>  $checkoutAttributes
     * @return array{Checkout, Order, ProductVariant}
     */
    private function placedCheckout(array $checkoutAttributes = []): array
    {
        $variant = ProductVariant::factory()->create(['stock' => 8]);
        $checkout = Checkout::factory()->create(['items_total' => 200000, 'shipping_total' => 15000, 'grand_total' => 215000, ...$checkoutAttributes]);
        $order = Order::factory()->for($checkout)->create(['code' => $checkout->code.'-1', 'subtotal' => 200000, 'shipping_cost' => 15000]);
        OrderItem::factory()->for($order)->create(['product_id' => $variant->product_id, 'product_variant_id' => $variant->id, 'unit_price' => 100000, 'quantity' => 2, 'line_total' => 200000]);

        return [$checkout->load('customer'), $order, $variant];
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function notify(Checkout $checkout, string $status, array $overrides = [], ?string $amount = null): TestResponse
    {
        $payload = [
            'order_id' => $checkout->code,
            'status_code' => '200',
            'gross_amount' => $amount ?? $checkout->grand_total.'.00',
            'transaction_status' => $status,
            'transaction_id' => 'trx-1',
            'payment_type' => 'bank_transfer',
            ...$overrides,
        ];
        $payload['signature_key'] ??= hash('sha512', $payload['order_id'].$payload['status_code'].$payload['gross_amount'].self::SERVER_KEY);

        return $this->postJson(route('payment.midtrans.notification'), $payload);
    }

    /**
     * @return array<string, mixed>
     */
    private function statusPayload(Checkout $checkout, string $status): array
    {
        return [
            'status_code' => $status === 'pending' ? '201' : '200',
            'order_id' => $checkout->code,
            'gross_amount' => $checkout->grand_total.'.00',
            'transaction_status' => $status,
            'transaction_id' => 'trx-1',
            'payment_type' => 'bank_transfer',
        ];
    }
}
