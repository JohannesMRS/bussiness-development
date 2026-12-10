<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Filament\Admin\Resources\Orders\Pages\ViewOrder;
use App\Filament\Seller\Resources\Orders\Pages\ViewOrder as SellerViewOrder;
use App\Models\Checkout;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\Order\OrderStatusService;
use DateTimeInterface;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class OrderStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_seller_cannot_skip_steps(): void
    {
        // Process/ship and other sellers' orders are covered in Filament\SellerPanelTest.
        [$order, $seller] = $this->paidOrder();
        $this->actingAs($seller);
        Filament::setCurrentPanel('seller');

        Livewire::test(SellerViewOrder::class, ['record' => $order->code])->assertActionVisible('process')->assertActionHidden('ship');
        $this->assertSame(OrderStatus::Paid, $order->fresh()->status);
    }

    public function test_customer_confirms_receipt_only_after_shipping(): void
    {
        [$order] = $this->paidOrder();
        $customer = $order->checkout->customer;

        $this->actingAs($customer)->post(route('account.orders.complete', [$order->checkout->code, $order->code]))->assertSessionHasErrors('status');

        $order->forceFill(['status' => OrderStatus::Shipped, 'tracking_number' => 'JNE1', 'shipped_at' => now()])->save();
        $this->actingAs(User::factory()->customer()->create())->post(route('account.orders.complete', [$order->checkout->code, $order->code]))->assertNotFound();
        $this->actingAs($customer)->post(route('account.orders.complete', [$order->checkout->code, $order->code]))->assertSessionHasNoErrors();

        $this->assertSame(OrderStatus::Completed, $order->fresh()->status);
        $this->assertNotNull($order->fresh()->completed_at);
    }

    public function test_service_rejects_actors_that_do_not_own_the_order(): void
    {
        [$order] = $this->paidOrder(OrderStatus::Shipped, shippedAt: now());
        $service = app(OrderStatusService::class);

        foreach ([User::factory()->customer()->create(), User::factory()->seller()->create()] as $stranger) {
            try {
                $service->transition($order, OrderStatus::Completed, $stranger);
                $this->fail('A stranger completed the order.');
            } catch (ValidationException) {
                $this->assertSame(OrderStatus::Shipped, $order->fresh()->status);
            }
        }
    }

    public function test_admin_cancels_a_paid_order_and_stock_returns(): void
    {
        [$order, , $variant] = $this->paidOrder();
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);
        Filament::setCurrentPanel('admin');

        Livewire::test(ViewOrder::class, ['record' => $order->code])->callAction('cancel', ['reason' => 'Stok fisik rusak']);

        $order->refresh();
        $this->assertSame(OrderStatus::Cancelled, $order->status);
        $this->assertSame($admin->id, $order->cancelled_by);
        $this->assertSame('Stok fisik rusak', $order->cancellation_reason);
        $this->assertSame(10, $variant->fresh()->stock);

        Livewire::test(ViewOrder::class, ['record' => $order->code])->assertActionHidden('cancel');
        $this->assertSame(10, $variant->fresh()->stock);
    }

    public function test_admin_cannot_cancel_a_shipped_order(): void
    {
        [$order] = $this->paidOrder(OrderStatus::Shipped);
        $this->actingAs(User::factory()->admin()->create());
        Filament::setCurrentPanel('admin');

        Livewire::test(ViewOrder::class, ['record' => $order->code])->assertActionHidden('cancel');
        $this->assertSame(OrderStatus::Shipped, $order->fresh()->status);
    }

    public function test_order_pages_are_role_protected(): void
    {
        [$order, $seller] = $this->paidOrder();

        $this->actingAs($seller)->get(route('filament.admin.resources.pesanan.index'))->assertForbidden();
        $this->actingAs($order->checkout->customer)->get(route('filament.seller.resources.pesanan.index'))->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get(route('filament.admin.resources.pesanan.view', $order->code))->assertOk()->assertSee($order->code);
    }

    public function test_auto_complete_runs_after_the_configured_days(): void
    {
        [$due] = $this->paidOrder(OrderStatus::Shipped, shippedAt: now()->subDays(3)->subMinute());
        [$recent] = $this->paidOrder(OrderStatus::Shipped, shippedAt: now()->subDays(2));
        [$processing] = $this->paidOrder(OrderStatus::Processing);

        $this->artisan('orders:auto-complete')->expectsOutputToContain('otomatis: 1')->assertSuccessful();

        $this->assertSame(OrderStatus::Completed, $due->fresh()->status);
        $this->assertSame(OrderStatus::Shipped, $recent->fresh()->status);
        $this->assertSame(OrderStatus::Processing, $processing->fresh()->status);
    }

    public function test_status_moves_follow_the_lifecycle(): void
    {
        $this->assertTrue(OrderStatus::Paid->canTransitionTo(OrderStatus::Processing));
        $this->assertFalse(OrderStatus::Paid->canTransitionTo(OrderStatus::Shipped));
        $this->assertFalse(OrderStatus::Shipped->canTransitionTo(OrderStatus::Cancelled));
        $this->assertFalse(OrderStatus::Completed->canTransitionTo(OrderStatus::Cancelled));
        $this->assertSame([], OrderStatus::Expired->nextStatuses());
    }

    public function test_schedule_registers_both_commands(): void
    {
        $this->artisan('schedule:list')
            ->expectsOutputToContain('orders:expire-unpaid')
            ->expectsOutputToContain('orders:auto-complete')
            ->assertSuccessful();
    }

    /**
     * @return array{Order, User, ProductVariant}
     */
    private function paidOrder(OrderStatus $status = OrderStatus::Paid, ?DateTimeInterface $shippedAt = null): array
    {
        $seller = User::factory()->seller()->create();
        $variant = ProductVariant::factory()->create(['stock' => 8]);
        $checkout = Checkout::factory()->create([
            'payment_status' => $status === OrderStatus::PendingPayment ? PaymentStatus::Pending : PaymentStatus::Paid,
        ]);
        $order = Order::factory()->for($checkout)->for($seller, 'seller')->create([
            'code' => $checkout->code.'-1',
            'status' => $status,
            'shipped_at' => $shippedAt,
            'tracking_number' => $shippedAt ? 'JNE0' : null,
        ]);
        OrderItem::factory()->for($order)->create(['product_variant_id' => $variant->id, 'quantity' => 2]);

        return [$order->load('checkout.customer'), $seller, $variant];
    }
}
