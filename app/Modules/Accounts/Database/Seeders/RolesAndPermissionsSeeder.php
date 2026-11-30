<?php

namespace App\Modules\Accounts\Database\Seeders;

use App\Modules\Core\Support\AdminPermissions;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (AdminPermissions::names() as $permission) {
            Permission::findOrCreate($permission, 'api');
        }

        $superAdmin = Role::findOrCreate('super-admin', 'api');
        $superAdmin->syncPermissions(AdminPermissions::names());

        Role::findOrCreate('moderator', 'api')->syncPermissions([
            'ads.manage',
            'content.manage',
            'users.manage',
        ]);

        Role::findOrCreate('content-editor', 'api')->syncPermissions([
            'content.manage',
            'placement.manage',
        ]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
