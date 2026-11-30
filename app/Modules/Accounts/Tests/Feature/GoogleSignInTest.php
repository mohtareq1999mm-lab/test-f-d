<?php

use App\Modules\Core\Models\User;
use Illuminate\Support\Facades\Http;

function fakeGoogleUser(array $overrides = []): void
{
    config()->set('services.google.client_id', 'test-client-id');

    Http::fake([
        'oauth2.googleapis.com/tokeninfo*' => Http::response(array_merge([
            'sub' => 'google-123',
            'email' => 'nour@example.com',
            'email_verified' => 'true',
            'name' => 'Nour Hassan',
            'aud' => 'test-client-id',
        ], $overrides)),
    ]);
}

it('creates an active account from a Google identity', function () {
    fakeGoogleUser();

    $this->postJson('/api/v1/auth/google', ['id_token' => 'google-id-token'])
        ->assertOk()
        ->assertJsonPath('data.email', 'nour@example.com')
        ->assertJsonPath('data.status', 'active')
        ->assertJsonPath('data.needs_profile_details', true)
        ->assertJsonStructure(['access_token']);

    $user = User::where('email', 'nour@example.com')->firstOrFail();

    expect($user->google_id)->toBe('google-123')
        ->and($user->email_verified_at)->not->toBeNull()
        ->and($user->password)->toBeNull();
});

it('links a Google identity to an existing account with the same email', function () {
    fakeGoogleUser();
    $existing = User::factory()->create(['email' => 'nour@example.com', 'mobile' => '+201555666777', 'area' => 'Cairo']);

    $this->postJson('/api/v1/auth/google', ['id_token' => 'google-id-token'])
        ->assertOk()
        ->assertJsonPath('data.id', $existing->id);

    expect(User::count())->toBe(1)
        ->and($existing->refresh()->google_id)->toBe('google-123');
});

it('signs the same Google account back in without creating a second one', function () {
    fakeGoogleUser();

    $this->postJson('/api/v1/auth/google', ['id_token' => 'google-id-token'])->assertOk();
    $this->postJson('/api/v1/auth/google', ['id_token' => 'google-id-token'])->assertOk();

    expect(User::count())->toBe(1);
});

it('refuses a token Google does not accept', function () {
    config()->set('services.google.client_id', 'test-client-id');

    Http::fake([
        'oauth2.googleapis.com/tokeninfo*' => Http::response(['error' => 'invalid_token'], 400),
    ]);

    $this->postJson('/api/v1/auth/google', ['id_token' => 'bad-token'])->assertStatus(401);

    expect(User::count())->toBe(0);
});

it('refuses a token minted for another application', function () {
    fakeGoogleUser(['aud' => 'someone-elses-client']);

    $this->postJson('/api/v1/auth/google', ['id_token' => 'google-id-token'])->assertStatus(401);

    expect(User::count())->toBe(0);
});

it('lets a Google account add the mobile number and area needed to post an ad', function () {
    fakeGoogleUser();

    $token = $this->postJson('/api/v1/auth/google', ['id_token' => 'google-id-token'])->json('access_token');

    $this->withHeader('Authorization', "Bearer {$token}")
        ->patchJson('/api/v1/me/profile', ['mobile' => '+201222333444', 'area' => 'Alexandria'])
        ->assertOk()
        ->assertJsonPath('data.needs_profile_details', false)
        ->assertJsonPath('data.mobile', '+201222333444');
});
