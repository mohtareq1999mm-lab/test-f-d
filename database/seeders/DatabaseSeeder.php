<?php

namespace Database\Seeders;

use App\Modules\Accounts\Database\Seeders\RolesAndPermissionsSeeder;
use App\Modules\Core\Database\Seeders\SettingsSeeder;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,
            SettingsSeeder::class,
        ]);
    }
}
