<?php

namespace App\Filament\Admin\Widgets;

use App\Filament\Support\Rupiah;
use App\Models\Product;
use App\Models\User;
use App\Services\Report\SalesReport;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class PlatformStats extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    /** @return array<Stat> */
    protected function getStats(): array
    {
        $report = app(SalesReport::class)->admin();

        return [
            Stat::make('GMV (checkout lunas)', Rupiah::format($report['gmv']))->description($report['paid_checkouts'].' transaksi'),
            Stat::make('Komisi diterima', Rupiah::format($report['commission_earned']))->description('Berjalan: '.Rupiah::format($report['commission_pending'])),
            Stat::make('Pencairan menunggu', (string) $report['payouts_requested']['count'])->description(Rupiah::format($report['payouts_requested']['amount'])),
            Stat::make('Refund manual terbuka', (string) $report['refunds_open']),
            Stat::make('Seller menunggu persetujuan', (string) User::sellers()->where('seller_status', User::SELLER_PENDING)->count())->description('Seller aktif: '.User::sellers()->active()->count()),
            Stat::make('Produk menunggu persetujuan', (string) Product::where('status', Product::STATUS_PENDING)->count()),
        ];
    }
}
