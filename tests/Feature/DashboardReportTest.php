<?php

namespace Tests\Feature;

use App\Enums\LedgerEntryType;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\PayoutStatus;
use App\Filament\Admin\Widgets\PlatformStats;
use App\Filament\Seller\Widgets\BalanceStats;
use App\Models\Checkout;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payout;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\SellerLedgerEntry;
use App\Models\User;
use App\Services\Report\SalesReport;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardReportTest extends TestCase
{
    use RefreshDatabase;

    private User $sellerA;

    private User $sellerB;

    protected function setUp(): void
    {
        parent::setUp();

        // 10:00 in Jakarta on 3 Dec 2026.
        $this->travelTo(CarbonImmutable::parse('2026-12-03 03:00:00', 'UTC'));
        config(['marketplace.report_timezone' => 'Asia/Jakarta', 'marketplace.low_stock_threshold' => 3]);

        $this->sellerA = User::factory()->seller()->create();
        $this->sellerB = User::factory()->seller()->create();
    }

    public function test_admin_figures_match_the_fixture(): void
    {
        // Paid checkout with a voucher: one completed order (A) and one shipped order (B).
        $paid = Checkout::factory()->create(['payment_status' => PaymentStatus::Paid, 'paid_at' => now(), 'items_total' => 300000, 'shipping_total' => 30000, 'discount_total' => 20000, 'grand_total' => 310000]);
        $this->order($this->sellerA, OrderStatus::Completed, 200000, $paid);
        $this->order($this->sellerB, OrderStatus::Shipped, 100000, $paid);
        // Unpaid and expired checkouts do not count toward GMV or sales.
        $this->order($this->sellerA, OrderStatus::PendingPayment, 500000);
        $this->order($this->sellerA, OrderStatus::Expired, 700000, paidAt: null);
        Payout::factory()->create(['seller_id' => $this->sellerA->id, 'amount' => 60000, 'status' => PayoutStatus::Requested]);
        Payout::factory()->create(['seller_id' => $this->sellerA->id, 'amount' => 90000, 'status' => PayoutStatus::Paid]);
        Checkout::factory()->create(['payment_status' => PaymentStatus::Expired, 'refund_required_at' => now()]);

        $report = app(SalesReport::class)->admin();

        $this->assertSame(310000, $report['gmv']);
        $this->assertSame(1, $report['paid_checkouts']);
        $this->assertSame(20000, $report['voucher_cost']);
        $this->assertSame(10000, $report['commission_earned']); // 5% of 200.000
        $this->assertSame(5000, $report['commission_pending']); // 5% of 100.000
        $this->assertSame(['count' => 1, 'amount' => 60000], $report['payouts_requested']);
        $this->assertSame(1, $report['refunds_open']);
        $this->assertSame([
            OrderStatus::Completed->value => 1,
            OrderStatus::Expired->value => 1,
            OrderStatus::PendingPayment->value => 1,
            OrderStatus::Shipped->value => 1,
        ], collect($report['order_counts'])->sortKeys()->all());

        $this->get(route('filament.admin.pages.dashboard'))->assertRedirect(); // guests are sent to login
        $this->actingAs(User::factory()->admin()->create());
        Filament::setCurrentPanel('admin');
        Livewire::test(PlatformStats::class)->assertSee('Rp 310.000');
    }

    public function test_daily_sales_are_zero_filled_and_follow_the_jakarta_day(): void
    {
        // 18:30 UTC on 2 Dec is 01:30 on 3 Dec in Jakarta: it belongs to today.
        $this->order($this->sellerA, OrderStatus::Paid, 150000, paidAt: CarbonImmutable::parse('2026-12-02 18:30:00', 'UTC'));
        // 16:00 UTC on 2 Dec is 23:00 on 2 Dec in Jakarta: yesterday.
        $this->order($this->sellerA, OrderStatus::Processing, 80000, paidAt: CarbonImmutable::parse('2026-12-02 16:00:00', 'UTC'));
        // Older than the 30-day window.
        $this->order($this->sellerA, OrderStatus::Completed, 999000, paidAt: now()->subDays(40));

        $daily = app(SalesReport::class)->admin()['daily'];

        $this->assertCount(30, $daily);
        $this->assertSame('2026-11-04', $daily->first()['date']);
        $this->assertSame(['date' => '2026-12-03', 'orders' => 1, 'revenue' => 150000], $daily->last());
        $this->assertSame(['date' => '2026-12-02', 'orders' => 1, 'revenue' => 80000], $daily[28]);
        $this->assertSame(230000, $daily->sum('revenue'));
    }

    public function test_top_products_rank_sold_items_by_quantity(): void
    {
        $order = $this->order($this->sellerA, OrderStatus::Paid, 300000);
        OrderItem::factory()->create(['order_id' => $order->id, 'product_title' => 'Hoodie Abu', 'quantity' => 3, 'line_total' => 300000]);
        OrderItem::factory()->create(['order_id' => $order->id, 'product_title' => 'Sneaker Putih', 'quantity' => 1, 'line_total' => 450000]);
        $cancelled = $this->order($this->sellerA, OrderStatus::Cancelled, 100000);
        OrderItem::factory()->create(['order_id' => $cancelled->id, 'product_title' => 'Batal', 'quantity' => 9, 'line_total' => 100000]);

        $top = app(SalesReport::class)->admin()['top_products'];

        $this->assertSame(['Hoodie Abu', 'Sneaker Putih'], $top->pluck('product_title')->all());
        $this->assertSame([3, 300000], [$top[0]->quantity, $top[0]->revenue]);
    }

    public function test_seller_dashboard_only_counts_the_sellers_own_data(): void
    {
        $this->order($this->sellerA, OrderStatus::Paid, 100000);
        $this->order($this->sellerA, OrderStatus::Completed, 200000);
        $this->order($this->sellerB, OrderStatus::Processing, 900000);
        $this->order($this->sellerB, OrderStatus::Completed, 800000);
        SellerLedgerEntry::factory()->create(['seller_id' => $this->sellerA->id, 'type' => LedgerEntryType::Credit, 'amount' => 205000, 'balance_after' => 205000]);
        SellerLedgerEntry::factory()->create(['seller_id' => $this->sellerB->id, 'type' => LedgerEntryType::Credit, 'amount' => 775000, 'balance_after' => 775000]);
        Payout::factory()->create(['seller_id' => $this->sellerA->id, 'amount' => 55000, 'status' => PayoutStatus::Requested]);

        $lowA = ProductVariant::factory()->for(Product::factory()->for($this->sellerA, 'seller'))->create(['stock' => 2, 'is_active' => true]);
        ProductVariant::factory()->for(Product::factory()->for($this->sellerA, 'seller'))->create(['stock' => 10]);
        ProductVariant::factory()->for(Product::factory()->for($this->sellerA, 'seller'))->inactive()->create(['stock' => 0]);
        ProductVariant::factory()->for(Product::factory()->for($this->sellerB, 'seller'))->create(['stock' => 1]);

        $report = app(SalesReport::class)->seller($this->sellerA);

        $this->assertSame([OrderStatus::Completed->value => 1, OrderStatus::Paid->value => 1], collect($report['order_counts'])->sortKeys()->all());
        $this->assertSame(1, $report['to_process']);
        $this->assertSame(205000, $report['earned']); // 200.000 + 15.000 shipping - 10.000 commission
        $this->assertSame(110000, $report['in_progress']);
        $this->assertSame(205000, $report['balance']);
        $this->assertSame(150000, $report['available']);
        $this->assertSame([$lowA->id], $report['low_stock']->pluck('id')->all());
        $this->assertSame(300000, $report['daily']->sum('revenue'));

        $this->actingAs($this->sellerA);
        Filament::setCurrentPanel('seller');
        Livewire::test(BalanceStats::class)
            ->assertSee('Rp 150.000')
            ->assertDontSee('Rp 775.000');
    }

    public function test_only_the_right_roles_can_open_each_dashboard(): void
    {
        $customer = User::factory()->customer()->create();

        $this->actingAs($customer)->get(route('filament.admin.pages.dashboard'))->assertForbidden();
        $this->actingAs($customer)->get(route('filament.seller.pages.dashboard'))->assertForbidden();
        $this->actingAs($this->sellerA)->get(route('filament.admin.pages.dashboard'))->assertForbidden();
    }

    private function order(User $seller, OrderStatus $status, int $subtotal, ?Checkout $checkout = null, ?\DateTimeInterface $paidAt = null): Order
    {
        $sold = in_array($status, SalesReport::SOLD, true);
        $checkout ??= Checkout::factory()->create(['payment_status' => $sold ? PaymentStatus::Paid : PaymentStatus::Pending]);
        $commission = Order::commissionFor($subtotal, 500);

        return Order::factory()->create([
            'checkout_id' => $checkout->id,
            'seller_id' => $seller->id,
            'status' => $status,
            'subtotal' => $subtotal,
            'shipping_cost' => 15000,
            'commission_amount' => $commission,
            'seller_net' => $subtotal + 15000 - $commission,
            'paid_at' => $sold ? ($paidAt ?? now()) : null,
        ]);
    }
}
