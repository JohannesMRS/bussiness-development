{{-- Chat thread (customer account + seller panel). Polls every 4s. Styled by public/css/klaso-chat.css so it looks the same in both. --}}
<div wire:poll.4s class="klaso-chat"
    x-data x-init="$nextTick(() => $refs.log.scrollTop = $refs.log.scrollHeight)"
    x-on:chat-sent.window="$nextTick(() => $refs.log.scrollTop = $refs.log.scrollHeight)">
    @php($otherName = $other->bussiness_name ?: $other->name)
    <ol x-ref="log" class="klaso-chat__log" role="log" aria-live="polite" aria-label="{{ __('shop.chat.thread_label', ['name' => $otherName]) }}">
        @forelse ($messages as $item)
            @php($mine = $item->sender_id === $me->id)
            <li wire:key="m-{{ $item->id }}" @class(['klaso-chat__item', 'klaso-chat__item--mine' => $mine])>
                <span class="sr-only">{{ $mine ? __('shop.chat.you') : $otherName }}:</span>
                <p class="klaso-chat__bubble">{{ $item->body }}</p>
                <time class="klaso-chat__time" datetime="{{ $item->created_at->toIso8601String() }}">{{ $item->created_at->translatedFormat('d M, H:i') }}</time>
            </li>
        @empty
            <li class="klaso-chat__empty">{{ __('shop.chat.empty_thread') }}</li>
        @endforelse
    </ol>
    <form wire:submit="send" class="klaso-chat__form">
        <label for="chat-body-{{ $conversation->id }}" class="sr-only">{{ __('shop.chat.message') }}</label>
        <div class="klaso-chat__row">
            <textarea id="chat-body-{{ $conversation->id }}" wire:model="body" rows="2" maxlength="{{ $max }}" required class="klaso-chat__input"
                x-on:keydown.enter="if (! $event.shiftKey) { $event.preventDefault(); $el.form.requestSubmit(); }"
                placeholder="{{ __('shop.chat.placeholder') }}" @error('body') aria-invalid="true" aria-describedby="chat-error-{{ $conversation->id }}" @enderror></textarea>
            <button type="submit" class="klaso-chat__send" wire:loading.attr="disabled" wire:target="send">{{ __('shop.chat.send') }}</button>
        </div>
        @error('body')<p id="chat-error-{{ $conversation->id }}" class="klaso-chat__error" role="alert">{{ $message }}</p>@enderror
        <p class="klaso-chat__hint">{{ __('shop.chat.enter_hint') }}</p>
    </form>
</div>
