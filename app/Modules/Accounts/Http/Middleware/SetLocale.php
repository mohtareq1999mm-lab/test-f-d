<?php

namespace App\Modules\Accounts\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Picks the language for a request from the languages the platform ships:
 * the one the client asks for, otherwise Arabic. A signed in user's own choice
 * is applied on top of this by UseUserLocale once the request is authenticated.
 */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        app()->setLocale($this->resolve($request));

        return $next($request);
    }

    private function resolve(Request $request): string
    {
        $supported = config('core.locales');

        foreach (explode(',', (string) $request->header('Accept-Language')) as $header) {
            $candidate = substr(trim(explode(';', $header)[0]), 0, 2);

            if (in_array($candidate, $supported, true)) {
                return $candidate;
            }
        }

        return config('core.default_locale');
    }
}
