<?php

namespace App\Services\Payment;

use App\Models\Checkout;

interface PaymentGateway
{
    public function isConfigured(): bool;

    /**
     * @throws PaymentUnavailableException
     */
    public function createPayment(Checkout $checkout): PaymentSession;

    /**
     * Current transaction status as reported by the gateway, in the same shape as a notification,
     * or null when the customer has not started a transaction yet.
     *
     * @return array<string, mixed>|null
     *
     * @throws PaymentUnavailableException
     */
    public function fetchStatus(string $orderId): ?array;

    /**
     * Stop a pending transaction (e.g. an open virtual account) from being paid.
     *
     * @throws PaymentUnavailableException
     */
    public function expire(string $orderId): void;

    /**
     * @param  array<string, mixed>  $payload
     */
    public function hasValidSignature(array $payload): bool;
}
