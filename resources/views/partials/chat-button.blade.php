{{-- "Chat penjual": a POST that opens (or reuses) the conversation; guests are sent to log in first. Hidden on the viewer's own store. --}}
@if (auth()->id() !== $seller->id)
    <form method="POST" action="{{ route('chat.start', $seller->id) }}" class="{{ $class ?? '' }}">
        @csrf
        @isset($product)<input type="hidden" name="product_id" value="{{ $product->id }}">@endisset
        <x-button type="submit" :variant="$variant ?? 'outline'">{{ __('shop.chat.start') }}</x-button>
    </form>
@endif
