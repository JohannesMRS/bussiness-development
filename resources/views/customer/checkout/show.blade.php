@extends('layouts.public')

@section('title', __('shop.checkout.title'))
@section('minimal_chrome', '1')

@php
    $rupiah = fn (int $amount): string => 'Rp '.number_format($amount, 0, ',', '.');
    $itemsTotal = (int) collect($shipments)->sum('subtotal');
    $discount = (int) ($voucherPreview['discount'] ?? 0);
    $hasError = collect($shipments)->contains(fn ($shipment) => $shipment['error'] !== null);

    // Preselect the previous choice, otherwise the cheapest rate, so the page shows a full total without JavaScript.
    $selected = [];
    foreach ($shipments as $shipment) {
        $rates = collect($shipment['rates']);
        $sellerId = $shipment['seller']->id;
        $rate = $rates->first(fn ($rate) => $rate->key() === old('shipping.'.$sellerId)) ?? $rates->sortBy('cost')->first();
        if ($shipment['error'] === null && $rate !== null) {
            $selected[$sellerId] = ['key' => $rate->key(), 'cost' => $rate->cost];
        }
    }
    $shippingTotal = $hasError ? null : (int) collect($selected)->sum('cost');
@endphp

@section('content')
    <div class="page-container py-8 sm:py-12">
        <header class="border-b border-border pb-6">
            <h1 class="text-3xl font-bold tracking-tight text-foreground sm:text-4xl">{{ __('shop.checkout.title') }}</h1>
        </header>

        @if ($notices !== [] || $errors->any())
            <ul class="mt-6 space-y-1 rounded-md border border-destructive/40 bg-destructive/5 px-4 py-3 text-sm text-foreground" role="alert">
                @foreach ($notices as $notice)<li>{{ $notice }}</li>@endforeach
                @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        @endif

        <form id="checkout-form" method="POST" action="{{ route('checkout.store') }}">
            @csrf
            <input type="hidden" name="address_id" value="{{ $address->id }}">
            @if ($voucherPreview)<input type="hidden" name="voucher_code" value="{{ $voucherPreview['voucher']->code }}">@endif
        </form>

        <div class="mt-8 grid gap-10 lg:grid-cols-[minmax(0,1fr)_22rem] lg:gap-14"
            x-data="{ costs: @js(collect($selected)->map(fn ($choice) => $choice['cost'])), get shipping() { return Object.values(this.costs).reduce((sum, cost) => sum + cost, 0) } }">
            <div class="space-y-8">
                <section aria-labelledby="address-heading" class="rounded-lg border border-border bg-card p-5 sm:p-6">
                    <h2 id="address-heading" class="text-lg font-bold text-foreground">{{ __('shop.checkout.address') }}</h2>
                    <form method="GET" action="{{ route('checkout.show') }}" class="mt-4 flex flex-wrap items-end gap-3">
                        <div class="min-w-0 flex-1">
                            <x-input-label for="address" :value="__('shop.checkout.choose_address')" />
                            <x-select id="address" name="address" class="mt-1 w-full" onchange="this.form.submit()">
                                @foreach ($addresses as $option)
                                    <option value="{{ $option->id }}" @selected($option->id === $address->id)>{{ $option->label }} — {{ $option->recipient_name }}, {{ $option->destination_label }}</option>
                                @endforeach
                            </x-select>
                        </div>
                        <noscript><x-button type="submit" variant="outline">{{ __('shop.checkout.use_address') }}</x-button></noscript>
                        <x-button :href="route('account.addresses.create', ['next' => 'checkout'])" variant="ghost">
                            <x-icon name="plus" class="h-4 w-4" />
                            {{ __('shop.checkout.new_address') }}
                        </x-button>
                    </form>
                    <p class="mt-3 text-sm leading-6 text-muted-foreground">{{ $address->street }}, {{ $address->destination_label }} {{ $address->postal_code }} · {{ $address->phone }}</p>
                </section>

                @foreach ($shipments as $shipment)
                    @php($sellerId = $shipment['seller']->id)
                    <section aria-labelledby="shipment-{{ $sellerId }}" class="rounded-lg border border-border bg-card p-5 sm:p-6">
                        <p class="text-sm font-medium text-muted-foreground">{{ __('shop.checkout.shipment', ['n' => $loop->iteration, 'total' => $loop->count]) }}</p>
                        <h2 id="shipment-{{ $sellerId }}" class="mt-1 font-sans text-base font-semibold text-foreground">{{ __('shop.checkout.store', ['name' => $shipment['seller']->bussiness_name ?: $shipment['seller']->name]) }}</h2>
                        <ul class="mt-4 divide-y divide-border">
                            @foreach ($shipment['items'] as $item)
                                <li class="flex gap-3 py-3 text-sm">
                                    <img src="{{ $item->variant->product->cover_image_url }}" alt="" width="64" height="80" loading="lazy" class="aspect-[4/5] w-12 shrink-0 rounded bg-muted object-cover">
                                    <div class="min-w-0 flex-1">
                                        <p class="font-medium text-foreground">{{ $item->variant->product->title }}</p>
                                        <p class="text-muted-foreground">{{ __('shop.cart.variant', ['size' => $item->variant->size, 'color' => $item->variant->color]) }} × {{ $item->quantity }}</p>
                                    </div>
                                    <p class="shrink-0 tabular-nums text-foreground">{{ $rupiah($item->lineTotal()) }}</p>
                                </li>
                            @endforeach
                        </ul>
                        <p class="mt-2 text-sm text-muted-foreground">{{ __('shop.checkout.subtotal') }} {{ $rupiah($shipment['subtotal']) }} · {{ __('shop.checkout.weight', ['grams' => number_format($shipment['weight'], 0, ',', '.')]) }}</p>

                        @if ($shipment['error'])
                            <p class="mt-4 rounded-md border border-destructive/40 bg-destructive/5 px-4 py-3 text-sm text-foreground" role="alert">{{ $shipment['error'] }}</p>
                        @else
                            <fieldset class="mt-4">
                                <legend class="text-sm font-semibold text-foreground">{{ __('shop.checkout.courier') }}</legend>
                                <div class="mt-3 grid gap-2 sm:grid-cols-2">
                                    @foreach ($shipment['rates'] as $rate)
                                        <label class="relative block cursor-pointer">
                                            <input type="radio" name="shipping[{{ $sellerId }}]" value="{{ $rate->key() }}" @checked(($selected[$sellerId]['key'] ?? null) === $rate->key()) form="checkout-form" required
                                                class="peer sr-only" @change="costs[{{ $sellerId }}] = {{ $rate->cost }}">
                                            <span class="flex min-h-11 items-start justify-between gap-3 rounded-md border border-border p-3 text-sm transition-colors hover:border-foreground peer-checked:border-foreground peer-checked:ring-1 peer-checked:ring-foreground peer-focus-visible:ring-2 peer-focus-visible:ring-ring peer-focus-visible:ring-offset-2">
                                                <span>
                                                    <span class="block font-semibold text-foreground">{{ $rate->courierName }} {{ $rate->service }}</span>
                                                    <span class="block text-muted-foreground">{{ collect([$rate->description, $rate->etd ? __('shop.checkout.etd', ['days' => $rate->etd]) : null])->filter()->implode(' · ') }}</span>
                                                </span>
                                                <span class="shrink-0 font-semibold tabular-nums text-foreground">{{ $rupiah($rate->cost) }}</span>
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                            </fieldset>
                        @endif
                    </section>
                @endforeach
            </div>

            <div class="space-y-6 lg:sticky lg:top-24 lg:self-start">
                <form method="GET" action="{{ route('checkout.show') }}" class="rounded-lg border border-border bg-card p-5">
                    <input type="hidden" name="address" value="{{ $address->id }}">
                    <x-input-label for="voucher" :value="__('shop.checkout.voucher')" />
                    <div class="mt-1 flex gap-2">
                        <x-text-input id="voucher" name="voucher" :value="$voucherCode" maxlength="40" autocomplete="off" class="min-w-0 flex-1 uppercase" :invalid="(bool) $voucherError" />
                        <x-button type="submit" variant="outline">{{ __('shop.checkout.apply') }}</x-button>
                    </div>
                    @if ($voucherError)
                        <p class="mt-2 text-sm text-destructive" role="alert">{{ $voucherError }}</p>
                    @endif
                    @if ($voucherPreview)
                        <p class="mt-2 text-sm text-success" role="status">{{ __('shop.checkout.voucher_applied', ['code' => $voucherPreview['voucher']->code, 'amount' => $rupiah($discount)]) }}</p>
                    @endif
                </form>

                <x-order-summary :items-total="$itemsTotal" :shipping-total="$shippingTotal" :discount="$discount" :live="! $hasError">
                    <x-button type="submit" form="checkout-form" size="lg" class="w-full" :disabled="$hasError">{{ __('shop.checkout.place') }}</x-button>
                    <p class="text-xs leading-5 text-muted-foreground">{{ __('shop.checkout.note', ['hours' => config('marketplace.payment_window_hours')]) }}</p>
                </x-order-summary>
            </div>
        </div>
    </div>
@endsection
