@extends('layouts.public')

@section('title', __('shop.account.order_title', ['code' => $checkout->code]))

@php($rupiah = fn (int $amount): string => 'Rp '.number_format($amount, 0, ',', '.'))

@section('content')
    <x-account-shell :title="__('shop.account.order_title', ['code' => $checkout->code])">
        <x-slot:actions>
            <x-status-badge :status="$checkout->payment_status" class="text-sm" />
        </x-slot:actions>

        <div class="grid gap-10 lg:grid-cols-[minmax(0,1fr)_22rem] lg:gap-14">
            <div class="space-y-6">
                <div class="text-sm text-muted-foreground">
                    <p>{{ __('shop.account.placed', ['date' => $checkout->created_at->translatedFormat('d M Y H:i')]) }}
                        @if ($checkout->payment_status === \App\Enums\PaymentStatus::Pending)
                            · <span class="font-medium text-foreground">{{ __('shop.account.pay_before', ['date' => $checkout->expires_at->translatedFormat('d M Y H:i')]) }}</span>
                        @endif
                    </p>
                    @if ($checkout->refund_required_at)
                        <p class="mt-3 rounded-md border border-destructive/40 bg-destructive/5 px-4 py-3 text-foreground" role="alert">{{ __('shop.account.refund_notice') }}</p>
                    @endif
                </div>

                @if ($checkout->isAwaitingPayment())
                    <div class="flex flex-wrap items-center gap-3 rounded-lg border border-border bg-card p-5">
                        @if ($paymentAvailable)
                            @php($snapKey = config('services.midtrans.client_key'))
                            {{-- Progressive enhancement: with a client key and JS the payment opens in the Snap popup (resources/js/snap.js); otherwise the form redirects to the hosted page. --}}
                            <form method="POST" action="{{ route('account.orders.pay', $checkout->code) }}"
                                @if ($snapKey) data-snap-pay data-snap-client-key="{{ $snapKey }}" data-snap-src="{{ config('services.midtrans.is_production') ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js' }}" @endif>
                                @csrf
                                <x-button type="submit" size="lg">{{ __('shop.account.pay_now', ['amount' => $rupiah($checkout->grand_total)]) }}</x-button>
                            </form>
                            @if ($checkout->payment_token)
                                <form method="POST" action="{{ route('account.orders.payment.refresh', $checkout->code) }}">
                                    @csrf
                                    <x-button type="submit" variant="outline">{{ __('shop.account.check_payment') }}</x-button>
                                </form>
                            @endif
                        @else
                            <p class="text-sm text-muted-foreground">{{ __('shop.account.payment_unavailable') }}</p>
                        @endif
                        <form method="POST" action="{{ route('account.orders.cancel', $checkout->code) }}" x-data x-on:submit="if (! confirm(@js(__('shop.account.cancel_confirm')))) $event.preventDefault()">
                            @csrf
                            <x-button type="submit" variant="ghost" class="text-destructive">{{ __('shop.account.cancel') }}</x-button>
                        </form>
                    </div>
                @endif

                @foreach ($checkout->orders as $order)
                    <section aria-labelledby="order-{{ $order->id }}" class="rounded-lg border border-border bg-card p-5 sm:p-6">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h2 id="order-{{ $order->id }}" class="font-sans text-base font-semibold text-foreground">{{ $order->seller->bussiness_name ?: $order->seller->name }} <span class="font-normal text-muted-foreground">· {{ $order->code }}</span></h2>
                            <x-status-badge :status="$order->status" />
                        </div>
                        <ul class="mt-4 divide-y divide-border">
                            @foreach ($order->items as $item)
                                <li class="py-3 text-sm">
                                    <div class="flex justify-between gap-4">
                                        <div class="min-w-0">
                                            <p class="font-medium text-foreground">{{ $item->product_title }}</p>
                                            <p class="text-muted-foreground">{{ __('shop.cart.variant', ['size' => $item->size, 'color' => $item->color]) }} × {{ $item->quantity }}</p>
                                        </div>
                                        <p class="shrink-0 tabular-nums text-foreground">{{ $rupiah($item->line_total) }}</p>
                                    </div>
                                    @if ($item->review)
                                        <p class="mt-2 flex items-center gap-2 text-muted-foreground">
                                            {{ __('shop.account.your_review') }}:
                                            <span class="flex" role="img" aria-label="{{ __('public.product.review_stars', ['rating' => $item->review->rating]) }}">
                                                @for ($star = 1; $star <= 5; $star++)<x-icon name="star" @class(['h-4 w-4', 'fill-current text-foreground' => $star <= $item->review->rating, 'text-border' => $star > $item->review->rating]) />@endfor
                                            </span>
                                        </p>
                                        @if (! $item->review->hidden_at)
                                            <details class="mt-2">
                                                <summary class="inline-flex min-h-11 cursor-pointer items-center text-sm font-semibold text-foreground underline underline-offset-4">{{ __('shop.account.review_edit') }}</summary>
                                                <form method="POST" action="{{ route('account.reviews.update', $item->id) }}" class="mt-2 grid gap-2 sm:grid-cols-[8rem_minmax(0,1fr)_auto] sm:items-end">
                                                    @csrf
                                                    @method('PATCH')
                                                    <div>
                                                        <x-input-label for="edit-rating-{{ $item->id }}" :value="__('shop.account.rating')" />
                                                        <x-select id="edit-rating-{{ $item->id }}" name="rating" required class="mt-1 w-full">
                                                            @for ($star = 5; $star >= 1; $star--)<option value="{{ $star }}" @selected($star === $item->review->rating)>{{ __('shop.account.rating_option', ['count' => $star]) }}</option>@endfor
                                                        </x-select>
                                                    </div>
                                                    <div>
                                                        <x-input-label for="edit-review-{{ $item->id }}" :value="__('shop.account.review_body')" />
                                                        <x-text-input id="edit-review-{{ $item->id }}" name="body" :value="$item->review->body" maxlength="{{ \App\Models\Review::MAX_BODY }}" :placeholder="__('shop.account.review_placeholder')" class="mt-1 w-full" />
                                                    </div>
                                                    <x-button type="submit" variant="outline">{{ __('shop.account.review_save') }}</x-button>
                                                </form>
                                            </details>
                                        @endif
                                    @elseif ($order->status === \App\Enums\OrderStatus::Completed)
                                        <form method="POST" action="{{ route('account.reviews.store', $item->id) }}" class="mt-3 grid gap-2 sm:grid-cols-[8rem_minmax(0,1fr)_auto] sm:items-end">
                                            @csrf
                                            <div>
                                                <x-input-label for="rating-{{ $item->id }}" :value="__('shop.account.rating')" />
                                                <x-select id="rating-{{ $item->id }}" name="rating" required class="mt-1 w-full">
                                                    <option value="">—</option>
                                                    @for ($star = 5; $star >= 1; $star--)<option value="{{ $star }}">{{ __('shop.account.rating_option', ['count' => $star]) }}</option>@endfor
                                                </x-select>
                                            </div>
                                            <div>
                                                <x-input-label for="review-{{ $item->id }}" :value="__('shop.account.review_body')" />
                                                <x-text-input id="review-{{ $item->id }}" name="body" maxlength="{{ \App\Models\Review::MAX_BODY }}" :placeholder="__('shop.account.review_placeholder')" class="mt-1 w-full" />
                                            </div>
                                            <x-button type="submit" variant="outline">{{ __('shop.account.review_submit') }}</x-button>
                                        </form>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                        <dl class="mt-3 space-y-1 border-t border-border pt-3 text-sm">
                            <div class="flex justify-between gap-4"><dt class="text-muted-foreground">{{ __('shop.checkout.subtotal') }}</dt><dd class="tabular-nums text-foreground">{{ $rupiah($order->subtotal) }}</dd></div>
                            <div class="flex justify-between gap-4"><dt class="text-muted-foreground">{{ __('shop.account.shipping_line', ['courier' => trim($order->courier_name.' '.$order->courier_service)]) }}</dt><dd class="tabular-nums text-foreground">{{ $rupiah($order->shipping_cost) }}</dd></div>
                            @if ($order->tracking_number)
                                <div class="flex justify-between gap-4"><dt class="text-muted-foreground">{{ __('shop.account.tracking') }}</dt><dd class="font-semibold text-foreground">{{ $order->tracking_number }}</dd></div>
                            @endif
                        </dl>
                        @if ($order->status === \App\Enums\OrderStatus::Shipped)
                            <form method="POST" action="{{ route('account.orders.complete', [$checkout->code, $order->code]) }}" class="mt-4 flex flex-wrap items-center gap-3">
                                @csrf
                                <x-button type="submit">
                                    <x-icon name="check" class="h-4 w-4" />
                                    {{ __('shop.account.received') }}
                                </x-button>
                                <span class="text-xs text-muted-foreground">{{ __('shop.account.auto_complete', ['date' => $order->shipped_at->addDays(config('marketplace.auto_complete_days'))->translatedFormat('d M Y H:i')]) }}</span>
                            </form>
                        @endif
                        @if ($order->cancellation_reason)
                            <p class="mt-3 text-sm text-destructive">{{ __('shop.account.cancelled', ['reason' => $order->cancellation_reason]) }}</p>
                        @endif
                    </section>
                @endforeach
            </div>

            <div class="space-y-6 lg:sticky lg:top-24 lg:self-start">
                <section aria-labelledby="ship-to-heading" class="rounded-lg border border-border bg-card p-5 text-sm">
                    <h2 id="ship-to-heading" class="font-sans text-base font-semibold text-foreground">{{ __('shop.account.ship_to') }}</h2>
                    <p class="mt-2 text-foreground">{{ $checkout->shipping_address['recipient_name'] }} · {{ $checkout->shipping_address['phone'] }}</p>
                    <p class="mt-1 leading-6 text-muted-foreground">{{ $checkout->shipping_address['street'] }}, {{ $checkout->shipping_address['destination_label'] }} {{ $checkout->shipping_address['postal_code'] }}</p>
                </section>
                <x-order-summary :items-total="$checkout->items_total" :shipping-total="$checkout->shipping_total" :discount="$checkout->discount_total" :grand-total="$checkout->grand_total" />
            </div>
        </div>
    </x-account-shell>
@endsection
