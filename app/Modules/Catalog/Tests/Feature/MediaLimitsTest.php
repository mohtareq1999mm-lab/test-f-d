<?php

use App\Modules\Accounts\Database\Seeders\RolesAndPermissionsSeeder;
use App\Modules\Ads\Support\MediaLimits;
use App\Modules\Catalog\Database\Seeders\FieldTypesSeeder;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\CategoryField;
use App\Modules\Catalog\Models\FieldType;
use App\Modules\Catalog\Services\CategoryMediaRules;
use App\Modules\Core\Database\Seeders\SettingsSeeder;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\SettingService;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;

/*
|--------------------------------------------------------------------------
| E2-04: image and video limits
|--------------------------------------------------------------------------
|
| The category decides which media fields the ad asks for and whether a video
| may be a link. How many files and how large they may be belongs to the ad's
| slot inside the package (Product Owner decision, Nov 29), so the rules take
| the limits as an argument: the same category allows more files for a bigger
| slot, and nothing about the limits is stored on the category.
|
*/

beforeEach(function () {
    $this->seed([RolesAndPermissionsSeeder::class, FieldTypesSeeder::class, SettingsSeeder::class]);

    $this->admin = User::factory()->create();
    $this->admin->givePermissionTo('content.manage');

    $this->token = auth('api')->login($this->admin);
    $this->media = app(CategoryMediaRules::class);
});

function mediaValidator(array $rules, array $data): ValidatorContract
{
    return Validator::make($data, $rules);
}

function fakeImage(string $name = 'photo.jpg', int $kilobytes = 200): UploadedFile
{
    return UploadedFile::fake()->create($name, $kilobytes, 'image/jpeg');
}

function slotLimits(
    int $images = 5,
    int $imageKb = 2048,
    int $videoFiles = 1,
    int $videoKb = 51200,
): MediaLimits {
    return new MediaLimits($images, $imageKb, $videoFiles, $videoKb);
}

function imageField(Category $category): CategoryField
{
    return $category->fields()->create([
        'field_type_id' => FieldType::query()->where('key', 'images')->value('id'),
        'key' => 'images',
        'label' => ['ar' => 'الصور'],
    ]);
}

function videoField(Category $category, bool $allowsLink = true): CategoryField
{
    return $category->fields()->create([
        'field_type_id' => FieldType::query()->where('key', 'video')->value('id'),
        'key' => 'video',
        'label' => ['ar' => 'فيديو'],
        'allows_link' => $allowsLink,
    ]);
}

it('keeps the media limits off the category', function () {
    $id = $this->withHeaders(asAdmin($this->token))
        ->postJson('/api/v1/admin/categories', ['name' => ['ar' => 'سيارات'], 'slug' => 'cars'])
        ->assertCreated()->json('data.id');

    $this->withHeaders(asAdmin($this->token))
        ->postJson("/api/v1/admin/categories/{$id}/fields", [
            'field_type' => 'images', 'key' => 'gallery', 'label' => ['ar' => 'معرض'],
        ])->assertCreated();

    $shown = collect($this->getJson("/api/v1/categories/{$id}/form")->assertOk()->json('data.fields'))
        ->firstWhere('key', 'gallery');

    expect($shown)->not->toHaveKey('max_files')
        ->and($shown)->not->toHaveKey('max_size_kb')
        ->and(Category::find($id)->fields()->first()->getAttributes())->not->toHaveKey('max_files');
});

it('refuses more images than the ad allows', function () {
    $category = Category::create(['name' => ['ar' => 'سيارات'], 'slug' => 'cars']);
    $field = imageField($category);

    $rules = $this->media->forField($field, slotLimits(images: 2));

    $two = mediaValidator($rules, ['images' => [fakeImage('a.jpg'), fakeImage('b.jpg')]]);
    $three = mediaValidator($rules, ['images' => [fakeImage('a.jpg'), fakeImage('b.jpg'), fakeImage('c.jpg')]]);

    expect($two->passes())->toBeTrue()
        ->and($three->fails())->toBeTrue()
        ->and($three->errors()->has('images'))->toBeTrue();
});

it('refuses an image larger than the ad allows', function () {
    $category = Category::create(['name' => ['ar' => 'سيارات'], 'slug' => 'cars']);
    $field = imageField($category);

    $rules = $this->media->forField($field, slotLimits(imageKb: 1024));

    $small = mediaValidator($rules, ['images' => [fakeImage('small.jpg', 500)]]);
    $big = mediaValidator($rules, ['images' => [fakeImage('big.jpg', 2048)]]);

    expect($small->passes())->toBeTrue()
        ->and($big->fails())->toBeTrue()
        ->and($big->errors()->has('images.0'))->toBeTrue();
});

