<?php

namespace Database\Factories;

use App\Enums\VoucherType;
use App\Models\Voucher;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Voucher>
 */
class VoucherFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => Str::upper(Str::random(8)),
            'description' => null,
            'type' => VoucherType::Fixed,
            'value' => 20000,
            'max_discount' => null,
            'min_spend' => 0,
            'quota' => null,
            'per_customer_limit' => 1,
            'starts_at' => null,
            'ends_at' => null,
            'is_active' => true,
        ];
    }

    public function percent(int $percent, ?int $maxDiscount = null): static
    {
        return $this->state(fn (): array => ['type' => VoucherType::Percent, 'value' => $percent, 'max_discount' => $maxDiscount]);
    }
}
