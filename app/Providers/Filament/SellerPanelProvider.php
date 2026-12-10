<?php

namespace App\Providers\Filament;

use App\Filament\Seller\Http\AuthenticateSeller;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;

class SellerPanelProvider extends PanelProvider
{
    use ConfiguresKlasoPanel;

    public function panel(Panel $panel): Panel
    {
        return $this->klaso($panel)
            ->id('seller')
            ->path('seller')
            ->brandName('KLASO Seller')
            ->discoverResources(in: app_path('Filament/Seller/Resources'), for: 'App\Filament\Seller\Resources')
            ->discoverPages(in: app_path('Filament/Seller/Pages'), for: 'App\Filament\Seller\Pages')
            ->pages([Dashboard::class])
            ->discoverWidgets(in: app_path('Filament/Seller/Widgets'), for: 'App\Filament\Seller\Widgets')
            ->middleware($this->panelMiddleware())
            ->authMiddleware([AuthenticateSeller::class]);
    }
}
