<?php

namespace App\Services\Payment;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Checkout;
use App\Models\PaymentEvent;
use App\Services\Order\OrderStatusService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use LogicException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

/**
 * Payment lifecycle of a checkout: start, apply gateway statuses (webhook or status check), cancel and expire.
 */
class PaymentService
{
    private const PAID_STATUSES = ['settlement', 'capture'];

    public function __construct(
        private PaymentGateway $gateway,
        private OrderStatusService $orders,
    ) {}

    public function isAvailable(): bool
    {
        return $this->gateway->isConfigured();
    }

    /**
     * The URL of the payment page, creating the gateway transaction on first use.
     *
     * @throws ValidationException when the checkout can no longer be paid
     * @throws PaymentUnavailableException
     */
    public function start(Checkout $checkout): string
    {
        if (! $checkout->isAwaitingPayment()) {
            throw ValidationException::withMessages(['payment' => 'Pesanan ini tidak menunggu pembayaran.']);
        }

        if ($checkout->payment_redirect_url !== null) {
            return $checkout->payment_redirect_url;
        }

        $session = $this->gateway->createPayment($checkout);
        $checkout->payment_token = $session->token;
        $checkout->payment_redirect_url = $session->redirectUrl;
        $checkout->save();

        return $session->redirectUrl;
    }

    /**
     * Apply an HTTP notification from the gateway.
     *
     * @param  array<string, mixed>  $payload
     *
     * @throws HttpException 403 on a bad signature, 404 for an unknown order, 422 when the amount does not match
     */
    public function handleNotification(array $payload): void
    {
        if (! $this->gateway->hasValidSignature($payload)) {
            Log::warning('Payment notification rejected: invalid signature.', ['order_id' => $payload['order_id'] ?? null]);
            $this->audit('notification', $payload, null, false, 'rejected_signature');

            throw new HttpException(403, 'Invalid signature.');
        }

        $checkout = Checkout::where('code', (string) $payload['order_id'])->first();

        if ($checkout === null) {
            $this->audit('notification', $payload, null, true, 'unknown_order');

            throw new HttpException(404, 'Unknown order.');
        }

        $this->apply($checkout, $payload, 'notification');
    }

    /**
     * Keep a row per notification/status check. Auditing must never block a payment, so failures are only logged
     * (the nested transaction is a savepoint, which keeps an outer transaction usable after a failed insert).
     *
     * @param  array<string, mixed>  $payload
     */
    private function audit(string $source, array $payload, ?Checkout $checkout, bool $signatureValid, string $outcome): void
    {
        try {
            DB::transaction(fn () => PaymentEvent::create([
                'checkout_id' => $checkout?->id,
                'order_code' => isset($payload['order_id']) ? mb_substr((string) $payload['order_id'], 0, 100) : null,
                'source' => $source,
                'transaction_status' => isset($payload['transaction_status']) ? mb_substr((string) $payload['transaction_status'], 0, 30) : null,
                'payment_type' => isset($payload['payment_type']) ? mb_substr((string) $payload['payment_type'], 0, 40) : null,
                'gross_amount' => isset($payload['gross_amount']) ? (int) round((float) $payload['gross_amount']) : null,
                'signature_valid' => $signatureValid,
                'outcome' => $outcome,
                'payload' => $signatureValid ? $payload : null,
            ]));
        } catch (Throwable $exception) {
            Log::error('Payment audit event could not be stored.', ['order_id' => $payload['order_id'] ?? null, 'error' => $exception->getMessage()]);
        }
    }

    /**
     * Ask the gateway for the current status and apply it (used when the customer returns from the payment page,
     * and by the expiry command), so payments are recorded even when notifications cannot reach this server.
     *
     * @throws PaymentUnavailableException
     */
    public function sync(Checkout $checkout): Checkout
    {
        if ($checkout->payment_token !== null && $this->gateway->isConfigured()) {
            $status = $this->gateway->fetchStatus($checkout->code);

            if ($status !== null) {
                $this->apply($checkout, $status, 'status_check');
            }
        }

        return $checkout->refresh();
    }

    /**
     * @throws ValidationException when the checkout is no longer pending (for example it was paid meanwhile)
     * @throws PaymentUnavailableException when the gateway cannot confirm the payment was stopped
     */
    public function cancelByCustomer(Checkout $checkout): void
    {
        $this->sync($checkout);

        if ($checkout->payment_status !== PaymentStatus::Pending) {
            throw ValidationException::withMessages(['payment' => 'Pesanan ini sudah '.mb_strtolower($checkout->payment_status->label()).' dan tidak bisa dibatalkan.']);
        }

        if ($checkout->payment_token !== null) {
            $this->gateway->expire($checkout->code);
        }

        $this->close($checkout, PaymentStatus::Cancelled);
    }

