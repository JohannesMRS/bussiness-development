<?php

namespace App\Filament\Seller\Pages;

use App\Models\Conversation;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Livewire\Attributes\Url;

/** Store side of the customer ↔ store chat: conversation list on the left, the open thread on the right (?c=id). */
class Messages extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static ?int $navigationSort = 25;

    protected string $view = 'filament.seller.pages.messages';

    #[Url]
    public ?int $c = null;

    public static function getNavigationLabel(): string
    {
        return __('shop.chat.title');
    }

    public function getTitle(): string
    {
        return __('shop.chat.title');
    }

    public static function getNavigationBadge(): ?string
    {
        $count = auth()->user()?->unreadChatCount() ?? 0;

        return $count > 0 ? (string) $count : null;
    }

    public function mount(): void
    {
        if ($this->c !== null) {
            abort_unless(Conversation::query()->whereKey($this->c)->where('seller_id', auth()->id())->exists(), 404);
        }
    }

    /** @return Collection<int, Conversation> */
    public function getConversations(): Collection
    {
        return Conversation::query()
            ->where('seller_id', auth()->id())
            ->whereNotNull('last_message_at')
            ->with(['customer', 'latestMessage'])
            ->latest('last_message_at')
            ->get();
    }

    protected function getViewData(): array
    {
        return [
            'conversations' => $this->getConversations(),
            'active' => $this->c ? Conversation::query()->with('customer', 'product')->where('seller_id', auth()->id())->find($this->c) : null,
            'me' => auth()->user(),
        ];
    }
}
