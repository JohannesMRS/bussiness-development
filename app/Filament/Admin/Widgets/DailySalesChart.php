<?php

namespace App\Filament\Admin\Widgets;

use App\Services\Report\SalesReport;
use Filament\Widgets\ChartWidget;

class DailySalesChart extends ChartWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected ?string $heading = 'Penjualan 30 hari terakhir';

    protected ?string $maxHeight = '260px';

    protected function getType(): string
    {
        return 'bar';
    }

    /** @return array<string, mixed> */
    protected function getData(): array
    {
        $daily = app(SalesReport::class)->admin(30)['daily'];

        return [
            'datasets' => [['label' => 'Pesanan terjual', 'data' => $daily->pluck('orders')->all(), 'backgroundColor' => '#0f1110']],
            'labels' => $daily->map(fn (array $day) => date('d M', strtotime($day['date'])))->all(),
        ];
    }
}
