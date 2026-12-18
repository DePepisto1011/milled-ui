<?php

namespace Milled\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Milled\Locale;
use Symfony\Component\HttpFoundation\Response;

/**
 * Milled - Setzt die Sprache der App aus dem Cookie, das <milled:language-switcher> und Route::milledLocale() schreiben.
 *
 * Eintragen in bootstrap/app.php:
 *     $middleware->web(append: [\Milled\Http\Middleware\SetLocale::class]);
 *
 * Ohne Cookie (oder mit einem ungültigen Wert) bleibt die Sprache der App (app.locale).
 */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = Locale::valid($request->cookie(Locale::COOKIE));

        if ($locale !== null) {
            app()->setLocale($locale);
            Date::setLocale($locale);
        }

        return $next($request);
    }
}
