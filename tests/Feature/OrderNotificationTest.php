<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Checkout;
use App\Models\Order;
use App\Models\Payout;
use App\Models\User;
use App\Notifications\NewPaidOrder;
use App\Notifications\OrderCancelled;
use App\Notifications\OrderShipped;
use App\Notifications\PaymentReceived;
use App\Notifications\PayoutProcessed;
use App\Services\Order\OrderStatusService;
use App\Services\Payment\PaymentService;
use App\Services\Payout\PayoutService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class OrderNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
    }

    public function test_payment_notifies_each_seller_and_the_customer_once(): void
    {
        $checkout = Checkout::factory()->create();
        $orderA = Order::factory()->for($checkout)->create(['code' => $checkout->code.'-1']);
        $orderB = Order::factory()->for($checkout)->create(['code' => $checkout->code.'-2']);

        app(PaymentService::class)->simulate($checkout, 'settlement');

        Notification::assertSentToTimes($checkout->customer, PaymentReceived::class, 1);
        Notification::assertSentTo($orderA->seller, NewPaidOrder::class, fn (NewPaidOrder $n): bool => $n->order->is($orderA));
        Notification::assertSentTo($orderB->seller, NewPaidOrder::class, fn (NewPaidOrder $n): bool => $n->order->is($orderB));
    }

    public function test_shipping_notifies_the_customer_with_the_tracking_number(): void
    {
        $order = $this->order(OrderStatus::Processing);

        app(OrderStatusService::class)->transition($order, OrderStatus::Shipped, $order->seller, ['tracking_number' => 'JNE777']);

        Notification::assertSentTo($order->checkout->customer, OrderShipped::class, function (OrderShipped $notification) use ($order): bool {
            $mail = $notification->toMail($order->checkout->customer);

            return in_array('Nomor resi: JNE777', $mail->introLines, true);
        });
    }

    public function test_admin_cancellation_notifies_both_sides_but_customer_cancellation_notifies_nobody(): void
    {
        $order = $this->order(OrderStatus::Paid);
        app(OrderStatusService::class)->transition($order, OrderStatus::Cancelled, User::factory()->admin()->create(), ['reason' => 'Stok rusak']);

        Notification::assertSentTo($order->checkout->customer, OrderCancelled::class, fn (OrderCancelled $n): bool => $n->toCustomer);
        Notification::assertSentTo($order->seller, OrderCancelled::class, fn (OrderCancelled $n): bool => ! $n->toCustomer);

        // A customer cancelling their own unpaid checkout (system actor) needs no email.
        $unpaid = $this->order(OrderStatus::PendingPayment);
        app(OrderStatusService::class)->transition($unpaid, OrderStatus::Cancelled, null);
        Notification::assertNotSentTo($unpaid->checkout->customer, OrderCancelled::class);
        Notification::assertNotSentTo($unpaid->seller, OrderCancelled::class);
    }

    public function test_a_rolled_back_status_change_sends_nothing(): void
    {
        $order = $this->order(OrderStatus::Processing);

        try {
            app(OrderStatusService::class)->transition($order, OrderStatus::Shipped, $order->seller, ['tracking_number' => '']);
        } catch (ValidationException) {
        }

        Notification::assertNothingSent();
    }

    public function test_payout_decisions_notify_the_seller(): void
    {
        Storage::fake('local');
        $admin = User::factory()->admin()->create();
        $rejected = Payout::factory()->create();
        $paid = Payout::factory()->create(['amount' => 0]);

        app(PayoutService::class)->reject($rejected, $admin, 'Rekening salah');
        app(PayoutService::class)->markPaid($paid, $admin, UploadedFile::fake()->image('bukti.jpg'));

        Notification::assertSentTo($rejected->seller, PayoutProcessed::class, fn (PayoutProcessed $n): bool => str_contains($n->toMail($rejected->seller)->subject, 'ditolak'));
        Notification::assertSentTo($paid->seller, PayoutProcessed::class, fn (PayoutProcessed $n): bool => str_contains($n->toMail($paid->seller)->subject, 'ditransfer'));
    }

    public function test_notifications_are_queued_after_commit(): void
    {
        $this->assertContains(ShouldQueue::class, class_implements(OrderShipped::class));
        $this->assertTrue((new PaymentReceived(Checkout::factory()->make()))->afterCommit);
    }

    private function order(OrderStatus $status): Order
    {
        $checkout = Checkout::factory()->create([
            'payment_status' => $status === OrderStatus::PendingPayment ? PaymentStatus::Pending : PaymentStatus::Paid,
        ]);

        return Order::factory()->for($checkout)->create(['code' => $checkout->code.'-1', 'status' => $status])->load('checkout.customer', 'seller');
    }
}
