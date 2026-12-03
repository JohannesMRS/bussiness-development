<?php

namespace App\Console\Commands;

use App\Enums\LedgerEntryType;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Services\Payout\SellerLedger;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('ledger:credit-completed')]
#[Description('Credit sellers for completed orders that have no ledger credit yet (safe to run repeatedly)')]
class CreditCompletedOrders extends Command
{
    public function handle(SellerLedger $ledger): int
    {
        $credited = 0;

        Order::where('status', OrderStatus::Completed)
            ->whereDoesntHave('ledgerEntries', fn ($query) => $query->where('type', LedgerEntryType::Credit))
            ->orderBy('id')
            ->each(function (Order $order) use ($ledger, &$credited): void {
                if ($ledger->creditCompletedOrder($order) !== null) {
                    $credited++;
                }
            });

        $this->info("Pesanan dikreditkan: $credited");

        return self::SUCCESS;
    }
}
