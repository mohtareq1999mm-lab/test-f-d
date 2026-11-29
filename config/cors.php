<?php

/*
|--------------------------------------------------------------------------
| Cross-Origin Resource Sharing
|--------------------------------------------------------------------------
|
| The web client and the API live on two hosts of the same registrable domain
| (Vercel on the main domain, the API on a subdomain). The browser only sends
| the HttpOnly refresh cookie when the exact origin is allowed and credentials
| are enabled, so the origin comes from FRONTEND_URL and is never a wildcard.
|
*/

return [

    'paths' => ['api/*', 'up'],

    'allowed_methods' => ['*'],

    'allowed_origins' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('FRONTEND_URL', 'http://localhost:3000')),
    ))),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => true,

];
