<?php

use App\Modules\Accounts\Notifications\ResetPasswordCode;
use App\Modules\Core\Domain\Enums\UserStatus;
use App\Modules\Core\Models\User;
use Illuminate\Support\Facades\Notification;

function activeUser(array $attributes = []): User
{
    return User::factory()->create(array_merge([
        'email' => 'hassan@example.com',
        'mobile' => '+201112223334',
        'password' => 'Secret-pass-1',
    ], $attributes));
}

function signIn(string $identifier = 'hassan@example.com', string $password = 'Secret-pass-1')
{
    return test()->postJson('/api/v1/auth/login', [
        'identifier' => $identifier,
        'password' => $password,
    ]);
}

it('signs in with an email and returns a short lived access token', function () {
    activeUser();

    $response = signIn()->assertOk()
        ->assertJsonPath('token_type', 'bearer')
        ->assertJsonPath('expires_in', 900)
        ->assertJsonStructure(['access_token', 'data' => ['id', 'email']]);

    expect($response->getCookie('refresh_token', false)?->getValue())->not->toBeEmpty();
});

it('signs in with a mobile number', function () {
    activeUser();

    signIn('+201112223334')->assertOk()->assertJsonPath('data.email', 'hassan@example.com');
});

it('refuses a wrong password', function () {
    activeUser();

    signIn(password: 'wrong-password')->assertStatus(401);
});

it('refuses an account that has not verified its email yet', function () {
    User::factory()->unverified()->create([
        'email' => 'pending@example.com',
        'password' => 'Secret-pass-1',
    ]);

    signIn('pending@example.com')->assertStatus(403);
});

it('returns the signed in user', function () {
    activeUser();
    $token = signIn()->json('access_token');

    $this->withHeader('Authorization', "Bearer {$token}")
        ->getJson('/api/v1/me')
        ->assertOk()
        ->assertJsonPath('data.email', 'hassan@example.com');
});

it('exchanges a refresh token for a new access token and rotates it', function () {
    activeUser();
    $refresh = signIn()->getCookie('refresh_token', false)->getValue();

    $rotated = $this->withCredentials()->withUnencryptedCookie('refresh_token', $refresh)
        ->postJson('/api/v1/auth/refresh')
        ->assertOk()
        ->assertJsonStructure(['access_token']);

    $newRefresh = $rotated->getCookie('refresh_token', false)->getValue();

    expect($newRefresh)->not->toBe($refresh);

    $this->withCredentials()->withUnencryptedCookie('refresh_token', $refresh)
        ->postJson('/api/v1/auth/refresh')
        ->assertStatus(401);
});

it('ends the whole session when a rotated refresh token is reused', function () {
    activeUser();
    $refresh = signIn()->getCookie('refresh_token', false)->getValue();

    $second = $this->withCredentials()->withUnencryptedCookie('refresh_token', $refresh)
        ->postJson('/api/v1/auth/refresh')
        ->assertOk();

    $current = $second->getCookie('refresh_token', false)->getValue();

    // Replaying the first token must not mint another session.
    $this->withCredentials()->withUnencryptedCookie('refresh_token', $refresh)->postJson('/api/v1/auth/refresh')->assertStatus(401);

    // and the honest client's token is revoked with it.
    $this->withCredentials()->withUnencryptedCookie('refresh_token', $current)->postJson('/api/v1/auth/refresh')->assertStatus(401);
});

it('rejects a request after signing out', function () {
    activeUser();
    $login = signIn()->assertOk();
    $token = $login->json('access_token');
    $refresh = $login->getCookie('refresh_token', false)->getValue();

    $this->withHeader('Authorization', "Bearer {$token}")
        ->withCredentials()
        ->withUnencryptedCookie('refresh_token', $refresh)
        ->postJson('/api/v1/auth/logout')
        ->assertOk();

    $this->withHeader('Authorization', "Bearer {$token}")
        ->getJson('/api/v1/me')
        ->assertStatus(401);

    $this->withCredentials()->withUnencryptedCookie('refresh_token', $refresh)
        ->postJson('/api/v1/auth/refresh')
        ->assertStatus(401);
});

it('resets a password with a code sent to the email address', function () {
    Notification::fake();
    $user = activeUser();

    $this->postJson('/api/v1/auth/password/forgot', ['email' => 'hassan@example.com'])->assertOk();

    $code = collect(Notification::sent($user, ResetPasswordCode::class))->last()->code;

    $this->postJson('/api/v1/auth/password/reset', [
        'email' => 'hassan@example.com',
        'code' => $code,
        'password' => 'Brand-new-pass-2',
    ])->assertOk();

    signIn(password: 'Brand-new-pass-2')->assertOk();
    signIn(password: 'Secret-pass-1')->assertStatus(401);
});

it('revokes every session when the password changes', function () {
    Notification::fake();
    $user = activeUser();

    $first = signIn()->json('access_token');

    $this->postJson('/api/v1/auth/password/forgot', ['email' => 'hassan@example.com'])->assertOk();
    $code = collect(Notification::sent($user, ResetPasswordCode::class))->last()->code;

    $this->postJson('/api/v1/auth/password/reset', [
        'email' => 'hassan@example.com',
        'code' => $code,
        'password' => 'Brand-new-pass-2',
    ])->assertOk();

    forgetGuards();

    $this->withHeader('Authorization', "Bearer {$first}")
        ->getJson('/api/v1/me')
        ->assertStatus(401);
});

it('signs a suspended account out at once', function () {
    $user = activeUser();
    $token = signIn()->json('access_token');

    $this->withHeader('Authorization', "Bearer {$token}")->getJson('/api/v1/me')->assertOk();

    $user->forceFill(['status' => UserStatus::Suspended, 'suspended_at' => now()])
        ->increment('token_version');

    forgetGuards();

    $this->withHeader('Authorization', "Bearer {$token}")->getJson('/api/v1/me')->assertStatus(401);
});
