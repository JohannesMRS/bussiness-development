<?php

namespace App\Services\Order;

use App\Enums\OrderStatus;
use App\Events\OrderStatusChanged;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\Payout\SellerLedger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The only place an order's status changes. Checks that the move is legal for the order's current status and
 * allowed for whoever asks for it; a null actor is the system (payment notifications and scheduled commands).
 */
class OrderStatusService
{
    public function __construct(private SellerLedger $ledger) {}

    /**
     * @param  array{tracking_number?: string, reason?: string}  $data
     *
     * @throws ValidationException when the move is illegal or not allowed for this actor
     */
    public function transition(Order $order, OrderStatus $to, ?User $actor, array $data = []): Order
    {
        return DB::transaction(function () use ($order, $to, $actor, $data): Order {
            // Re-read under lock: the customer and the auto-complete command may act on the same order at once.
            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            $from = $locked->status;

            if (! $from->canTransitionTo($to)) {
                throw ValidationException::withMessages([
                    'status' => "Pesanan {$locked->code} berstatus {$from->label()} dan tidak bisa diubah menjadi {$to->label()}.",
                ]);
            }

            if (! $this->actorMay($locked, $from, $to, $actor)) {
                throw ValidationException::withMessages(['status' => 'Anda tidak berhak mengubah status pesanan ini.']);
            }

            $locked->status = $to;

            match ($to) {
                OrderStatus::Paid => $locked->paid_at = now(),
                OrderStatus::Shipped => $this->markShipped($locked, $data),
                OrderStatus::Completed => $locked->completed_at = now(),
                OrderStatus::Cancelled, OrderStatus::Expired => $this->markClosed($locked, $actor, $data),
                default => null,
            };

            // Every status that can move to cancelled/expired still holds its stock (nothing has been shipped).
            if ($to === OrderStatus::Cancelled || $to === OrderStatus::Expired) {
                $this->releaseStock($locked);
            }

            $locked->save();

            // The seller's share becomes withdrawable only once the order is completed.
            if ($to === OrderStatus::Completed) {
                $this->ledger->creditCompletedOrder($locked);
            }

            OrderStatusChanged::dispatch($locked, $from, $actor);

            $order->setRawAttributes($locked->getAttributes(), true);

            return $order;
        });
    }

    private function actorMay(Order $order, OrderStatus $from, OrderStatus $to, ?User $actor): bool
    {
        if ($actor === null) {
            return true;
        }

        if ($actor->role === User::ROLE_ADMIN) {
            // Unpaid orders are cancelled through their checkout, so the admin only cancels paid ones (refund by hand).
            return $to === OrderStatus::Cancelled && in_array($from, [OrderStatus::Paid, OrderStatus::Processing], true);
        }

        // A customer who also runs a store acts as the seller on their store's orders and as the buyer on their own purchases.
        $asSeller = $actor->isApprovedSeller() && $order->seller_id === $actor->id
            && (($from === OrderStatus::Paid && $to === OrderStatus::Processing)
                || ($from === OrderStatus::Processing && $to === OrderStatus::Shipped));
        $asBuyer = $actor->role === User::ROLE_CUSTOMER && $order->checkout()->value('user_id') === $actor->id
            && $from === OrderStatus::Shipped && $to === OrderStatus::Completed;

        return $asSeller || $asBuyer;
    }

    /**
     * @param  array{tracking_number?: string}  $data
     */
    private function markShipped(Order $order, array $data): void
    {
        $tracking = trim((string) ($data['tracking_number'] ?? ''));

        if ($tracking === '') {
            throw ValidationException::withMessages(['tracking_number' => 'Nomor resi wajib diisi.']);
        }

        $order->tracking_number = $tracking;
        $order->shipped_at = now();
    }

    /**
     * @param  array{reason?: string}  $data
     */
    private function markClosed(Order $order, ?User $actor, array $data): void
    {
        $order->cancelled_at = now();
        $order->cancelled_by = $actor?->id;
        $order->cancellation_reason = isset($data['reason']) ? trim($data['reason']) : null;
    }

    private function releaseStock(Order $order): void
    {
        $order->items()
            ->whereNotNull('product_variant_id')
            ->get()
            ->each(fn (OrderItem $item) => ProductVariant::whereKey($item->product_variant_id)->increment('stock', $item->quantity));
    }
}
