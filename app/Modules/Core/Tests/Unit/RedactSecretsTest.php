<?php

use App\Modules\Core\Support\RedactSecrets;
use Monolog\Level;
use Monolog\LogRecord;

/*
|--------------------------------------------------------------------------
| E11-05: no passwords, codes or proof files in the logs
|--------------------------------------------------------------------------
*/

it('redacts the secret keys and keeps the rest', function () {
    $record = new LogRecord(
        new DateTimeImmutable,
        'local',
        Level::Info,
        'login attempt',
        ['password' => 'secret123', 'code' => '4821', 'identifier' => 'a@b.test', 'nested' => ['token' => 'abc']],
        ['authorization' => 'Bearer x'],
    );

    $clean = (new RedactSecrets)($record);

    expect($clean->context['password'])->toBe('[redacted]')
        ->and($clean->context['code'])->toBe('[redacted]')
        ->and($clean->context['nested']['token'])->toBe('[redacted]')
        ->and($clean->context['identifier'])->toBe('a@b.test')
        ->and($clean->extra['authorization'])->toBe('[redacted]');
});