it('allows more images for a bigger ad slot', function () {
    $category = Category::create(['name' => ['ar' => 'سيارات'], 'slug' => 'cars']);
    $field = imageField($category);

    $smallSlot = $this->media->forField($field, slotLimits(images: 3));
    $bigSlot = $this->media->forField($field, slotLimits(images: 15));

    $five = [fakeImage('1.jpg'), fakeImage('2.jpg'), fakeImage('3.jpg'), fakeImage('4.jpg'), fakeImage('5.jpg')];

    expect(mediaValidator($smallSlot, ['images' => $five])->fails())->toBeTrue()
        ->and(mediaValidator($bigSlot, ['images' => $five])->passes())->toBeTrue();
});

it('refuses a file of the wrong kind', function () {
    $category = Category::create(['name' => ['ar' => 'سيارات'], 'slug' => 'cars']);
    $images = imageField($category);
    $video = videoField($category);

    $pdfOnImages = mediaValidator($this->media->forField($images, slotLimits()), [
        'images' => [UploadedFile::fake()->create('contract.pdf', 100, 'application/pdf')],
    ]);
    $imageOnVideo = mediaValidator($this->media->forField($video, slotLimits()), [
        'video' => [fakeImage('photo.jpg')],
    ]);

    expect($pdfOnImages->fails())->toBeTrue()
        ->and($imageOnVideo->fails())->toBeTrue();
});

it('accepts a video link when the category allows links', function () {
    $id = $this->withHeaders(asAdmin($this->token))
        ->postJson('/api/v1/admin/categories', ['name' => ['ar' => 'سيارات'], 'slug' => 'cars'])
        ->assertCreated()->json('data.id');

    $this->withHeaders(asAdmin($this->token))
        ->postJson("/api/v1/admin/categories/{$id}/fields", [
            'field_type' => 'video', 'key' => 'video', 'label' => ['ar' => 'فيديو'],
        ])->assertCreated()->assertJsonPath('data.allows_link', true);

    $rules = $this->media->forCategory(Category::find($id), slotLimits());

    $link = mediaValidator($rules, ['video_link' => 'https://www.youtube.com/watch?v=abc123']);
    $junk = mediaValidator($rules, ['video_link' => 'not a link']);
    $upload = mediaValidator($rules, [
        'video' => [UploadedFile::fake()->create('walkaround.mp4', 2000, 'video/mp4')],
    ]);

    expect($link->passes())->toBeTrue()
        ->and($junk->fails())->toBeTrue()
        ->and($upload->passes())->toBeTrue();
});

it('refuses a video link when the category turned links off', function () {
    $id = $this->withHeaders(asAdmin($this->token))
        ->postJson('/api/v1/admin/categories', ['name' => ['ar' => 'سيارات'], 'slug' => 'cars'])
        ->assertCreated()->json('data.id');

    $this->withHeaders(asAdmin($this->token))
        ->postJson("/api/v1/admin/categories/{$id}/fields", [
            'field_type' => 'video', 'key' => 'video', 'label' => ['ar' => 'فيديو'], 'allows_link' => false,
        ])->assertCreated()->assertJsonPath('data.allows_link', false);

    $rules = $this->media->forCategory(Category::find($id), slotLimits());

    $link = mediaValidator($rules, ['video_link' => 'https://www.youtube.com/watch?v=abc123']);
    $upload = mediaValidator($rules, [
        'video' => [UploadedFile::fake()->create('walkaround.mp4', 2000, 'video/mp4')],
    ]);

    expect($link->fails())->toBeTrue()
        ->and($upload->passes())->toBeTrue();
});

it('takes the video count and size from the ad slot too', function () {
    $category = Category::create(['name' => ['ar' => 'سيارات'], 'slug' => 'cars']);
    $field = videoField($category);

    $oneFile = $this->media->forField($field, slotLimits(videoFiles: 1, videoKb: 51200));
    $twoFiles = $this->media->forField($field, slotLimits(videoFiles: 2, videoKb: 10240));

    $two = [
        UploadedFile::fake()->create('a.mp4', 1000, 'video/mp4'),
        UploadedFile::fake()->create('b.mp4', 1000, 'video/mp4'),
    ];
    $tooBig = [UploadedFile::fake()->create('c.mp4', 20480, 'video/mp4')];

    expect(mediaValidator($oneFile, ['video' => $two])->fails())->toBeTrue()
        ->and(mediaValidator($twoFiles, ['video' => $two])->passes())->toBeTrue()
        ->and(mediaValidator($twoFiles, ['video' => $tooBig])->fails())->toBeTrue();
});

it('starts a new package slot from the platform settings', function () {
    $settings = app(SettingService::class);

    $defaults = MediaLimits::fromSettings($settings);

    expect($defaults->maxImages)->toBe(10)
        ->and($defaults->maxImageKb)->toBe(5120)
        ->and($defaults->maxVideoFiles)->toBe(1)
        ->and($defaults->maxVideoKb)->toBe(51200);

    $settings->set('content.media_max_images', 7);
    $settings->set('content.media_max_image_kb', 2048);

    $changed = MediaLimits::fromSettings(app(SettingService::class));

    expect($changed->maxImages)->toBe(7)
        ->and($changed->maxImageKb)->toBe(2048);
});
