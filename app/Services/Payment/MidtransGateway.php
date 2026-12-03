<?php

namespace App\Services\Payment;

use App\Models\Checkout;
use App\Models\Order;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Midtrans Snap (redirect mode) plus the Core API status/expire endpoints, called with plain HTTP.
 */
class MidtransGateway implements PaymentGateway
{
    public function __construct(
        private ?string $serverKey,
        private bool $production,
    ) {}

    public function isConfigured(): bool
    {
        return is_string($this->serverKey) && $this->serverKey !== '';
    }

    public function createPayment(Checkout $checkout): PaymentSession
    {
        $checkout->loadMissing('orders.seller', 'customer');
        $address = $checkout->shipping_address;
        $minutesLeft = (int) ceil(now()->diffInSeconds($checkout->expires_at, false) / 60);

        if ($minutesLeft < 1) {
            throw new PaymentUnavailableException('Batas waktu pembayaran sudah lewat.');
        }

        $items = $checkout->orders->map(fn (Order $order): array => [
            'id' => $order->code,
            'price' => $order->subtotal + $order->shipping_cost - $order->discount,
            'quantity' => 1,
            'name' => Str::limit('Pesanan '.($order->seller->bussiness_name ?? $order->seller->name), 47),
        ])->values()->all();

        $response = $this->send(fn (PendingRequest $http) => $http->post($this->snapUrl(), [
            'transaction_details' => [
                'order_id' => $checkout->code,
                'gross_amount' => $checkout->grand_total,
            ],
            'item_details' => $items,
            'customer_details' => [
                'first_name' => Str::limit((string) ($address['recipient_name'] ?? $checkout->customer?->name), 50, ''),
                'email' => $checkout->customer?->email,
                'phone' => $address['phone'] ?? null,
            ],
            'expiry' => [
                'start_time' => now()->timezone('Asia/Jakarta')->format('Y-m-d H:i:s O'),
                'unit' => 'minute',
                'duration' => $minutesLeft,
            ],
            'callbacks' => [
                'finish' => route('account.orders.payment.finish', $checkout->code),
            ],
        ]));

        $token = $response->json('token');
        $redirectUrl = $response->json('redirect_url');

        if (! is_string($token) || ! is_string($redirectUrl)) {
            throw new PaymentUnavailableException('Respons Midtrans tidak berisi token pembayaran.');
        }

        return new PaymentSession($token, $redirectUrl);
    }

    public function fetchStatus(string $orderId): ?array
    {
        $response = $this->send(fn (PendingRequest $http) => $http->get($this->apiUrl('/v2/'.rawurlencode($orderId).'/status')), allowNotFound: true);
        $payload = $response?->json();

        if (! is_array($payload) || (string) ($payload['status_code'] ?? '') === '404' || ! isset($payload['transaction_status'])) {
            return null;
        }

        return $payload;
    }

    public function expire(string $orderId): void
    {
        $response = $this->send(fn (PendingRequest $http) => $http->post($this->apiUrl('/v2/'.rawurlencode($orderId).'/expire')), allowNotFound: true);
        $code = (string) ($response?->json('status_code') ?? '404');

        // 407 = expired now, 404 = no transaction was ever started.
        if (! in_array($code, ['200', '404', '407'], true)) {
            throw new PaymentUnavailableException('Midtrans menolak pembatalan (kode '.$code.').');
        }
    }

    public function hasValidSignature(array $payload): bool
    {
        if (! $this->isConfigured()) {
            return false;
        }

        foreach (['order_id', 'status_code', 'gross_amount', 'signature_key'] as $field) {
            if (! isset($payload[$field]) || ! is_scalar($payload[$field])) {
                return false;
            }
        }

        $expected = hash('sha512', $payload['order_id'].$payload['status_code'].$payload['gross_amount'].$this->serverKey);

        return hash_equals($expected, (string) $payload['signature_key']);
    }

    private function snapUrl(): string
    {
        return $this->production
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions';
    }

    private function apiUrl(string $path): string
    {
        return ($this->production ? 'https://api.midtrans.com' : 'https://api.sandbox.midtrans.com').$path;
    }

    /**
     * @param  callable(PendingRequest): Response  $request
     */
    private function send(callable $request, bool $allowNotFound = false): ?Response
    {
        if (! $this->isConfigured()) {
            throw new PaymentUnavailableException('Pembayaran online belum dikonfigurasi.');
        }

        try {
            $response = $request(Http::withBasicAuth((string) $this->serverKey, '')->acceptJson()->asJson()->timeout(15));
        } catch (ConnectionException $exception) {
            throw new PaymentUnavailableException('Midtrans tidak dapat dihubungi.', previous: $exception);
        }

        if ($allowNotFound && $response->notFound()) {
            return null;
        }

        if ($response->failed()) {
            throw new PaymentUnavailableException('Midtrans menolak permintaan (HTTP '.$response->status().').');
        }

        return $response;
    }
}
