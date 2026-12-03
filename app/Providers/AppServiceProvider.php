<?php

namespace App\Providers;

use App\Models\User;
use App\Services\Cart\CartService;
use App\Services\Payment\MidtransGateway;
use App\Services\Payment\PaymentGateway;
use App\Services\Shipping\FlatShippingRateProvider;
use App\Services\Shipping\RajaOngkirShippingRateProvider;
use App\Services\Shipping\ShippingRateProvider;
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
        // Only guests and customers shop, so only they see the cart link.
        View::composer('layouts.public', function (\Illuminate\View\View $view): void {
            $user = auth()->user();
            $showCart = $user === null || $user->role === User::ROLE_CUSTOMER;

            $view->with([
                'showCart' => $showCart,
                'cartCount' => $showCart ? app(CartService::class)->count($user) : 0,
            ]);
        });
    }
}
