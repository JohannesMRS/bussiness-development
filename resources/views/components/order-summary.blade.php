@props(['itemsTotal', 'shippingTotal' => null, 'discount' => 0, 'grandTotal' => null, 'live' => false])
{{--
    Order totals. shippingTotal null means "not known yet". With live=true the shipping and total rows follow
    an Alpine `shipping` number from the enclosing x-data (checkout courier choice); the server values are the fallback.
--}}
@php
    $rupiah = fn (int $amount): string => 'Rp '.number_format($amount, 0, ',', '.');
    $base = (int) $itemsTotal - (int) $discount;
    $total = $grandTotal ?? $base + (int) ($shippingTotal ?? 0);
@endphp
<section {{ $attributes->class(['rounded-lg border border-border bg-card p-5 sm:p-6']) }} aria-labelledby="order-summary-heading">
    <h2 id="order-summary-heading" class="text-lg font-bold text-foreground">{{ __('shop.summary.title') }}</h2>
    <dl class="mt-4 space-y-3 text-sm">
        <div class="flex justify-between gap-4">
            <dt class="text-muted-foreground">{{ __('shop.summary.items') }}</dt>
            <dd class="tabular-nums text-foreground">{{ $rupiah((int) $itemsTotal) }}</dd>
        </div>
        <div class="flex justify-between gap-4">
            <dt class="text-muted-foreground">{{ __('shop.summary.shipping') }}</dt>
            <dd class="text-end tabular-nums text-foreground" @if ($live) x-text="'Rp ' + shipping.toLocaleString('id-ID')" @endif>{{ $shippingTotal === null ? __('shop.summary.shipping_pending') : $rupiah((int) $shippingTotal) }}</dd>
        </div>
        @if ((int) $discount > 0)
            <div class="flex justify-between gap-4">
                <dt class="text-muted-foreground">{{ __('shop.summary.discount') }}</dt>
                <dd class="tabular-nums text-success">−{{ $rupiah((int) $discount) }}</dd>
            </div>
        @endif
        <div class="flex justify-between gap-4 border-t border-border pt-3 text-base font-bold">
            <dt class="text-foreground">{{ __('shop.summary.total') }}</dt>
            <dd class="tabular-nums text-foreground" @if ($live) x-text="'Rp ' + ({{ $base }} + shipping).toLocaleString('id-ID')" @endif>{{ $rupiah($total) }}</dd>
        </div>
    </dl>
    @if (! $slot->isEmpty())
        <div class="mt-6 space-y-3">{{ $slot }}</div>
    @endif
</section>
