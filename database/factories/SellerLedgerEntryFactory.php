<?php

namespace Database\Factories;

use App\Enums\LedgerEntryType;
use App\Models\SellerLedgerEntry;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SellerLedgerEntry>
 */
class SellerLedgerEntryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'seller_id' => User::factory()->seller(),
            'order_id' => null,
            'payout_id' => null,
            'type' => LedgerEntryType::Credit,
            'amount' => 100000,
            'balance_after' => 100000,
            'description' => 'Saldo awal',
        ];
    }
}
