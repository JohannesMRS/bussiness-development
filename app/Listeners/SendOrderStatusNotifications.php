<?php

namespace App\Listeners;

use App\Enums\OrderStatus;
use App\Events\OrderStatusChanged;
use App\Models\User;
use App\Notifications\NewPaidOrder;
use App\Notifications\OrderCancelled;
use App\Notifications\OrderShipped;
use App\Notifications\PaymentReceived;

class SendOrderStatusNotifications
{
    public function handle(OrderStatusChanged $event): void
    {
        $order = $event->order->loadMissing('checkout.customer', 'seller');
        $customer = $order->checkout->customer;

        match ($order->status) {
            OrderStatus::Paid => $this->paid($event),
            OrderStatus::Shipped => $customer?->notify(new OrderShipped($order)),
            OrderStatus::Cancelled => $this->cancelled($event),
            default => null,
        };
    }

    private function paid(OrderStatusChanged $event): void
    {
        $order = $event->order;
        $order->seller->notify(new NewPaidOrder($order));

        // One checkout pays several orders; the customer hears about the payment once, via its first order.
        if ($order->checkout->orders()->min('id') === $order->id) {
            $order->checkout->customer?->notify(new PaymentReceived($order->checkout));
        }
    }

    private function cancelled(OrderStatusChanged $event): void
    {
        // Unpaid checkouts closed by the customer or by expiry need no email; only an admin cancelling a paid order does.
        if ($event->actor?->role !== User::ROLE_ADMIN) {
            return;
        }

        $event->order->checkout->customer?->notify(new OrderCancelled($event->order, toCustomer: true));
        $event->order->seller->notify(new OrderCancelled($event->order, toCustomer: false));
    }
}
