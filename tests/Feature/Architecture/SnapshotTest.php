<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

/*
 * Behaviour-neutrality guards for the module restructure.
 *
 * Both snapshots are committed in tests/Snapshots. A refactor that moves code
 * must leave them untouched. A change here means a route or the database
 * schema really changed, and has to be a deliberate decision.
 * Refresh with: UPDATE_SNAPSHOTS=1 php artisan test --filter=SnapshotTest
 */

function snapshotRoutes(): string
{
    $rows = collect(Route::getRoutes()->getRoutes())
        ->filter(fn ($route) => str_starts_with($route->uri(), 'api/'))
        ->map(function ($route) {
            $action = $route->getActionName();

            return [
                'methods' => implode('|', array_values(array_diff($route->methods(), ['HEAD']))),
                'uri' => $route->uri(),
                'name' => $route->getName(),
                'action' => str_contains($action, '@') ? class_basename(explode('@', $action)[0]).'@'.explode('@', $action)[1] : class_basename($action),
                'middleware' => array_values($route->gatherMiddleware()),
            ];
        })
        ->sortBy(fn ($row) => $row['uri'].' '.$row['methods'])
        ->values()
        ->all();

    return json_encode($rows, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n";
}

function snapshotSchema(): string
{
    $rows = DB::select("select type, name, sql from sqlite_master where name not like 'sqlite_%' and sql is not null order by type, name");

    $tables = collect($rows)
        ->map(fn ($row) => "-- {$row->type} {$row->name}\n".preg_replace('/\s+/', ' ', $row->sql))
        ->implode("\n");

    $ran = DB::table('migrations')->orderBy('id')->pluck('migration')->implode("\n");

    return $tables."\n\n-- migrations in the order they ran\n".$ran."\n";
}

function assertSnapshot(string $file, string $actual): void
{
    $path = base_path('tests/Snapshots/'.$file);

    if (getenv('UPDATE_SNAPSHOTS') === '1') {
        file_put_contents($path, $actual);
    }

    expect(file_exists($path))->toBeTrue("Missing snapshot {$file}");
    expect($actual)->toBe(file_get_contents($path));
}

it('keeps every API route (method, uri, name, action, middleware) unchanged', function () {
    assertSnapshot('routes.json', snapshotRoutes());
});

it('keeps the database schema unchanged after all migrations run', function () {
    assertSnapshot('schema.sql', snapshotSchema());
});

it('resolves every API route to itself, so no route hides another', function () {
    $routes = Route::getRoutes();

    foreach ($routes->getRoutes() as $route) {
        if (! str_starts_with($route->uri(), 'api/')) {
            continue;
        }

        $url = '/'.preg_replace_callback('/\{(\w+)\??\}/', fn ($m) => $m[1] === 'address' ? '1-sample' : '1', $route->uri());
        $method = array_values(array_diff($route->methods(), ['HEAD']))[0];
        $matched = $routes->match(Request::create($url, $method));

        expect($matched->uri())->toBe($route->uri(), "{$method} {$url} is answered by another route");
    }
});
