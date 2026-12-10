<?php

namespace App\Filament\Seller\Widgets;

use App\Filament\Support\Rupiah;
use App\Services\Report\SalesReport;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class BalanceStats extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    /** Only shown where a page asks for it (Saldo) or via SellerStats on the dashboard. */
    protected static bool $isDiscovered = false;

    /** @return array<Stat> */
    protected function getStats(): array
    {
        $report = app(SalesReport::class)->seller(auth()->user());

        return [
            Stat::make('Saldo bisa dicairkan', Rupiah::format($report['available']))->description('Saldo total: '.Rupiah::format($report['balance'])),
            Stat::make('Pendapatan selesai', Rupiah::format($report['earned'])),
            Stat::make('Pendapatan berjalan', Rupiah::format($report['in_progress']))->description('Masuk saldo saat pesanan selesai'),
        ];
    }
}
