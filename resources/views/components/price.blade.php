@props(['amount', 'compare' => null])
@php($rupiah = fn (int $value): string => 'Rp '.number_format($value, 0, ',', '.'))
<span {{ $attributes->class(['inline-flex flex-wrap items-baseline gap-x-2 tabular-nums']) }}>
    <span class="font-semibold text-foreground">{{ $rupiah((int) $amount) }}</span>
    @if ($compare !== null && (int) $compare > (int) $amount)
        <s class="text-sm text-muted-foreground"><span class="sr-only">{{ __('public.product.was') }}</span>{{ $rupiah((int) $compare) }}</s>
    @endif
</span>
