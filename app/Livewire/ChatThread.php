<?php

namespace App\Livewire;

use App\Models\Conversation;
use App\Notifications\NewChatMessage;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Component;

/**
 * One chat thread, shared by the customer account page and the seller panel.
 * Polls for new messages (no websocket server needed) and marks the thread read for whoever is looking.
 */
class ChatThread extends Component
{
    public const MAX_LENGTH = 2000;

    public Conversation $conversation;

    public string $body = '';

    public function mount(Conversation $conversation): void
    {
        abort_unless($conversation->hasParticipant(auth()->user()), 403);

        $this->conversation = $conversation;
    }

    public function send(): void
    {
        $user = auth()->user();
        abort_unless($this->conversation->hasParticipant($user), 403);

        $this->body = trim($this->body);
        $this->validate(['body' => ['required', 'string', 'max:'.self::MAX_LENGTH]], attributes: ['body' => __('shop.chat.message')]);

        $key = 'chat:'.$user->id;
        if (RateLimiter::tooManyAttempts($key, 30)) {
            $this->addError('body', __('shop.chat.too_fast'));

            return;
        }
        RateLimiter::hit($key, 60);

        $recipient = $this->conversation->otherParty($user);
        $firstUnread = $this->conversation->unreadCountFor($recipient) === 0;

        $message = $this->conversation->messages()->create(['sender_id' => $user->id, 'body' => $this->body]);
        $this->conversation->markReadBy($user);
        $this->body = '';

        if ($firstUnread) {
            $recipient->notify(new NewChatMessage($message));
        }

        $this->dispatch('chat-sent');
    }

    public function render(): View
    {
        $user = auth()->user();
        abort_unless($this->conversation->hasParticipant($user), 403);

        if ($this->conversation->unreadCountFor($user) > 0) {
            $this->conversation->markReadBy($user);
        }

        return view('livewire.chat-thread', [
            'messages' => $this->conversation->messages()->oldest()->oldest('id')->get(),
            'me' => $user,
            'other' => $this->conversation->otherParty($user),
            'max' => self::MAX_LENGTH,
        ]);
    }
}
