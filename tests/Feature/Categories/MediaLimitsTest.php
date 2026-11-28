<?php

use App\Models\Category;
use App\Models\FieldType;
use App\Models\User;
use App\Services\Categories\CategoryMediaRules;
use App\Services\Settings\SettingService;
use Database\Seeders\FieldTypesSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;

/*
|--------------------------------------------------------------------------
| E2-04: image and video limits per category
|--------------------------------------------------------------------------
|
| The limits live on the field the Admin built, the defaults come from the
| settings, and the same rules decide what an upload may be. The ad form of
| Epic 3 validates with these rules, so the tests here are the contract the
| ad form inherits.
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

it('takes the media limits from the settings by default', function () {
    $this->withHeaders(asAdmin($this->token))
        ->postJson('/api/v1/admin/categories', ['name' => ['ar' => 'سيارات'], 'slug' => 'cars'])
        ->assertCreated();

    $field = Category::firstWhere('slug', 'cars')->fields()->first();

    expect($field->max_files)->toBe(10)
        ->and($field->max_size_kb)->toBe(5120);

    app(SettingService::class)->set('content.media_max_images', 3);
    app(SettingService::class)->set('content.media_max_image_kb', 1024);

    $this->withHeaders(asAdmin($this->token))
        ->postJson('/api/v1/admin/categories', ['name' => ['ar' => 'عقارات'], 'slug' => 'property'])
        ->assertCreated();

    $newField = Category::firstWhere('slug', 'property')->fields()->first();

    expect($newField->max_files)->toBe(3)
        ->and($newField->max_size_kb)->toBe(1024);
});

it('lets the admin set the limits per category', function () {
    $id = $this->withHeaders(asAdmin($this->token))
        ->postJson('/api/v1/admin/categories', ['name' => ['ar' => 'سيارات'], 'slug' => 'cars'])
        ->assertCreated()->json('data.id');

    $field = Category::find($id)->fields()->first();

    $this->withHeaders(asAdmin($this->token))
        ->patchJson("/api/v1/admin/category-fields/{$field->id}", [
            'max_files' => 4,
            'max_size_kb' => 2048,
        ])->assertOk();

    $shown = collect($this->getJson("/api/v1/categories/{$id}/form")->assertOk()->json('data.fields'))
        ->firstWhere('key', 'images');

    expect($shown['max_files'])->toBe(4)
        ->and($shown['max_size_kb'])->toBe(2048)
        ->and($this->media->forCategory(Category::find($id))['images'])->toBe(['array', 'max:4'])
        ->and($this->media->forCategory(Category::find($id))['images.*'])->toBe(['file', 'mimes:jpg,jpeg,png,webp,gif', 'max:2048']);
});

it('refuses more images than the category allows', function () {
    $category = Category::create(['name' => ['ar' => 'سيارات'], 'slug' => 'cars']);
    $field = $category->fields()->create([
        'field_type_id' => FieldType::query()->where('key', 'images')->value('id'),
        'key' => 'images',
        'label' => ['ar' => 'الصور'],
        'max_files' => 2,
        'max_size_kb' => 5120,
    ]);

    $rules = $this->media->forField($field);

    $two = mediaValidator($rules, ['images' => [fakeImage('a.jpg'), fakeImage('b.jpg')]]);
    $three = mediaValidator($rules, ['images' => [fakeImage('a.jpg'), fakeImage('b.jpg'), fakeImage('c.jpg')]]);

    expect($two->passes())->toBeTrue()
        ->and($three->fails())->toBeTrue()
        ->and($three->errors()->has('images'))->toBeTrue();
});

it('refuses an image larger than the category allows', function () {
    $category = Category::create(['name' => ['ar' => 'سيارات'], 'slug' => 'cars']);
    $field = $category->fields()->create([
        'field_type_id' => FieldType::query()->where('key', 'images')->value('id'),
        'key' => 'images',
        'label' => ['ar' => 'الصور'],
        'max_files' => 10,
        'max_size_kb' => 1024,
    ]);

    $rules = $this->media->forField($field);

    $small = mediaValidator($rules, ['images' => [fakeImage('small.jpg', 500)]]);
    $big = mediaValidator($rules, ['images' => [fakeImage('big.jpg', 2048)]]);

    expect($small->passes())->toBeTrue()
        ->and($big->fails())->toBeTrue()
        ->and($big->errors()->has('images.0'))->toBeTrue();
});

it('refuses a file of the wrong kind', function () {
    $category = Category::create(['name' => ['ar' => 'سيارات'], 'slug' => 'cars']);
    $images = $category->fields()->create([
        'field_type_id' => FieldType::query()->where('key', 'images')->value('id'),
        'key' => 'images',
        'label' => ['ar' => 'الصور'],
        'max_files' => 5,
        'max_size_kb' => 5120,
    ]);
    $video = $category->fields()->create([
        'field_type_id' => FieldType::query()->where('key', 'video')->value('id'),
        'key' => 'video',
        'label' => ['ar' => 'فيديو'],
        'max_files' => 1,
        'max_size_kb' => 51200,
        'allows_link' => true,
    ]);

    $pdfOnImages = mediaValidator($this->media->forField($images), [
        'images' => [UploadedFile::fake()->create('contract.pdf', 100, 'application/pdf')],
    ]);
    $imageOnVideo = mediaValidator($this->media->forField($video), [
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

    $rules = $this->media->forCategory(Category::find($id));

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

    $rules = $this->media->forCategory(Category::find($id));

    $link = mediaValidator($rules, ['video_link' => 'https://www.youtube.com/watch?v=abc123']);
    $upload = mediaValidator($rules, [
        'video' => [UploadedFile::fake()->create('walkaround.mp4', 2000, 'video/mp4')],
    ]);

    expect($link->fails())->toBeTrue()
        ->and($upload->passes())->toBeTrue();
});

it('allows one video file by default', function () {
    $category = Category::create(['name' => ['ar' => 'سيارات'], 'slug' => 'cars']);
    $field = $category->fields()->create([
        'field_type_id' => FieldType::query()->where('key', 'video')->value('id'),
        'key' => 'video',
        'label' => ['ar' => 'فيديو'],
        'max_files' => 1,
        'max_size_kb' => 51200,
        'allows_link' => true,
    ]);

    $rules = $this->media->forField($field);

    $one = mediaValidator($rules, ['video' => [UploadedFile::fake()->create('a.mp4', 1000, 'video/mp4')]]);
    $two = mediaValidator($rules, ['video' => [
        UploadedFile::fake()->create('a.mp4', 1000, 'video/mp4'),
        UploadedFile::fake()->create('b.mp4', 1000, 'video/mp4'),
    ]]);

    expect($one->passes())->toBeTrue()
        ->and($two->fails())->toBeTrue();
});
