@extends('layouts.public')

@section('title', __('shop.account.orders_title'))

@section('content')
    <x-account-shell :title="__('shop.account.orders_title')">
        @if ($checkouts->isEmpty())
            <x-empty-state :title="__('shop.account.orders_empty_title')" :description="__('shop.account.orders_empty_body')" :action="__('shop.account.browse')" :href="route('catalog.index')" />
        @else
            <ul class="divide-y divide-border rounded-lg border border-border bg-card">
                @foreach ($checkouts as $checkout)
                    <li class="relative flex flex-col gap-3 p-5 transition-colors hover:bg-muted/50 sm:flex-row sm:items-center sm:justify-between">
                        <div class="min-w-0">
                            <p class="flex flex-wrap items-center gap-2">
                                <a href="{{ route('account.orders.show', $checkout->code) }}" class="font-semibold text-foreground after:absolute after:inset-0" aria-label="{{ __('shop.account.view_order', ['code' => $checkout->code]) }}">{{ $checkout->code }}</a>
                                <x-status-badge :status="$checkout->payment_status" />
                            </p>
                            <p class="mt-1 text-sm text-muted-foreground">
                                {{ __('shop.account.placed', ['date' => $checkout->created_at->translatedFormat('d M Y H:i')]) }}
                                · {{ trans_choice('shop.account.stores', $checkout->orders->count(), ['count' => $checkout->orders->count()]) }}
                            </p>
                            <ul class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-sm text-muted-foreground">
                                @foreach ($checkout->orders as $order)
                                    <li class="flex items-center gap-2">{{ $order->seller->bussiness_name ?: $order->seller->name }} <x-status-badge :status="$order->status" /></li>
                                @endforeach
                            </ul>
                        </div>
                        <div class="flex items-center gap-3 sm:text-end">
                            <p class="font-semibold tabular-nums text-foreground">Rp {{ number_format($checkout->grand_total, 0, ',', '.') }}</p>
                            <x-icon name="chevron-right" class="h-4 w-4 text-muted-foreground" />
                        </div>
                    </li>
                @endforeach
            </ul>
            <div class="mt-8">{{ $checkouts->links() }}</div>
        @endif
    </x-account-shell>
@endsection
