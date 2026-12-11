@extends('layouts.public')

@section('title', __('shop.chat.title'))

@section('content')
    <x-account-shell :title="__('shop.chat.title')">
        @if ($conversations->isEmpty())
            <x-empty-state :title="__('shop.chat.empty_title')" :description="__('shop.chat.empty_body')" :action="__('shop.account.browse')" :href="route('catalog.index')" />
        @else
            {{-- Ruled list, no cards (editorial): store, last line, time and an unread count. --}}
            <ul class="border-t-2 border-foreground">
                @foreach ($conversations as $conversation)
                    @php($unread = $conversation->unreadCountFor($me))
                    <li class="relative border-b-2 border-foreground">
                        <div class="grid grid-cols-[1fr_auto] items-center gap-x-6 gap-y-1 py-5">
                            <h2 class="font-heading text-lg font-bold leading-tight">
                                <a href="{{ route('account.messages.show', $conversation) }}" class="underline-offset-4 after:absolute after:inset-0 hover:underline">{{ $conversation->seller->bussiness_name ?: $conversation->seller->name }}</a>
                            </h2>
                            <time class="text-xs text-muted-foreground" datetime="{{ $conversation->last_message_at->toIso8601String() }}">{{ $conversation->last_message_at->diffForHumans() }}</time>
                            <p @class(['truncate text-sm', 'font-semibold text-foreground' => $unread, 'text-muted-foreground' => ! $unread])>
                                @if ($conversation->latestMessage?->sender_id === $me->id){{ __('shop.chat.you') }}: @endif{{ $conversation->latestMessage?->body }}
                            </p>
                            @if ($unread)
                                <span data-unread class="justify-self-end bg-asphalt px-2 py-0.5 text-xs font-bold tabular-nums text-lime">{{ trans_choice('shop.chat.unread', $unread, ['count' => $unread]) }}</span>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-account-shell>
@endsection
