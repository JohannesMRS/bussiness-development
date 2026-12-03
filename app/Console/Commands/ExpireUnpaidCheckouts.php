<?php

namespace App\Console\Commands;

use App\Services\Payment\PaymentService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('orders:expire-unpaid')]
#[Description('Close unpaid checkouts past their payment window and return their stock')]
class ExpireUnpaidCheckouts extends Command
{
    public function handle(PaymentService $payments): int
    {
        $closed = $payments->expireOverdue();
        $this->info("Checkout kedaluwarsa: $closed");

        return self::SUCCESS;
    }
}
