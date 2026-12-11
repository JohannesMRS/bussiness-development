<x-filament-panels::page>
    {{-- Seller inbox. Polls so new conversations and unread counts appear without a reload. --}}
    <div class="klaso-inbox" wire:poll.10s>
        <nav class="klaso-inbox__list" aria-label="{{ __('shop.chat.customers') }}">
            @forelse ($conversations as $conversation)
                @php($unread = $conversation->unreadCountFor($me))
                <a href="{{ \App\Filament\Seller\Pages\Messages::getUrl(['c' => $conversation->id]) }}" wire:navigate
                    @class(['klaso-inbox__item', 'is-active' => $active?->id === $conversation->id]) @if ($active?->id === $conversation->id) aria-current="page" @endif>
                    <span class="klaso-inbox__name">{{ $conversation->customer->name }}</span>
                    @if ($unread)<span class="klaso-inbox__badge">{{ trans_choice('shop.chat.unread', $unread, ['count' => $unread]) }}</span>@endif
                    <span class="klaso-inbox__last">{{ \Illuminate\Support\Str::limit($conversation->latestMessage?->body, 60) }}</span>
                </a>
            @empty
                <p class="klaso-inbox__empty">{{ __('shop.chat.none_seller') }}</p>
            @endforelse
        </nav>
        <section class="klaso-inbox__thread">
            @if ($active)
                <header class="klaso-inbox__head">
                    <h2>{{ $active->customer->name }}</h2>
                    @if ($active->product)<p>{{ __('shop.chat.about_product') }}: {{ $active->product->title }}</p>@endif
                </header>
                <livewire:chat-thread :conversation="$active" :key="'thread-'.$active->id" />
            @else
                <p class="klaso-inbox__empty">{{ __('shop.chat.pick') }}</p>
            @endif
        </section>
    </div>
</x-filament-panels::page>
