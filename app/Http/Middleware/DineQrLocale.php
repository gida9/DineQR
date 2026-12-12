<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

final class DineQrLocale
{
    public function handle(Request $request, Closure $next)
    {
        $locale = $request->session()->get('dineqr_locale', 'en');

        app()->setLocale(
            in_array($locale, ['ar', 'en'], true)
                ? $locale
                : 'en'
        );

        return $next($request);
    }
}
