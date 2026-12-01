<?php

namespace Database\Seeders;

use App\Modules\Accounts\Database\Seeders\AdminUserSeeder;
use App\Modules\Accounts\Database\Seeders\RolesAndPermissionsSeeder;
use App\Modules\Catalog\Database\Seeders\FieldTypesSeeder;
use App\Modules\Catalog\Database\Seeders\LocationsSeeder;
use App\Modules\Content\Database\Seeders\PagesSeeder;
use App\Modules\Core\Database\Seeders\SettingsSeeder;
use App\Modules\Placement\Database\Seeders\HomeSectionsSeeder;
use App\Modules\Reviews\Database\Seeders\ReportReasonsSeeder;
use Illuminate\Database\Seeder;

/**
 * What every install needs, in production too: the roles and permissions, the
 * settings, the field types, the places, the report reasons, the home page, the
 * legal pages and the first super admin. Every seeder here can run again
 * without duplicating a row.
 */
class BaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,
            SettingsSeeder::class,
            FieldTypesSeeder::class,
            LocationsSeeder::class,
            ReportReasonsSeeder::class,
            AdminUserSeeder::class,
            PagesSeeder::class,
            HomeSectionsSeeder::class,
        ]);
    }
}
