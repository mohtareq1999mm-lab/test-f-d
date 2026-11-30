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

    'currency' => 'EGP',

];
