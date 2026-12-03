<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * Handle an incoming request.
     *
     * Storefront routes follow the visitor's choice (session, default Indonesian). Dashboard routes pass a fixed
     * locale (`SetLocale:id`) because the seller and admin screens exist only in Indonesian.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, ?string $forced = null): Response
    {
        $locale = $forced ?? $request->session()->get('locale', 'id');

        App::setLocale(in_array($locale, ['id', 'en'], true) ? $locale : 'id');

        return $next($request);
    }
}
