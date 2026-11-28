<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test case
|--------------------------------------------------------------------------
|
| Feature tests run against the real application with a fresh in-memory
| SQLite database per test, so every scenario starts from an empty platform.
|
*/

uses(TestCase::class, RefreshDatabase::class)->in('Feature');

uses(TestCase::class)->in('Unit');

/*
|--------------------------------------------------------------------------
| Helpers
|--------------------------------------------------------------------------
|
| A test runs several HTTP requests inside one process, while a real request
| always starts from a fresh container. Resetting the guards between requests
| keeps the second request honest about what the database now says.
|
*/

function forgetGuards(): void
{
    app('auth')->forgetGuards();
}

/*
|--------------------------------------------------------------------------
| Admin requests
|--------------------------------------------------------------------------
|
| The admin endpoints all authenticate with a JWT, so the tests share one
| header builder instead of repeating the bearer string.
|
*/

function asAdmin(string $token): array
{
    return ['Authorization' => "Bearer {$token}"];
}
