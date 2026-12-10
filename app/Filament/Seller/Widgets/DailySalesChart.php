<?php

namespace App\Filament\Seller\Widgets;

use App\Filament\Admin\Widgets\DailySalesChart as AdminChart;
use App\Services\Report\SalesReport;

class DailySalesChart extends AdminChart
{
    /** @return array<string, mixed> */
    protected function getData(): array
    {
        $daily = app(SalesReport::class)->seller(auth()->user(), 30)['daily'];

        return [
            'datasets' => [['label' => 'Pesanan terjual', 'data' => $daily->pluck('orders')->all(), 'backgroundColor' => '#0f1110']],
            'labels' => $daily->map(fn (array $day) => date('d M', strtotime($day['date'])))->all(),
        ];
    }
}