    /**
     * Close pending checkouts whose payment window (plus grace) has passed. Returns how many were closed.
     */
    public function expireOverdue(): int
    {
        $closed = 0;
        $overdue = Checkout::where('payment_status', PaymentStatus::Pending)
            ->where('expires_at', '<=', now()->subMinutes((int) config('marketplace.payment_expiry_grace_minutes')))
            ->orderBy('id')
            ->get();

        foreach ($overdue as $checkout) {
            try {
                // A payment made at the last moment must win over the expiry.
                $this->sync($checkout);

                if ($checkout->payment_status === PaymentStatus::Pending && $checkout->payment_token !== null) {
                    $this->gateway->expire($checkout->code);
                }
            } catch (PaymentUnavailableException|HttpException $exception) {
                Log::warning('Checkout expiry postponed: payment status could not be settled.', ['checkout' => $checkout->code, 'error' => $exception->getMessage()]);

                continue;
            }

            if ($this->close($checkout, PaymentStatus::Expired)) {
                $closed++;
            }
        }

        return $closed;
    }

    /**
     * Local development only: apply a gateway status without the gateway (see `payments:simulate`).
     */
    public function simulate(Checkout $checkout, string $transactionStatus): Checkout
    {
        if (app()->isProduction()) {
            throw new LogicException('Simulasi pembayaran tidak boleh dipakai di production.');
        }

        $this->apply($checkout, [
            'transaction_status' => $transactionStatus,
            'gross_amount' => $checkout->grand_total.'.00',
            'transaction_id' => 'SIMULATED-'.$checkout->code,
            'payment_type' => 'simulation',
        ], 'simulation');

        return $checkout->refresh();
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function apply(Checkout $checkout, array $payload, string $source): void
    {
        $transactionStatus = (string) ($payload['transaction_status'] ?? '');
        $fraudStatus = $payload['fraud_status'] ?? null;
        $amount = (int) round((float) ($payload['gross_amount'] ?? 0));

        Log::info('Payment status received.', ['checkout' => $checkout->code, 'status' => $transactionStatus, 'fraud' => $fraudStatus]);

        if ($amount !== $checkout->grand_total) {
            Log::critical('Payment amount does not match checkout total.', ['checkout' => $checkout->code, 'amount' => $amount, 'expected' => $checkout->grand_total]);

            $this->audit($source, $payload, $checkout, true, 'amount_mismatch');

            throw new HttpException(422, 'Amount mismatch.');
        }

        $this->audit($source, $payload, $checkout, true, 'processed');

        $isPaid = in_array($transactionStatus, self::PAID_STATUSES, true) && in_array($fraudStatus, [null, 'accept'], true);

        if ($isPaid) {
            $this->markPaid($checkout, $payload);

            return;
        }

        // "deny" is ignored on purpose: the customer may still retry with another method before the window ends.
        $closeAs = match ($transactionStatus) {
            'expire' => PaymentStatus::Expired,
            'cancel' => PaymentStatus::Cancelled,
            'failure' => PaymentStatus::Failed,
            default => null,
        };

        if ($closeAs !== null) {
            $this->close($checkout, $closeAs);
        } elseif ($transactionStatus === 'pending' && isset($payload['payment_type'])) {
            Checkout::whereKey($checkout->id)->where('payment_status', PaymentStatus::Pending)
                ->update(['payment_type' => (string) $payload['payment_type']]);
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function markPaid(Checkout $checkout, array $payload): void
    {
        DB::transaction(function () use ($checkout, $payload): void {
            $locked = Checkout::whereKey($checkout->id)->lockForUpdate()->firstOrFail();

            if ($locked->payment_status === PaymentStatus::Paid) {
                return; // Repeated notification.
            }

            $locked->gateway_reference = isset($payload['transaction_id']) ? (string) $payload['transaction_id'] : $locked->gateway_reference;
            $locked->payment_type = isset($payload['payment_type']) ? (string) $payload['payment_type'] : $locked->payment_type;

            if ($locked->payment_status !== PaymentStatus::Pending) {
                // Money arrived after the checkout was closed and its stock released: refund by hand.
                $locked->refund_required_at ??= now();
                $locked->save();
                Log::critical('Payment received for a closed checkout; manual refund required.', ['checkout' => $locked->code, 'status' => $locked->payment_status->value]);

                return;
            }

            $locked->payment_status = PaymentStatus::Paid;
            $locked->paid_at = now();
            $locked->save();

            foreach ($locked->orders as $order) {
                $this->orders->transition($order, OrderStatus::Paid, null);
            }
        });

        $checkout->refresh();
    }

    /**
     * Close a pending checkout and release the stock of its orders. Returns false when it was no longer pending.
     */
    private function close(Checkout $checkout, PaymentStatus $status): bool
    {
        $closed = DB::transaction(function () use ($checkout, $status): bool {
            $locked = Checkout::whereKey($checkout->id)->lockForUpdate()->firstOrFail();

            if ($locked->payment_status !== PaymentStatus::Pending) {
                return false;
            }

            $locked->payment_status = $status;
            $locked->closed_at = now();
            $locked->save();

            foreach ($locked->orders as $order) {
                $this->orders->transition($order, $status->closedOrderStatus(), null);
            }

            return true;
        });

        $checkout->refresh();

        return $closed;
    }
}
