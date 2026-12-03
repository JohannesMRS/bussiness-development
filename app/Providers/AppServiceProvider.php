<?php

namespace App\Providers;

use App\Services\Payment\MidtransGateway;
use App\Services\Payment\PaymentGateway;
use App\Services\Shipping\FlatShippingRateProvider;
use App\Services\Shipping\RajaOngkirShippingRateProvider;
use App\Services\Shipping\ShippingRateProvider;
use App\View\Composers\StorefrontComposer;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(PaymentGateway::class, fn (): PaymentGateway => new MidtransGateway(
            config('services.midtrans.server_key'),
            (bool) config('services.midtrans.is_production'),
        ));

        $this->app->singleton(ShippingRateProvider::class, function (): ShippingRateProvider {
            $key = config('services.rajaongkir.key');

            if (! is_string($key) || $key === '') {
                return new FlatShippingRateProvider;
            }

            return new RajaOngkirShippingRateProvider(
                $key,
                (string) config('services.rajaongkir.base_url'),
                (string) config('services.rajaongkir.couriers'),
            );
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer('layouts.public', StorefrontComposer::class);
    }
}
