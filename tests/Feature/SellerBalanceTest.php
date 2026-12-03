<?php

namespace Tests\Feature;

use App\Enums\LedgerEntryType;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\PayoutStatus;
use App\Models\Checkout;
use App\Models\Order;
use App\Models\Payout;
use App\Models\SellerLedgerEntry;
use App\Models\Setting;
use App\Models\User;
use App\Services\Order\OrderStatusService;
use App\Services\Payout\SellerLedger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SellerBalanceTest extends TestCase
{
    use RefreshDatabase;

    private User $seller;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->seller = User::factory()->seller()->create();
    }

    public function test_completing_an_order_credits_the_seller_net_exactly_once(): void
    {
        $order = $this->shippedOrder(sellerNet: 410000);

        $this->actingAs($order->checkout->customer)->post(route('account.orders.complete', [$order->checkout->code, $order->code]));
        app(SellerLedger::class)->creditCompletedOrder($order->fresh());

        $entry = SellerLedgerEntry::sole();
        $this->assertSame([LedgerEntryType::Credit, 410000, 410000, $order->id], [$entry->type, $entry->amount, $entry->balance_after, $entry->order_id]);
        $this->assertSame(410000, app(SellerLedger::class)->balance($this->seller));
    }

    public function test_auto_completed_orders_are_credited_and_balance_runs(): void
    {
        $this->shippedOrder(sellerNet: 100000, shippedDaysAgo: 4);
        $this->shippedOrder(sellerNet: 250000, shippedDaysAgo: 5);

        $this->artisan('orders:auto-complete')->assertSuccessful();

        // Each entry's balance_after is the running total, whichever order completed first.
        $entries = $this->seller->ledgerEntries()->orderBy('id')->get();
        $this->assertCount(2, $entries);
        $this->assertSame($entries[0]->amount, $entries[0]->balance_after);
        $this->assertSame($entries[0]->amount + $entries[1]->amount, $entries[1]->balance_after);
        $this->assertSame(350000, app(SellerLedger::class)->balance($this->seller));
    }

    public function test_backfill_command_credits_completed_orders_without_a_credit_once(): void
    {
        $order = $this->shippedOrder(sellerNet: 120000);
        $order->forceFill(['status' => OrderStatus::Completed, 'completed_at' => now()])->save();

        $this->artisan('ledger:credit-completed')->expectsOutputToContain('dikreditkan: 1')->assertSuccessful();
        $this->artisan('ledger:credit-completed')->expectsOutputToContain('dikreditkan: 0')->assertSuccessful();

        $this->assertSame(120000, app(SellerLedger::class)->balance($this->seller));
    }

    public function test_cancelled_orders_are_never_credited(): void
    {
        $order = $this->shippedOrder(sellerNet: 100000, status: OrderStatus::Paid);

        app(OrderStatusService::class)->transition($order, OrderStatus::Cancelled, User::factory()->admin()->create(), ['reason' => 'x']);

        $this->assertSame(0, SellerLedgerEntry::count());
    }

    public function test_payout_request_is_limited_by_minimum_and_available_balance(): void
    {
        $this->credit(300000);

        $this->actingAs($this->seller)->post(route('seller.balance.payout'), $this->payoutPayload(40000))->assertSessionHasErrors('amount');
        $this->actingAs($this->seller)->post(route('seller.balance.payout'), $this->payoutPayload(300001))->assertSessionHasErrors('amount');
        $this->actingAs($this->seller)->post(route('seller.balance.payout'), $this->payoutPayload(200000))->assertSessionHasNoErrors();

        $this->assertSame(100000, app(SellerLedger::class)->available($this->seller));
        $this->assertSame(300000, app(SellerLedger::class)->balance($this->seller));

        // The pending request already reserves 200.000, so another 150.000 is too much.
        $this->actingAs($this->seller)->post(route('seller.balance.payout'), $this->payoutPayload(150000))->assertSessionHasErrors('amount');
        $this->assertSame(1, Payout::count());
    }

    public function test_seller_id_and_status_cannot_be_injected_into_a_request(): void
    {
        $this->credit(300000);
        $other = User::factory()->seller()->create();

        $this->actingAs($this->seller)->post(route('seller.balance.payout'), [...$this->payoutPayload(100000), 'seller_id' => $other->id, 'status' => 'paid']);

        $payout = Payout::sole();
        $this->assertSame([$this->seller->id, PayoutStatus::Requested], [$payout->seller_id, $payout->status]);
    }

    public function test_admin_marks_payout_paid_with_proof_and_the_ledger_is_debited(): void
    {
        $this->credit(300000);
        $payout = $this->requestedPayout(200000);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.payouts.pay', $payout), ['proof' => UploadedFile::fake()->image('bukti.jpg')])->assertSessionHasNoErrors();

        $payout->refresh();
        $this->assertSame(PayoutStatus::Paid, $payout->status);
        $this->assertSame($admin->id, $payout->processed_by);
        Storage::disk('local')->assertExists($payout->proof_path);
        $this->assertSame(100000, app(SellerLedger::class)->balance($this->seller));
        $this->assertSame(100000, app(SellerLedger::class)->available($this->seller));

        $this->actingAs($admin)->post(route('admin.payouts.pay', $payout), ['proof' => UploadedFile::fake()->image('lagi.jpg')])->assertSessionHasErrors('payout');
        $this->assertSame(1, SellerLedgerEntry::where('type', LedgerEntryType::Debit)->count());
        $this->assertCount(1, Storage::disk('local')->allFiles('payout-proofs'));
    }

    public function test_rejected_payout_frees_the_balance_again(): void
    {
        $this->credit(300000);
        $payout = $this->requestedPayout(300000);

        $this->actingAs(User::factory()->admin()->create())->post(route('admin.payouts.reject', $payout), ['note' => 'Nama rekening tidak sesuai'])->assertSessionHasNoErrors();

        $this->assertSame(PayoutStatus::Rejected, $payout->fresh()->status);
        $this->assertSame(300000, app(SellerLedger::class)->available($this->seller));
        $this->actingAs($this->seller)->get(route('seller.balance.index'))->assertOk()->assertSee('Nama rekening tidak sesuai');
    }

    public function test_proof_is_private_to_the_seller_and_admins(): void
    {
        $this->credit(300000);
        $payout = $this->requestedPayout(100000);
        $this->actingAs(User::factory()->admin()->create())->post(route('admin.payouts.pay', $payout), ['proof' => UploadedFile::fake()->create('bukti.pdf', 10, 'application/pdf')]);

        $this->actingAs($this->seller)->get(route('seller.balance.proof', $payout->id))->assertOk()->assertDownload();
        $this->actingAs(User::factory()->seller()->create())->get(route('seller.balance.proof', $payout->id))->assertNotFound();
        $this->actingAs($this->seller)->get(route('admin.payouts.proof', $payout))->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get(route('admin.payouts.proof', $payout))->assertOk();
    }

    public function test_admin_changes_commission_for_new_orders_only(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->put(route('admin.settings.update'), ['commission_percent' => '60'])->assertSessionHasErrors('commission_percent');
        $this->actingAs($admin)->put(route('admin.settings.update'), ['commission_percent' => '7.5'])->assertSessionHasNoErrors();
        $this->actingAs($this->seller)->put(route('admin.settings.update'), ['commission_percent' => '0'])->assertForbidden();

        $this->assertSame(750, Setting::commissionBp());
        $this->actingAs($admin)->get(route('admin.settings.edit'))->assertOk()->assertSee('value="7.5"', false);
    }

    public function test_admin_records_a_manual_refund(): void
    {
        $checkout = Checkout::factory()->create(['payment_status' => PaymentStatus::Expired, 'refund_required_at' => now()]);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.refunds.complete', $checkout->code), ['refund_note' => 'Refund via dashboard Midtrans'])->assertRedirect(route('admin.orders.index'));

        $checkout->refresh();
        $this->assertNotNull($checkout->refund_completed_at);
        $this->assertSame($admin->id, $checkout->refund_completed_by);
        $this->actingAs($admin)->get(route('admin.orders.index'))->assertDontSee('Perlu refund manual');
        $this->actingAs($admin)->post(route('admin.refunds.complete', $checkout->code), ['refund_note' => 'lagi'])->assertNotFound();
    }

    public function test_pages_render_and_are_role_protected(): void
    {
        $payout = $this->requestedPayout(100000);

        $this->actingAs($this->seller)->get(route('seller.balance.index'))->assertOk()->assertSee('Saldo & pencairan', false);
        $this->actingAs($this->seller)->get(route('admin.payouts.index'))->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get(route('admin.payouts.index'))->assertOk()->assertSee('#'.$payout->id);
        $this->actingAs(User::factory()->admin()->create())->get(route('admin.payouts.show', $payout))->assertOk();
    }

    private function shippedOrder(int $sellerNet, int $shippedDaysAgo = 1, OrderStatus $status = OrderStatus::Shipped): Order
    {
        $checkout = Checkout::factory()->create(['payment_status' => PaymentStatus::Paid]);

        return Order::factory()->for($checkout)->for($this->seller, 'seller')->create([
            'code' => $checkout->code.'-1',
            'status' => $status,
            'seller_net' => $sellerNet,
            'tracking_number' => 'JNE1',
            'shipped_at' => $status === OrderStatus::Shipped ? now()->subDays($shippedDaysAgo) : null,
        ])->load('checkout.customer');
    }

    private function credit(int $sellerNet): void
    {
        $order = $this->shippedOrder($sellerNet);
        app(OrderStatusService::class)->transition($order, OrderStatus::Completed, null);
    }

    private function requestedPayout(int $amount): Payout
    {
        return Payout::factory()->for($this->seller, 'seller')->create(['amount' => $amount]);
    }

    /**
     * @return array<string, mixed>
     */
    private function payoutPayload(int $amount): array
    {
        return ['amount' => $amount, 'bank_name' => 'BCA', 'account_name' => 'Raka Pratama', 'account_number' => '1234567890'];
    }
}
