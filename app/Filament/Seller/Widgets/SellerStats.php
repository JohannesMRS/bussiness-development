<?php

namespace App\Filament\Seller\Widgets;

use App\Filament\Support\Rupiah;
use App\Models\Product;
use App\Services\Report\SalesReport;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class SellerStats extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    /** @return array<Stat> */
    protected function getStats(): array
    {
        $seller = auth()->user();
        $report = app(SalesReport::class)->seller($seller);

        return [
            Stat::make('Perlu diproses / dikirim', (string) $report['to_process'])->url(route('filament.seller.resources.pesanan.index')),
            Stat::make('Saldo bisa dicairkan', Rupiah::format($report['available']))->description('Saldo total: '.Rupiah::format($report['balance']))->url(route('filament.seller.resources.saldo.index')),
            Stat::make('Pendapatan selesai', Rupiah::format($report['earned']))->description('Berjalan: '.Rupiah::format($report['in_progress'])),
            Stat::make('Produk menunggu persetujuan', (string) Product::where('user_id', $seller->id)->where('status', Product::STATUS_PENDING)->count()),
        ];
    }
}
