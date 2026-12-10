@props(['current' => 'buyer'])
{{-- Two-option account choice on the register screens. The current option is marked with aria-current. --}}
<nav aria-label="{{ __('shop.auth.type_label') }}" class="mt-6 grid grid-cols-2 gap-1 rounded border-2 border-foreground p-1">
    <a href="{{ route('register') }}" @if ($current === 'buyer') aria-current="page" @endif
        class="inline-flex min-h-11 items-center justify-center rounded-sm px-3 text-center text-sm font-bold transition-colors duration-150 {{ $current === 'buyer' ? 'bg-foreground text-background' : 'text-foreground hover:bg-muted' }}">{{ __('shop.auth.type_buyer') }}</a>
    <a href="{{ route('register.seller') }}" @if ($current === 'seller') aria-current="page" @endif
        class="inline-flex min-h-11 items-center justify-center rounded-sm px-3 text-center text-sm font-bold transition-colors duration-150 {{ $current === 'seller' ? 'bg-foreground text-background' : 'text-foreground hover:bg-muted' }}">{{ __('shop.auth.type_seller') }}</a>
</nav>
