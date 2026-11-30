<?php

namespace App\Modules\Accounts\Repositories\Eloquent;

use App\Modules\Accounts\Repositories\Contracts\RoleRepository;
use Illuminate\Database\Eloquent\Collection;
use Spatie\Permission\Models\Role;

class EloquentRoleRepository implements RoleRepository
{
    public function allWithPermissions(): Collection
    {
        return Role::query()
            ->with('permissions')
            ->withCount('users')
            ->orderBy('name')
            ->get();
    }

    public function create(string $name, array $permissions): Role
    {
        $role = Role::create(['name' => $name, 'guard_name' => 'api']);
        $role->syncPermissions($permissions);

        return $role;
    }

    public function update(Role $role, ?string $name, ?array $permissions): Role
    {
        if ($name !== null) {
            $role->update(['name' => $name]);
        }

        if ($permissions !== null) {
            $role->syncPermissions($permissions);
        }

        return $role->load('permissions');
    }

    public function delete(Role $role): void
    {
        $role->delete();
    }
}
