<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

/**
 * Picks the API language (validation + messages) from the X-Locale header
 * sent by the Vue app, falling back to Accept-Language.
 */
class SetLocale
{
    public const SUPPORTED = ['en', 'ta'];

    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->header('X-Locale') ?: $request->getPreferredLanguage(self::SUPPORTED);
        App::setLocale(in_array($locale, self::SUPPORTED, true) ? $locale : config('app.fallback_locale'));

        return $next($request);
    }
}
