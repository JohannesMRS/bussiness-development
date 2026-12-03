<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderShipped extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Order $order)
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
        $checkoutCode = $this->order->checkout->code;

        return (new MailMessage)
            ->subject("Pesanan {$this->order->code} sudah dikirim")
            ->greeting('Halo '.$notifiable->name.',')
            ->line("Pesanan {$this->order->code} dikirim dengan {$this->order->courier_name} {$this->order->courier_service}.")
            ->line("Nomor resi: {$this->order->tracking_number}")
            ->line('Tekan "Pesanan diterima" setelah barang sampai. Bila tidak, pesanan selesai otomatis '.config('marketplace.auto_complete_days').' hari setelah dikirim.')
            ->action('Lihat pesanan', route('account.orders.show', $checkoutCode));
    }
}
