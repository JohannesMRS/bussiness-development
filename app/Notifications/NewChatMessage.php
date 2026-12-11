<?php

namespace App\Notifications;

use App\Models\Message;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/** Sent once per unread streak: the next email only after the recipient has opened the conversation again. */
class NewChatMessage extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Message $message)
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
        $conversation = $this->message->conversation;
        $toStore = $notifiable->id === $conversation->seller_id;
        $from = $toStore ? $conversation->customer->name : ($conversation->seller->bussiness_name ?: $conversation->seller->name);
        $url = $toStore ? route('filament.seller.pages.messages', ['c' => $conversation->id]) : route('account.messages.show', $conversation);

        return (new MailMessage)
            ->subject("Pesan baru dari {$from} di KLASO")
            ->greeting('Halo '.$notifiable->name.',')
            ->line("{$from} mengirim pesan:")
            ->line('"'.Str::limit($this->message->body, 160).'"')
            ->action('Balas pesan', $url);
    }
}
