<?php

namespace App\Modules\Accounts\Repositories\Contracts;

use Illuminate\Database\Eloquent\Collection;
use Spatie\Permission\Models\Role;

/**
 * The role reads and writes. The roles themselves belong to Spatie's package,
 * so the queries and the permission sync live here and the controller keeps
 * the rules about which role may change.
 */
interface RoleRepository
{
    /**
     * Every role with its permissions and how many users hold it.
     *
     * @return Collection<int, Role>
     */
    public function allWithPermissions(): Collection;

    /**
     * @param  array<int, string>  $permissions
     */
    public function create(string $name, array $permissions): Role;

    /**
     * @param  array<int, string>|null  $permissions
     */
    public function update(Role $role, ?string $name, ?array $permissions): Role;

    public function delete(Role $role): void;
}
