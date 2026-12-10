<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Sent to the customer and the seller when an admin cancels a paid order.
 */
class OrderCancelled extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Order $order, public bool $toCustomer)
    {
        $this->afterCommit();
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = (new MailMessage)
            ->subject("Pesanan {$this->order->code} dibatalkan")
            ->greeting('Halo '.$notifiable->name.',')
            ->line("Pesanan {$this->order->code} dibatalkan oleh admin.")
            ->line('Alasan: '.($this->order->cancellation_reason ?? '-'));

        return $this->toCustomer
            ? $message->line('Dana Rp '.number_format($this->order->subtotal + $this->order->shipping_cost - $this->order->discount, 0, ',', '.').' akan dikembalikan oleh admin.')
                ->action('Lihat pesanan', route('account.orders.show', $this->order->checkout->code))
            : $message->line('Pesanan tidak perlu dikirim. Stok sudah dikembalikan.')
                ->action('Lihat pesanan', route('filament.seller.resources.pesanan.view', $this->order->code));
    }
}
