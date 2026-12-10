<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewPaidOrder extends Notification implements ShouldQueue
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
        return (new MailMessage)
            ->subject("Pesanan baru {$this->order->code} sudah dibayar")
            ->greeting('Halo '.$notifiable->name.',')
            ->line("Pesanan {$this->order->code} senilai Rp ".number_format($this->order->subtotal, 0, ',', '.').' sudah dibayar customer.')
            ->line("Kurir pilihan customer: {$this->order->courier_name} {$this->order->courier_service}. Segera proses dan kirim pesanannya.")
            ->action('Proses pesanan', route('filament.seller.resources.pesanan.view', $this->order->code));
    }
}
