<?php

namespace App\Providers\Filament;

use App\Filament\Support\ProfileIconAvatar;
use App\Http\Middleware\SetLocale;
use Filament\Actions\Action;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * Shared setup for both Filament panels: only Filament's structure is used.
 * The visual style is KLASO's own (Street Poster), applied by public/css/klaso-panel.css.
 */
trait ConfiguresKlasoPanel
{
    protected function klaso(Panel $panel): Panel
    {
        return $panel
            ->colors(['primary' => [
                50 => '#f4f2ec', 100 => '#e9e7df', 200 => '#d9d6cb', 300 => '#b9b6ab', 400 => '#7d807a',
                500 => '#5f645f', 600 => '#2b2f2c', 700 => '#1c201d', 800 => '#151816', 900 => '#0f1110', 950 => '#0a0c0b',
            ]])
            ->darkMode(true)
            ->defaultAvatarProvider(ProfileIconAvatar::class)
            // Sign-in, sign-out and profile stay on the shared KLASO screens; the panel only provides the workspace.
            ->userMenuItems([
                'logout' => fn (Action $action) => $action->label('Keluar')->url(fn () => route('logout')),
                Action::make('storefront')->label('Lihat toko')->icon(Heroicon::OutlinedArrowTopRightOnSquare)->url(fn () => route('home')),
                Action::make('profile')->label('Profil')->icon(Heroicon::OutlinedUserCircle)->url(fn () => route('profile.edit')),
            ])
            ->maxContentWidth('full')
            ->sidebarCollapsibleOnDesktop()
            ->renderHook(PanelsRenderHook::HEAD_END, fn () => new HtmlString(collect(['klaso-panel', 'klaso-chat'])
                ->map(fn (string $file) => '<link rel="stylesheet" href="'.e(asset("css/{$file}.css")).'?v='.filemtime(public_path("css/{$file}.css")).'">')
                ->implode('')));
    }

    /** @return list<class-string> */
    protected function panelMiddleware(): array
    {
        return [
            DisableBladeIconComponents::class,
            EncryptCookies::class,
            AddQueuedCookiesToResponse::class,
            StartSession::class,
            SetLocale::class.':id',
            ShareErrorsFromSession::class,
            PreventRequestForgery::class,
            AuthenticateSession::class,
            SubstituteBindings::class,
            DispatchServingFilamentEvent::class,
        ];
    }
}
