<?php

namespace App\Modules\Content\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Content\Services\PageService;
use Illuminate\Http\JsonResponse;

/**
 * The few public facts a screen needs before anyone signs in: which terms
 * version a registration accepts, the languages, and the currency.
 */
class ConfigController extends Controller
{
    public function show(): JsonResponse
    {
        $version = app(PageService::class)->currentVersion('terms');

        return response()->json([
            'data' => [
                'terms_version' => $version === null
                    ? (string) config('ads.terms.current_version')
                    : (string) $version,
                'locales' => array_values((array) config('ads.locales', ['ar', 'en'])),
                'default_locale' => config('ads.default_locale', 'ar'),
                'currency' => config('ads.currency', 'EGP'),
            ],
        ]);
    }
}
