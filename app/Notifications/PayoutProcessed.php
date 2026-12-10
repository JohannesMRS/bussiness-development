<?php

namespace App\Notifications;

use App\Enums\PayoutStatus;
use App\Models\Payout;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PayoutProcessed extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Payout $payout)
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
        $amount = 'Rp '.number_format($this->payout->amount, 0, ',', '.');
        $message = (new MailMessage)->greeting('Halo '.$notifiable->name.',');

        $message = $this->payout->status === PayoutStatus::Paid
            ? $message->subject("Pencairan {$amount} sudah ditransfer")
                ->line("Pencairan #{$this->payout->id} sebesar {$amount} sudah ditransfer ke {$this->payout->bank_name} {$this->payout->account_number}.")
                ->line('Bukti transfer bisa diunduh di halaman Saldo.')
            : $message->subject("Pencairan {$amount} ditolak")
                ->line("Pencairan #{$this->payout->id} sebesar {$amount} ditolak.")
                ->line('Alasan: '.($this->payout->note ?? '-'))
                ->line('Saldo kembali bisa dicairkan.');

        return $message->action('Buka halaman Saldo', route('filament.seller.resources.saldo.index'));
    }
}
