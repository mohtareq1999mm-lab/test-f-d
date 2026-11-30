<?php

use App\Modules\Accounts\Database\Seeders\RolesAndPermissionsSeeder;
use App\Modules\Catalog\Database\Seeders\FieldTypesSeeder;
use App\Modules\Content\Models\Page;
use App\Modules\Core\Database\Seeders\SettingsSeeder;
use App\Modules\Core\Models\User;
use Illuminate\Support\Facades\Storage;

/*
|--------------------------------------------------------------------------
| E8-07: static pages
|--------------------------------------------------------------------------
|
| The Admin writes About, Contact, Terms, Privacy and FAQ himself, in Arabic
| and English, and publishes them. Terms and Privacy keep a version for every
| published change, so a registration records which text the person accepted.
|
*/

beforeEach(function () {
    $this->seed([RolesAndPermissionsSeeder::class, FieldTypesSeeder::class, SettingsSeeder::class]);

    Storage::fake('public');

    $this->editor = placementAdmin();
    $this->editorHeaders = authHeaders($this->editor);
    $this->adminHeaders = authHeaders(adAdmin());
});

function createPage(array $headers, array $overrides = []): array
{
    $response = withAuth($headers)->postJson('/api/v1/admin/pages', array_merge([
        'slug' => 'about',
        'type' => 'page',
        'title' => ['ar' => 'من نحن', 'en' => 'About us'],
        'body' => ['ar' => 'نص الصفحة', 'en' => 'The page text'],
        'is_published' => true,
    ], $overrides));

    $response->assertCreated();

    return $response->json('data');
}

function registerPayload(array $overrides = []): array
{
    return array_merge([
        'email' => 'sara@example.com',
        'mobile' => '+201001234567',
        'password' => 'Correct-Horse-9',
        'area' => 'Giza',
        'terms_version' => '2026-11-01',
    ], $overrides);
}

it('publishes a page the Admin wrote, in both languages', function () {
    createPage($this->editorHeaders);

    $page = withAuth([])->getJson('/api/v1/pages/about');

    $page->assertOk();

    expect($page->json('data.title'))->toBe(['ar' => 'من نحن', 'en' => 'About us'])
        ->and($page->json('data.body.ar'))->toBe('نص الصفحة')
        ->and($page->json('data.version'))->toBe(1);
});

it('keeps an unpublished page away from visitors', function () {
    createPage($this->editorHeaders, ['slug' => 'faq', 'is_published' => false]);

    withAuth([])->getJson('/api/v1/pages/faq')->assertNotFound();
});

it('publishes and hides a page again', function () {
    createPage($this->editorHeaders, ['slug' => 'terms', 'type' => 'terms', 'is_published' => false]);

    $page = Page::query()->where('slug', 'terms')->firstOrFail();

    withAuth($this->editorHeaders)->postJson("/api/v1/admin/pages/{$page->getKey()}/publish", ['is_published' => true])
        ->assertOk();

    withAuth([])->getJson('/api/v1/pages/terms')->assertOk();

    withAuth($this->editorHeaders)->postJson("/api/v1/admin/pages/{$page->getKey()}/publish", ['is_published' => false])
        ->assertOk();

    withAuth([])->getJson('/api/v1/pages/terms')->assertNotFound();
});

it('keeps a version of every published change to the terms', function () {
    createPage($this->editorHeaders, ['slug' => 'terms', 'type' => 'terms']);

    $page = Page::query()->where('slug', 'terms')->firstOrFail();

    withAuth($this->editorHeaders)->patchJson("/api/v1/admin/pages/{$page->getKey()}", [
        'body' => ['ar' => 'نسخة تانية من الشروط', 'en' => 'A second version'],
    ])->assertOk()->assertJsonPath('data.version', 2);

    expect($page->refresh()->current_version)->toBe(2)
        ->and($page->versions()->count())->toBe(2)
        ->and($page->versions()->first()->body['ar'])->toBe('نسخة تانية من الشروط');

    $this->assertDatabaseHas('audit_logs', ['action' => 'page.updated']);
});

it('records the published terms version on a new registration', function () {
    createPage($this->editorHeaders, ['slug' => 'terms', 'type' => 'terms']);

    $page = Page::query()->where('slug', 'terms')->firstOrFail();

    withAuth($this->editorHeaders)->patchJson("/api/v1/admin/pages/{$page->getKey()}", [
        'body' => ['ar' => 'الشروط الجديدة'],
    ])->assertOk();

    // The configured version is no longer what the platform asks for.
    withAuth([])->postJson('/api/v1/auth/register', registerPayload())
        ->assertStatus(422)
        ->assertJsonValidationErrors('terms_version');

    withAuth([])->postJson('/api/v1/auth/register', registerPayload(['terms_version' => '2']))
        ->assertCreated();

    expect(User::query()->where('email', 'sara@example.com')->firstOrFail()->terms_version)->toBe('2');
});

it('does not version a page that is not terms or privacy', function () {
    createPage($this->editorHeaders, ['slug' => 'contact']);

    $page = Page::query()->where('slug', 'contact')->firstOrFail();

    withAuth($this->editorHeaders)->patchJson("/api/v1/admin/pages/{$page->getKey()}", [
        'body' => ['ar' => 'نص جديد'],
    ])->assertOk()->assertJsonPath('data.version', 1);
});

it('requires the content permission to write a page', function () {
    withAuth($this->adminHeaders)->postJson('/api/v1/admin/pages', [
        'slug' => 'about',
        'title' => ['ar' => 'من نحن'],
        'body' => ['ar' => 'نص'],
    ])->assertForbidden();
});
