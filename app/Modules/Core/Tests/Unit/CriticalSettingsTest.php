<?php

use App\Modules\Core\Support\CriticalSettings;

/*
|--------------------------------------------------------------------------
| E11-01: a missing critical setting stops startup with a clear message
|--------------------------------------------------------------------------
*/

it('passes when every critical setting is present', function () {
    expect(app(CriticalSettings::class)->missing())->toBe([]);

    app(CriticalSettings::class)->assert();

    expect(true)->toBeTrue();
});

it('names the missing setting in the message', function () {
    config(['jwt.secret' => null]);

    $missing = app(CriticalSettings::class)->missing();

    expect($missing)->toContain('jwt.secret');

    expect(fn () => app(CriticalSettings::class)->assert())
        ->toThrow(RuntimeException::class, 'missing settings: jwt.secret');
});

it('reports a clean configuration from the command', function () {
    $this->artisan('app:check-config')->assertSuccessful();
});
