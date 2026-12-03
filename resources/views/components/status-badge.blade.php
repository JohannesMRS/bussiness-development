@props(['status'])
{{-- Order or payment status as a text badge (colour only supports the words). Uses the shop.* labels so it follows the locale. --}}
@php
    $isPayment = $status instanceof \App\Enums\PaymentStatus;
    $variant = match ($status->value) {
        'pending', 'pending_payment' => 'warning',
        'paid', 'processing', 'shipped' => 'neutral',
        'completed' => 'success',
        'failed' => 'danger',
        default => 'soldout',
    };
@endphp
<x-badge :variant="$variant" {{ $attributes }}>{{ __(($isPayment ? 'shop.payment_status.' : 'shop.status.').$status->value) }}</x-badge>
