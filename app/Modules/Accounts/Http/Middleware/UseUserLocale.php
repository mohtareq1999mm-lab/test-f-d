<?php

namespace App\Modules\Accounts\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A signed in user can switch language at any time, and their choice wins over
 * whatever language the device happens to ask for.
 */
class UseUserLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->user()?->locale;

        if (is_string($locale) && in_array($locale, config('core.locales'), true)) {
            app()->setLocale($locale);
        }

        return $next($request);
    }
}
