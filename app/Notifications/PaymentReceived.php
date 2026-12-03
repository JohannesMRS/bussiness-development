<?php

namespace App\Notifications;

use App\Models\Checkout;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PaymentReceived extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Checkout $checkout)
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
            ->subject("Pembayaran {$this->checkout->code} diterima")
            ->greeting('Halo '.$notifiable->name.',')
            ->line('Pembayaran Rp '.number_format($this->checkout->grand_total, 0, ',', '.')." untuk pesanan {$this->checkout->code} sudah kami terima.")
            ->line('Seller akan memproses dan mengirim pesanan Anda. Nomor resi akan dikirim lewat email.')
            ->action('Lihat pesanan', route('account.orders.show', $this->checkout->code));
    }
}
