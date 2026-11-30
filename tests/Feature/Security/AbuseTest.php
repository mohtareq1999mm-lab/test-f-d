<?php

use App\Modules\Accounts\Database\Seeders\RolesAndPermissionsSeeder;
use App\Modules\Ads\Models\Ad;
use App\Modules\Catalog\Database\Seeders\FieldTypesSeeder;
use App\Modules\Core\Database\Seeders\SettingsSeeder;
use App\Modules\Core\Domain\Enums\UserStatus;
use App\Modules\Core\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

/*
|--------------------------------------------------------------------------
| Abuse: injection, script text, hostile uploads and mass assignment
|--------------------------------------------------------------------------
|
| These tests send what an attacker sends. They pin what the platform does
| today: a hostile value is refused or treated as plain text, never run, and
| it never reaches a server error.
|
*/

beforeEach(function () {
    $this->seed([RolesAndPermissionsSeeder::class, FieldTypesSeeder::class, SettingsSeeder::class]);

    Storage::fake('public');
});

function hostileStrings(): array
{
    return [
        "' OR 1=1 --",
        "'; DROP TABLE ads; --",
        '" OR ""="',
        '1; SELECT pg_sleep(5)',
        "%' UNION SELECT email, password FROM users --",
        '\\',
        '%00',
    ];
}

it('treats a hostile search keyword as plain text', function (string $payload) {
    $category = adCategory();
    $owner = User::factory()->create();
    submitAd(authHeaders($owner), $category);

    $before = Ad::query()->count();

    $this->getJson('/api/v1/search?'.http_build_query(['q' => $payload]))
        ->assertStatus(200);

    expect(Ad::query()->count())->toBe($before)
        ->and(DB::table('users')->count())->toBe(1);
})->with(hostileStrings());

it('refuses a hostile value where a number or a choice is expected', function (string $param, string $payload) {
    $status = $this->getJson('/api/v1/search?'.http_build_query([$param => $payload]))->status();

    expect($status)->toBe(422);
})->with([
    ['category_id', '1 OR 1=1'],
    ['category_id', '1; DROP TABLE ads'],
    ['location_id', "' OR '1'='1"],
    ['sort', 'price_asc; DROP TABLE ads'],
    ['sort', '(SELECT 1)'],
]);

it('never answers a hostile sign-in identifier with a server error', function (string $payload) {
    $status = $this->postJson('/api/v1/auth/login', [
        'identifier' => $payload,
        'password' => 'whatever-123',
    ])->status();

    expect($status)->toBeIn([401, 422, 429]);
})->with(hostileStrings());

it('stores script text in an ad as text and answers it as JSON', function () {
    $category = adCategory();
    $owner = User::factory()->create();
    $script = '<script>alert(1)</script>';

    $response = withAuth(authHeaders($owner))
        ->postJson('/api/v1/my/ads', adPayload($category, [
            'title' => ['ar' => $script],
            'description' => ['ar' => '<img src=x onerror=alert(1)>'],
        ]));

    expect($response->status())->toBeIn([201, 422]);

    if ($response->status() === 201) {
        expect($response->headers->get('Content-Type'))->toContain('application/json');

        $stored = Ad::query()->firstOrFail()->contents()->first();

        // Whatever is kept, it is kept as a string the clients render as text.
        expect($stored->title['ar'])->toBeString();
    }
});

it('refuses a script disguised as an image', function () {
    $category = adCategory();
    $owner = User::factory()->create();

    $payload = adPayload($category);
    // The testing fake reports a mime type from the file name, so a real file
    // is used here: the server must look at what is inside it.
    $path = tempnam(sys_get_temp_dir(), 'abuse');
    file_put_contents($path, '<?php echo "owned"; ?>');
    $payload['images'] = [new UploadedFile($path, 'photo.jpg', 'image/jpeg', null, true)];

    withAuth(authHeaders($owner))
        ->post('/api/v1/my/ads', $payload)
        ->assertStatus(422)
        ->assertJsonValidationErrors('images.0');

    expect(Ad::query()->count())->toBe(0);
});

it('refuses a file with an executable extension in the images field', function (string $name) {
    $category = adCategory();
    $owner = User::factory()->create();

    $payload = adPayload($category);
    $payload['images'] = [UploadedFile::fake()->create($name, 10, 'application/x-php')];

    withAuth(authHeaders($owner))
        ->post('/api/v1/my/ads', $payload)
        ->assertStatus(422)
        ->assertJsonValidationErrors('images.0');
})->with(['shell.php', 'shell.phtml', 'shell.jpg.php', 'run.exe']);

it('refuses an images field that is not a list of files', function () {
    $category = adCategory();
    $owner = User::factory()->create();

    $payload = adPayload($category, ['images' => 'not-a-file']);

    withAuth(authHeaders($owner))
        ->postJson('/api/v1/my/ads', $payload)
        ->assertStatus(422);
});

it('ignores the fields a visitor must not set when registering', function () {
    Notification::fake();

    $this->postJson('/api/v1/auth/register', [
        'email' => 'mallory@example.com',
        'mobile' => '+201001239999',
        'password' => 'Correct-Horse-9',
        'area' => 'Giza',
        'terms_version' => '2026-11-01',
        'status' => 'active',
        'email_verified_at' => now()->toDateTimeString(),
        'google_id' => 'attacker',
        'token_version' => 99,
        'roles' => ['admin'],
        'is_admin' => true,
    ])->assertCreated();

    $user = User::where('email', 'mallory@example.com')->firstOrFail();

    expect($user->status)->toBe(UserStatus::Pending)
        ->and($user->email_verified_at)->toBeNull()
        ->and($user->google_id)->toBeNull()
        ->and($user->roles()->count())->toBe(0);
});

it('ignores the fields a member must not change on their own profile', function () {
    $user = User::factory()->create();
    $before = $user->only(['email', 'status', 'google_id', 'email_verified_at']);

    withAuth(authHeaders($user))->patchJson('/api/v1/me/profile', [
        'email' => 'taken-over@example.com',
        'status' => 'suspended',
        'google_id' => 'attacker',
        'email_verified_at' => null,
        'roles' => ['admin'],
    ]);

    $user->refresh();

    expect($user->only(['email', 'status', 'google_id', 'email_verified_at']))->toEqual($before)
        ->and($user->roles()->count())->toBe(0);
});

it('does not let a member set the status or owner of an ad', function () {
    $category = adCategory();
    $owner = User::factory()->create();
    $other = User::factory()->create();

    withAuth(authHeaders($owner))
        ->postJson('/api/v1/my/ads', adPayload($category, [
            'status' => 'live',
            'user_id' => $other->getKey(),
            'published_at' => now()->toDateTimeString(),
            'rating_avg' => 5,
        ]))
        ->assertCreated();

    $ad = Ad::query()->firstOrFail();

    expect($ad->status->value)->toBe('pending')
        ->and($ad->user_id)->toBe($owner->getKey())
        ->and($ad->published_at)->toBeNull();
});
