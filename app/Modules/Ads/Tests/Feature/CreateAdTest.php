<?php

use App\Modules\Accounts\Database\Seeders\RolesAndPermissionsSeeder;
use App\Modules\Accounts\Models\FreePlace;
use App\Modules\Ads\Models\Ad;
use App\Modules\Ads\Models\AdContent;
use App\Modules\Catalog\Database\Seeders\FieldTypesSeeder;
use App\Modules\Core\Database\Seeders\SettingsSeeder;
use App\Modules\Core\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/*
|--------------------------------------------------------------------------
| E3-01: create an ad
|--------------------------------------------------------------------------
|
| The form is the category's: its fields, their types, the required ones, the
| media limits of the slot, and the advertiser's own choice about contact
| details. A new ad waits for the Admin and is invisible to visitors.
|
*/

beforeEach(function () {
    $this->seed([RolesAndPermissionsSeeder::class, FieldTypesSeeder::class, SettingsSeeder::class]);

    Storage::fake('public');

    $this->category = adCategory();
    $this->user = User::factory()->create();
    $this->headers = authHeaders($this->user);
});

it('creates a pending ad from the category fields', function () {
    $response = withAuth($this->headers)
        ->postJson('/api/v1/my/ads', adPayload($this->category))
        ->assertCreated();

    $ad = Ad::query()->firstOrFail();

    expect($response->json('data.status'))->toBe('pending')
        ->and($ad->user_id)->toBe($this->user->getKey())
        ->and($ad->category_id)->toBe($this->category->getKey())
        ->and($ad->contents()->count())->toBe(1)
        ->and($ad->contents()->first()->values()->count())->toBe(1)
        ->and($ad->contents()->first()->title['ar'])->toBe('شقة للإيجار');
});

it('keeps a new ad away from visitors', function () {
    submitAd($this->headers, $this->category);

    $this->getJson('/api/v1/ads')->assertOk()->assertJsonCount(0, 'data');
});

it('refuses an ad without a category', function () {
    $payload = adPayload($this->category);
    unset($payload['category_id']);

    withAuth($this->headers)
        ->postJson('/api/v1/my/ads', $payload)
        ->assertStatus(422)
        ->assertJsonValidationErrors('category_id');
});

it('refuses an ad without the required answers', function () {
    $payload = adPayload($this->category);
    $payload['fields'] = [];

    withAuth($this->headers)
        ->postJson('/api/v1/my/ads', $payload)
        ->assertStatus(422)
        ->assertJsonValidationErrors('fields.2');
});

it('refuses more images than the ad allows', function () {
    // A free ad is built on the free package's first slot, so that is where the
    // Admin sets how many images an ad may carry.
    FreePlace::query()->where('position', 1)->update(['max_images' => 2]);

    $payload = adPayload($this->category);
    $payload['images'] = [
        UploadedFile::fake()->create('a.jpg', 50, 'image/jpeg'),
        UploadedFile::fake()->create('b.jpg', 50, 'image/jpeg'),
        UploadedFile::fake()->create('c.jpg', 50, 'image/jpeg'),
    ];

    withAuth($this->headers)
        ->post('/api/v1/my/ads', $payload)
        ->assertStatus(422)
        ->assertJsonValidationErrors('images');
});

it('refuses an image larger than the ad allows', function () {
    FreePlace::query()->where('position', 1)->update(['max_image_kb' => 512]);

    $payload = adPayload($this->category);
    $payload['images'] = [UploadedFile::fake()->create('big.jpg', 2048, 'image/jpeg')];

    withAuth($this->headers)
        ->post('/api/v1/my/ads', $payload)
        ->assertStatus(422)
        ->assertJsonValidationErrors('images.0');
});

it('stores the images the advertiser uploaded', function () {
    $payload = adPayload($this->category);
    $payload['images'] = [UploadedFile::fake()->create('photo.jpg', 100, 'image/jpeg')];

    withAuth($this->headers)->post('/api/v1/my/ads', $payload)->assertCreated();

    $content = Ad::query()->firstOrFail()->contents()->first();

    expect($content->getMedia(AdContent::COLLECTION_IMAGES))->toHaveCount(1)
        ->and($content->getMedia(AdContent::COLLECTION_IMAGES)->first()->file_name)->toBe('photo.jpg');
});

it('keeps the contact details the advertiser chose', function () {
    $payload = adPayload($this->category, [
        'contact_whatsapp' => false,
        'contact_phone' => true,
        'phone_number' => '+201000000004',
        'whatsapp_number' => null,
    ]);

    withAuth($this->headers)->postJson('/api/v1/my/ads', $payload)->assertCreated();

    $ad = Ad::query()->firstOrFail();

    expect($ad->contact_whatsapp)->toBeFalse()
        ->and($ad->contact_phone)->toBeTrue()
        ->and($ad->phone_number)->toBe('+201000000004');
});

it('requires a number for a contact method the advertiser turned on', function () {
    $payload = adPayload($this->category, ['whatsapp_number' => null]);

    withAuth($this->headers)
        ->postJson('/api/v1/my/ads', $payload)
        ->assertStatus(422)
        ->assertJsonValidationErrors('whatsapp_number');
});
