<?php

namespace App\Services\Payout;

use App\Enums\LedgerEntryType;
use App\Enums\OrderStatus;
use App\Enums\PayoutStatus;
use App\Models\Order;
use App\Models\Payout;
use App\Models\SellerLedgerEntry;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * A seller's balance. Every write locks the seller's user row, so entries for one seller are written one at a
 * time and balance_after is always the running total.
 */
class SellerLedger
{
    public function balance(User $seller): int
    {
        return (int) ($seller->ledgerEntries()->latest('id')->value('balance_after') ?? 0);
    }

    /** Balance minus payouts already requested but not yet transferred. */
    public function available(User $seller): int
    {
        return $this->balance($seller) - (int) $seller->payouts()->where('status', PayoutStatus::Requested)->sum('amount');
    }

    /**
     * Credit the seller's share of a completed order. Safe to call twice: the second call does nothing.
     */
    public function creditCompletedOrder(Order $order): ?SellerLedgerEntry
    {
        if ($order->status !== OrderStatus::Completed) {
            return null;
        }

        return DB::transaction(function () use ($order): ?SellerLedgerEntry {
            $seller = $this->lockSeller($order->seller_id);

            if (SellerLedgerEntry::where('order_id', $order->id)->where('type', LedgerEntryType::Credit)->exists()) {
                return null;
            }

            return $this->write($seller, LedgerEntryType::Credit, $order->seller_net, "Pesanan {$order->code} selesai", orderId: $order->id);
        });
    }

    public function debitPayout(Payout $payout): SellerLedgerEntry
    {
        return DB::transaction(function () use ($payout): SellerLedgerEntry {
            $seller = $this->lockSeller($payout->seller_id);

            return $this->write($seller, LedgerEntryType::Debit, $payout->amount, "Pencairan dana #{$payout->id}", payoutId: $payout->id);
        });
    }

    /**
     * Lock the seller row for the rest of the surrounding transaction.
     */
    public function lockSeller(int $sellerId): User
    {
        return User::whereKey($sellerId)->lockForUpdate()->firstOrFail();
    }

    private function write(User $seller, LedgerEntryType $type, int $amount, string $description, ?int $orderId = null, ?int $payoutId = null): SellerLedgerEntry
    {
        $balance = $this->balance($seller);

        $entry = new SellerLedgerEntry;
        $entry->seller_id = $seller->id;
        $entry->order_id = $orderId;
        $entry->payout_id = $payoutId;
        $entry->type = $type;
        $entry->amount = $amount;
        $entry->balance_after = $type === LedgerEntryType::Credit ? $balance + $amount : $balance - $amount;
        $entry->description = $description;
        $entry->save();

        return $entry;
    }
}
