<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Tells a seller applicant whether the admin approved or rejected the application. */
class SellerApplicationDecided extends Notification
{
    use Queueable;

    public function __construct(public bool $approved, public ?string $reason = null) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        if ($this->approved) {
            return (new MailMessage)
                ->subject('Pendaftaran seller KLASO disetujui')
                ->greeting('Halo '.$notifiable->name.',')
                ->line('Pendaftaran tokomu disetujui. Kamu sudah bisa masuk ke dashboard seller dan mulai menambahkan produk.')
                ->action('Buka dashboard seller', route('filament.seller.pages.dashboard'));
        }

        return (new MailMessage)
            ->subject('Pendaftaran seller KLASO belum disetujui')
            ->greeting('Halo '.$notifiable->name.',')
            ->line('Pendaftaran tokomu belum bisa kami setujui.')
            ->line('Alasan: '.$this->reason)
            ->line('Jika ada yang perlu dilengkapi, hubungi admin KLASO.');
    }
}
