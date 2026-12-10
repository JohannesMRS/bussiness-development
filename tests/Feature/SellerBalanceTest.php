<?php

namespace Tests\Feature;

use App\Enums\LedgerEntryType;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\PayoutStatus;
use App\Filament\Seller\Resources\Payouts\Pages\ManagePayouts;
use App\Models\Checkout;
use App\Models\Order;
use App\Models\Payout;
use App\Models\SellerLedgerEntry;
use App\Models\User;
use App\Services\Order\OrderStatusService;
use App\Services\Payout\PayoutService;
use App\Services\Payout\SellerLedger;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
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

        $this->requestPayout($this->payoutPayload(40000));
        $this->assertSame(0, Payout::count());
        $this->requestPayout($this->payoutPayload(300001));
        $this->requestPayout($this->payoutPayload(200000))->assertHasNoActionErrors();

        $this->assertSame(100000, app(SellerLedger::class)->available($this->seller));
        $this->assertSame(300000, app(SellerLedger::class)->balance($this->seller));

        // The pending request already reserves 200.000, so another 150.000 is too much.
        $this->requestPayout($this->payoutPayload(150000));
        $this->assertSame(1, Payout::count());
    }

    public function test_seller_id_and_status_cannot_be_injected_into_a_request(): void
    {
        $this->credit(300000);
        $other = User::factory()->seller()->create();

        $this->requestPayout([...$this->payoutPayload(100000), 'seller_id' => $other->id, 'status' => 'paid']);

        $payout = Payout::sole();
        $this->assertSame([$this->seller->id, PayoutStatus::Requested], [$payout->seller_id, $payout->status]);
    }

    public function test_proof_is_private_to_the_seller_and_admins(): void
    {
        $this->credit(300000);
        $payout = $this->requestedPayout(100000);
        app(PayoutService::class)->markPaid($payout, User::factory()->admin()->create(), UploadedFile::fake()->create('bukti.pdf', 10, 'application/pdf'));

        $this->actingAs($this->seller)->get(route('seller.balance.proof', $payout->id))->assertOk()->assertDownload();
        $this->actingAs(User::factory()->seller()->create())->get(route('seller.balance.proof', $payout->id))->assertNotFound();
        $this->actingAs($this->seller)->get(route('admin.payouts.proof', $payout))->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get(route('admin.payouts.proof', $payout))->assertOk();
    }

    public function test_pages_render_and_are_role_protected(): void
    {
        $this->requestedPayout(100000);

        $this->actingAs($this->seller)->get(route('filament.seller.resources.saldo.index'))->assertOk()->assertSee('Rp 100.000');
        $this->actingAs($this->seller)->get(route('filament.admin.resources.pencairan.index'))->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get(route('filament.admin.resources.pencairan.index'))->assertOk();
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

    /** @param array<string, mixed> $data */
    private function requestPayout(array $data): Testable
    {
        $this->actingAs($this->seller->fresh());
        Filament::setCurrentPanel('seller');

        return Livewire::test(ManagePayouts::class)->callAction('requestPayout', $data);
    }
}
