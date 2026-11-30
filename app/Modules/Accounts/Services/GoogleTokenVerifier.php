<?php

namespace App\Modules\Accounts\Services;

use App\Modules\Accounts\Domain\Exceptions\Auth\InvalidGoogleTokenException;
use App\Modules\Accounts\Support\GoogleIdentity;
use Illuminate\Support\Facades\Http;

/**
 * Verifies a Google ID token with Google's tokeninfo endpoint and refuses a
 * token that Google rejects or that was minted for another application.
 */
class GoogleTokenVerifier
{
    public function verify(string $idToken): GoogleIdentity
    {
        $response = Http::acceptJson()
            ->timeout(5)
            ->get('https://oauth2.googleapis.com/tokeninfo', ['id_token' => $idToken]);

        if ($response->failed()) {
            throw new InvalidGoogleTokenException;
        }

        $claims = $response->json();

        $audience = $claims['aud'] ?? null;
        $clientId = config('services.google.client_id');

        if (! is_string($audience) || $audience !== $clientId) {
            throw new InvalidGoogleTokenException;
        }

        $email = $claims['email'] ?? null;
        $subject = $claims['sub'] ?? null;

        if (! is_string($email) || ! is_string($subject) || ($claims['email_verified'] ?? 'false') !== 'true') {
            throw new InvalidGoogleTokenException;
        }

        return new GoogleIdentity(
            subject: $subject,
            email: mb_strtolower($email),
            name: isset($claims['name']) ? (string) $claims['name'] : null,
        );
    }
}
