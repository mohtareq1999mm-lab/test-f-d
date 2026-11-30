<?php

use App\Modules\Core\Models\User;
use App\Modules\Core\Support\HasTranslations;
use Illuminate\Database\Eloquent\Model;

class TranslatedThing extends Model
{
    use HasTranslations;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['title' => 'array'];
    }
}

it('answers in Arabic when the client asks for Arabic', function () {
    $this->withHeader('Accept-Language', 'ar')
        ->postJson('/api/v1/auth/login', ['identifier' => 'nobody@example.com', 'password' => 'wrong'])
        ->assertStatus(401)
        ->assertJsonPath('message', __('auth.failed', [], 'ar'));
});

it('falls back to Arabic when the header names no language the platform ships', function () {
    $this->withHeader('Accept-Language', 'fr-FR,fr;q=0.9')
        ->postJson('/api/v1/auth/login', ['identifier' => 'nobody@example.com', 'password' => 'wrong'])
        ->assertJsonPath('message', __('auth.failed', [], 'ar'));
});

it('answers in English when the client asks for it', function () {
    $response = $this->withHeader('Accept-Language', 'en-US,en;q=0.9')
        ->postJson('/api/v1/auth/login', ['identifier' => 'nobody@example.com', 'password' => 'wrong']);

    expect($response->json('message'))->toBe(__('auth.failed', [], 'en'));
});

it('translates validation messages', function () {
    $response = $this->withHeader('Accept-Language', 'ar')
        ->postJson('/api/v1/auth/register', []);

    expect($response->json('errors.email.0'))->toBe(__('validation.required', ['attribute' => __('validation.attributes.email', [], 'ar')], 'ar'));
});

it('prefers the language the user chose over the request header', function () {
    $user = User::factory()->create(['email' => 'lang@example.com', 'locale' => 'en']);
    $token = auth('api')->login($user);

    $this->withHeader('Authorization', "Bearer {$token}")
        ->withHeader('Accept-Language', 'ar')
        ->patchJson('/api/v1/me/password', ['current_password' => 'wrong-one', 'password' => 'Another-pass-9'])
        ->assertStatus(422)
        ->assertJsonPath('errors.current_password.0', __('validation.current_password', [], 'en'));
});

it('lets a user switch language at any time', function () {
    $user = User::factory()->create(['locale' => 'ar']);
    $token = auth('api')->login($user);

    $this->withHeader('Authorization', "Bearer {$token}")
        ->patchJson('/api/v1/me/locale', ['locale' => 'en'])
        ->assertOk()
        ->assertJsonPath('data.locale', 'en');

    expect($user->refresh()->locale)->toBe('en')
        ->and($user->direction())->toBe('ltr');
});

it('refuses a language the platform does not ship', function () {
    $user = User::factory()->create();
    $token = auth('api')->login($user);

    $this->withHeader('Authorization', "Bearer {$token}")
        ->patchJson('/api/v1/me/locale', ['locale' => 'fr'])
        ->assertStatus(422);
});

it('shows the Arabic text when the English one is missing', function () {
    config()->set('core.fallback_locale', 'ar');

    $thing = new TranslatedThing(['title' => ['ar' => 'إعلان', 'en' => null]]);

    expect($thing->getTranslation('title', 'en'))->toBe('إعلان')
        ->and($thing->getTranslation('title', 'ar'))->toBe('إعلان');

    $complete = new TranslatedThing(['title' => ['ar' => 'إعلان', 'en' => 'Ad']]);

    expect($complete->getTranslation('title', 'en'))->toBe('Ad');
});
