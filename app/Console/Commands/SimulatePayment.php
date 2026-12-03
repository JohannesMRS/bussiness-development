<?php

namespace App\Console\Commands;

use App\Models\Checkout;
use App\Services\Payment\PaymentService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('payments:simulate {code : Kode checkout, mis. CO2612031ABCDE} {status=settlement : settlement, expire, cancel, atau failure}')]
#[Description('Local only: mark a checkout as paid (or expired/cancelled/failed) without Midtrans')]
class SimulatePayment extends Command
{
    public function handle(PaymentService $payments): int
    {
        if ($this->laravel->isProduction()) {
            $this->error('Perintah ini tidak tersedia di production.');

            return self::FAILURE;
        }

        $status = (string) $this->argument('status');

        if (! in_array($status, ['settlement', 'expire', 'cancel', 'failure'], true)) {
            $this->error('Status tidak dikenal.');

            return self::INVALID;
        }

        $checkout = Checkout::where('code', $this->argument('code'))->first();

        if ($checkout === null) {
            $this->error('Checkout tidak ditemukan.');

            return self::FAILURE;
        }

        $checkout = $payments->simulate($checkout, $status);
        $this->info("{$checkout->code}: {$checkout->payment_status->label()}");

        return self::SUCCESS;
    }
}
