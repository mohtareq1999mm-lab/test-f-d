<?php

use App\Modules\Catalog\Models\FieldType;
use App\Modules\Catalog\Models\Location;
use App\Modules\Core\Models\User;
use Database\Seeders\BaseSeeder;
use Illuminate\Support\Facades\DB;

it('fills every business table with one migrate --seed', function () {
    $this->seed();

    // Runtime tables (sessions, caches, queues, login tokens and one-time codes) are filled by use, never by a seeder.
    $runtime = ['migrations', 'cache', 'cache_locks', 'sessions', 'jobs', 'job_batches', 'failed_jobs', 'refresh_tokens', 'verification_codes', 'model_has_permissions'];

    $empty = collect(DB::select("select name from sqlite_master where type = 'table' and name not like 'sqlite_%'"))
        ->pluck('name')
        ->reject(fn (string $table) => in_array($table, $runtime, true))
        ->filter(fn (string $table) => DB::table($table)->count() === 0)
        ->values()
        ->all();

    expect($empty)->toBe([]);
});

it('loads only the base data when the demo is switched off', function () {
    putenv('SEED_DEMO=false');
    $_ENV['SEED_DEMO'] = 'false';

    try {
        $this->seed();
    } finally {
        putenv('SEED_DEMO');
        unset($_ENV['SEED_DEMO']);
    }

    expect(FieldType::query()->count())->toBe(11)
        ->and(Location::query()->whereNull('parent_id')->count())->toBe(27)
        ->and(User::query()->count())->toBe(1)
        ->and(DB::table('ads')->count())->toBe(0)
        ->and(DB::table('pages')->count())->toBe(5)
        ->and(DB::table('report_reasons')->count())->toBe(5);
});

it('can run twice without duplicating base or demo rows', function () {
    $this->seed();
    $users = User::query()->count();
    $locations = Location::query()->count();

    $this->seed();

    expect(User::query()->count())->toBe($users)
        ->and(Location::query()->count())->toBe($locations)
        ->and(DB::table('pages')->count())->toBe(6)
        ->and(DB::table('home_sections')->count())->toBe(5);
});

it('does not invent an admin in production', function () {
    app()->instance('env', 'production');

    app(BaseSeeder::class)->setContainer(app())->run();

    expect(User::query()->count())->toBe(0)
        ->and(FieldType::query()->count())->toBe(11);
});
