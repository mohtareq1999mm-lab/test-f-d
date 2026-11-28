<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Business time
    |--------------------------------------------------------------------------
    |
    | Every timestamp is stored in UTC. Business dates (ad expiry, package
    | duration, reminders, daily counters) are calculated in this timezone
    | from this single value, never from a fixed offset.
    |
    */

    'timezone' => env('BUSINESS_TIMEZONE', 'Africa/Cairo'),

    /*
    |--------------------------------------------------------------------------
    | Languages
    |--------------------------------------------------------------------------
    |
    | Arabic is required for platform content and English is optional. When an
    | English value is missing the Arabic one is shown, which is why Arabic is
    | the fallback locale.
    |
    */

    'locales' => ['ar', 'en'],

    // Layout direction per language, so every client screen reads the same way.
    'directions' => ['ar' => 'rtl', 'en' => 'ltr'],

    'default_locale' => 'ar',

    'fallback_locale' => 'ar',

    /*
    |--------------------------------------------------------------------------
    | Authentication
    |--------------------------------------------------------------------------
    */

    'auth' => [

        // Access JWT lifetime, in minutes (Product Owner decision, Nov 28 2026).
        'access_token_ttl_minutes' => (int) env('ACCESS_TOKEN_TTL_MINUTES', 15),

        // Refresh token lifetime, in days, revocable and rotated on every use.
        'refresh_token_ttl_days' => (int) env('REFRESH_TOKEN_TTL_DAYS', 30),

        'refresh_cookie' => env('REFRESH_COOKIE_NAME', 'refresh_token'),

        // The web client sits on a different host of the same registrable
        // domain (Vercel on the main domain, the API on api.<domain>), so the
        // cookie is shared with that parent domain and only ever travels over
        // HTTPS. SameSite=Lax is enough because both hosts are the same site.
        'refresh_cookie_path' => env('REFRESH_COOKIE_PATH', '/api/v1/auth'),

        'refresh_cookie_domain' => env('REFRESH_COOKIE_DOMAIN') ?: null,

        'refresh_cookie_secure' => (bool) filter_var(
            env('REFRESH_COOKIE_SECURE', env('APP_ENV', 'production') === 'production'),
            FILTER_VALIDATE_BOOLEAN,
        ),

        'refresh_cookie_samesite' => env('REFRESH_COOKIE_SAMESITE', 'lax'),

    ],

    /*
    |--------------------------------------------------------------------------
    | Email verification and password reset codes
    |--------------------------------------------------------------------------
    */

    'codes' => [

        'length' => 6,

        'ttl_minutes' => 10,

        'max_attempts' => 5,

        // Product Owner decision, Nov 28 2026: one resend per minute, five per hour.
        'resend_per_minute' => 1,

        'resend_per_hour' => 5,

    ],

    /*
    |--------------------------------------------------------------------------
    | Terms of use
    |--------------------------------------------------------------------------
    */

    'terms' => [

        'current_version' => env('TERMS_VERSION', '2026-11-01'),

    ],

];
