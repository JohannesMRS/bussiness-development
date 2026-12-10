<?php

namespace App\Filament\Seller\Widgets;

use App\Services\Report\SalesReport;
use Filament\Widgets\Widget;

class LowStock extends Widget
{
    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.low-stock';

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        return ['variants' => app(SalesReport::class)->seller(auth()->user())['low_stock']];
    }
}
