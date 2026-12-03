<?php

namespace App\Console\Commands;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Services\Order\OrderStatusService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;

#[Signature('orders:auto-complete')]
#[Description('Complete shipped orders the customer has not confirmed within the configured number of days')]
class AutoCompleteOrders extends Command
{
    public function handle(OrderStatusService $statuses): int
    {
        $completed = 0;

        Order::where('status', OrderStatus::Shipped)
            ->where('shipped_at', '<=', now()->subDays((int) config('marketplace.auto_complete_days')))
            ->orderBy('id')
            ->each(function (Order $order) use ($statuses, &$completed): void {
                try {
                    $statuses->transition($order, OrderStatus::Completed, null);
                    $completed++;
                } catch (ValidationException) {
                    // The customer confirmed it in the meantime.
                }
            });

        $this->info("Pesanan diselesaikan otomatis: $completed");

        return self::SUCCESS;
    }
}
