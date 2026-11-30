<?php

use App\Modules\Core\Models\User;
use Symfony\Component\HttpFoundation\Cookie;

function refreshCookie($response): Cookie
{
    foreach ($response->headers->getCookies() as $cookie) {
        if ($cookie->getName() === config('accounts.auth.refresh_cookie')) {
            return $cookie;
        }
    }

    throw new RuntimeException('No refresh cookie on the response.');
}

it('keeps the refresh token in an HttpOnly cookie scoped to the auth routes', function () {
    $user = User::factory()->create(['password' => 'password123']);

    $response = $this->postJson('/api/v1/auth/login', [
        'identifier' => $user->email,
        'password' => 'password123',
    ])->assertOk();

    $cookie = refreshCookie($response);

    expect($cookie->isHttpOnly())->toBeTrue()
        ->and($cookie->getPath())->toBe('/api/v1/auth')
        ->and($cookie->getSameSite())->toBe('lax')
        ->and($cookie->isSecure())->toBeFalse()
        ->and($response->json('access_token'))->not->toBeEmpty()
        ->and($response->json('refresh_token'))->toBeNull();
});

it('shares the cookie with the parent domain over HTTPS in production', function () {
    config([
        'accounts.auth.refresh_cookie_domain' => '.site.com',
        'accounts.auth.refresh_cookie_secure' => true,
    ]);

    $user = User::factory()->create(['password' => 'password123']);

    $response = $this->postJson('/api/v1/auth/login', [
        'identifier' => $user->email,
        'password' => 'password123',
    ])->assertOk();

    $cookie = refreshCookie($response);

    expect($cookie->getDomain())->toBe('.site.com')
        ->and($cookie->isSecure())->toBeTrue();
});

it('lets the configured web origin call the API with credentials', function () {
    config(['cors.allowed_origins' => ['https://site.com']]);

    $response = $this->withHeaders(['Origin' => 'https://site.com'])
        ->postJson('/api/v1/auth/password/forgot', ['email' => 'nobody@example.com']);

    expect($response->headers->get('Access-Control-Allow-Origin'))->toBe('https://site.com')
        ->and($response->headers->get('Access-Control-Allow-Credentials'))->toBe('true');
});

it('does not open the API to another origin', function () {
    // With a single allowed origin the CORS library always answers with that
    // origin, which a browser then refuses for any other caller. With more than
    // one, an unknown origin gets no header at all.
    config(['cors.allowed_origins' => ['https://site.com', 'https://admin.site.com']]);

    $response = $this->withHeaders(['Origin' => 'https://evil.example'])
        ->postJson('/api/v1/auth/password/forgot', ['email' => 'nobody@example.com']);

    expect($response->headers->get('Access-Control-Allow-Origin'))->toBeNull();
});

it('answers the browser preflight for the allowed origin', function () {
    config(['cors.allowed_origins' => ['https://site.com']]);

    $response = $this->call('OPTIONS', '/api/v1/auth/login', [], [], [], [
        'HTTP_ORIGIN' => 'https://site.com',
        'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'POST',
        'HTTP_ACCESS_CONTROL_REQUEST_HEADERS' => 'content-type,authorization',
    ]);

    expect($response->getStatusCode())->toBe(204)
        ->and($response->headers->get('Access-Control-Allow-Origin'))->toBe('https://site.com')
        ->and($response->headers->get('Access-Control-Allow-Credentials'))->toBe('true');
});
