<?php

use App\Modules\Accounts\Notifications\VerifyEmailCode;
use App\Modules\Core\Domain\Enums\UserStatus;
use App\Modules\Core\Models\User;
use Illuminate\Support\Facades\Notification;

function registrationPayload(array $overrides = []): array
{
    return array_merge([
        'email' => 'sara@example.com',
        'mobile' => '+201001234567',
        'password' => 'Correct-Horse-9',
        'area' => 'Giza',
        'terms_version' => '2026-11-01',
    ], $overrides);
}

function lastCodeFor(string $email): string
{
    $notification = collect(Notification::sent(User::where('email', $email)->first(), VerifyEmailCode::class))->last();

    return $notification->code;
}

it('registers a pending account and emails a verification code', function () {
    Notification::fake();

    $this->postJson('/api/v1/auth/register', registrationPayload())
        ->assertCreated()
        ->assertJsonPath('data.email', 'sara@example.com')
        ->assertJsonPath('data.status', 'pending');

    $user = User::where('email', 'sara@example.com')->firstOrFail();

    expect($user->status)->toBe(UserStatus::Pending)
        ->and($user->email_verified_at)->toBeNull()
        ->and($user->terms_version)->toBe('2026-11-01')
        ->and($user->terms_accepted_at)->not->toBeNull()
        ->and($user->area)->toBe('Giza')
        ->and($user->mobile)->toBe('+201001234567');

    Notification::assertSentTo($user, VerifyEmailCode::class);
});

it('requires email, mobile, password, area and the terms version', function (string $field) {
    Notification::fake();

    $payload = registrationPayload();
    unset($payload[$field]);

    $this->postJson('/api/v1/auth/register', $payload)
        ->assertStatus(422)
        ->assertJsonValidationErrors($field);

    expect(User::count())->toBe(0);
})->with(['email', 'mobile', 'password', 'area', 'terms_version']);

it('refuses a mobile number that already belongs to an account', function () {
    Notification::fake();

    User::factory()->create(['mobile' => '+201001234567']);

    $this->postJson('/api/v1/auth/register', registrationPayload(['email' => 'other@example.com']))
        ->assertStatus(422)
        ->assertJsonValidationErrors('mobile');
});

it('keeps the account inactive until the emailed code is entered', function () {
    Notification::fake();

    $this->postJson('/api/v1/auth/register', registrationPayload())->assertCreated();

    $user = User::where('email', 'sara@example.com')->firstOrFail();

    expect($user->status)->toBe(UserStatus::Pending)
        ->and($user->email_verified_at)->toBeNull();
});

it('activates the account when the emailed code is entered', function () {
    Notification::fake();

    $this->postJson('/api/v1/auth/register', registrationPayload())->assertCreated();

    $this->postJson('/api/v1/auth/register/verify', [
        'email' => 'sara@example.com',
        'code' => lastCodeFor('sara@example.com'),
    ])->assertOk();

    $user = User::where('email', 'sara@example.com')->firstOrFail();

    expect($user->status)->toBe(UserStatus::Active)
        ->and($user->email_verified_at)->not->toBeNull();
});

it('rejects a code older than ten minutes', function () {
    Notification::fake();

    $this->postJson('/api/v1/auth/register', registrationPayload())->assertCreated();
    $code = lastCodeFor('sara@example.com');

    $this->travel(11)->minutes();

    $this->postJson('/api/v1/auth/register/verify', ['email' => 'sara@example.com', 'code' => $code])
        ->assertStatus(422);

    expect(User::where('email', 'sara@example.com')->firstOrFail()->status)->toBe(UserStatus::Pending);
});

it('allows five wrong attempts and locks the code after that', function () {
    Notification::fake();

    $this->postJson('/api/v1/auth/register', registrationPayload())->assertCreated();
    $code = lastCodeFor('sara@example.com');

    foreach (range(1, 5) as $attempt) {
        $this->postJson('/api/v1/auth/register/verify', ['email' => 'sara@example.com', 'code' => '000000'])
            ->assertStatus(422);
    }

    $this->postJson('/api/v1/auth/register/verify', ['email' => 'sara@example.com', 'code' => $code])
        ->assertStatus(422);

    expect(User::where('email', 'sara@example.com')->firstOrFail()->status)->toBe(UserStatus::Pending);
});

it('refuses a second code within one minute', function () {
    Notification::fake();

    $this->postJson('/api/v1/auth/register', registrationPayload())->assertCreated();

    $this->postJson('/api/v1/auth/register/resend', ['email' => 'sara@example.com'])
        ->assertStatus(429);
});

it('refuses more than five codes in one hour', function () {
    Notification::fake();

    $this->postJson('/api/v1/auth/register', registrationPayload())->assertCreated();

    foreach (range(1, 4) as $resend) {
        $this->travel(61)->seconds();
        $this->postJson('/api/v1/auth/register/resend', ['email' => 'sara@example.com'])->assertOk();
    }

    $this->travel(61)->seconds();
    $this->postJson('/api/v1/auth/register/resend', ['email' => 'sara@example.com'])->assertStatus(429);
});

it('replaces the previous code when a new one is sent', function () {
    Notification::fake();

    $this->postJson('/api/v1/auth/register', registrationPayload())->assertCreated();
    $first = lastCodeFor('sara@example.com');

    $this->travel(61)->seconds();
    $this->postJson('/api/v1/auth/register/resend', ['email' => 'sara@example.com'])->assertOk();
    $second = lastCodeFor('sara@example.com');

    $this->postJson('/api/v1/auth/register/verify', ['email' => 'sara@example.com', 'code' => $first])
        ->assertStatus(422);

    $this->postJson('/api/v1/auth/register/verify', ['email' => 'sara@example.com', 'code' => $second])
        ->assertOk();
});
