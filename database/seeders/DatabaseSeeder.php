<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * `php artisan migrate --seed` is the one command that fills the database.
 *
 * The base data always runs. The demo data (categories, packages, ads, users,
 * payments and so on) runs everywhere except production, where the demo seeder
 * refuses to run anyway. Set SEED_DEMO=false to load only the base data.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(BaseSeeder::class);

        if (! app()->isProduction() && filter_var(env('SEED_DEMO', true), FILTER_VALIDATE_BOOLEAN)) {
            $this->call(DemoSeeder::class);
        }
    }
}
