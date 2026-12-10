<?php

namespace App\Filament\Seller\Widgets;

use App\Filament\Support\Rupiah;
use App\Services\Report\SalesReport;
use Filament\Widgets\Widget;

class TopProducts extends Widget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.top-products';

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        return [
            'products' => app(SalesReport::class)->seller(auth()->user(), 30)['top_products'],
            'pdfUrl' => route('seller.report.pdf'),
            'rupiah' => fn (int $amount) => Rupiah::format($amount),
        ];
    }
}
