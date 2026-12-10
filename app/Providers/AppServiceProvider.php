<?php

namespace App\Providers;

use App\Services\Payment\MidtransGateway;
use App\Services\Payment\PaymentGateway;
use App\Services\Shipping\FlatShippingRateProvider;
use App\Services\Shipping\RajaOngkirShippingRateProvider;
use App\Services\Shipping\ShippingRateProvider;
use App\View\Composers\StorefrontComposer;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;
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

        // Branded Indonesian copy instead of Laravel's generic English template (which also pulls in a remote logo).
        VerifyEmail::toMailUsing(fn (object $notifiable, string $url): MailMessage => (new MailMessage)
            ->subject('Verifikasi email akun '.config('app.name').' kamu')
            ->greeting('Halo '.$notifiable->name.',')
            ->line('Terima kasih sudah mendaftar di '.config('app.name').'. Klik tombol di bawah untuk memastikan email ini milikmu.')
            ->action('Verifikasi email', $url)
            ->line('Tautan ini berlaku selama '.config('auth.verification.expire', 60).' menit.')
            ->line('Kalau kamu tidak merasa mendaftar, abaikan saja email ini.')
            ->salutation('Salam, Tim '.config('app.name')));
    }
}
