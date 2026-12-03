<?php

namespace Database\Seeders;

use App\Enums\VoucherType;
use App\Models\Voucher;
use Illuminate\Database\Seeder;

class VoucherSeeder extends Seeder
{
    public function run(): void
    {
        $vouchers = [
            ['code' => 'HEMAT20', 'description' => 'Potongan Rp 20.000 min. belanja Rp 200.000', 'type' => VoucherType::Fixed, 'value' => 20000, 'max_discount' => null, 'min_spend' => 200000, 'quota' => 100],
            ['code' => 'DISKON10', 'description' => 'Diskon 10% maks. Rp 50.000', 'type' => VoucherType::Percent, 'value' => 10, 'max_discount' => 50000, 'min_spend' => 0, 'quota' => null],
        ];

        foreach ($vouchers as $voucher) {
            Voucher::firstOrCreate(['code' => $voucher['code']], [...$voucher, 'per_customer_limit' => 1, 'is_active' => true]);
        }
    }
}
