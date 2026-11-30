<?php

namespace App\Modules\Accounts\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Accounts\Http\Requests\Admin\StoreRoleRequest;
use App\Modules\Accounts\Http\Requests\Admin\UpdateRoleRequest;
use App\Modules\Accounts\Http\Resources\RoleResource;
use App\Modules\Accounts\Repositories\Contracts\RoleRepository;
use App\Modules\Core\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly RoleRepository $roles,
    ) {}

    public function index(): JsonResponse
    {
        return response()->json(['data' => RoleResource::collection($this->roles->allWithPermissions())]);
    }

    public function store(StoreRoleRequest $request): JsonResponse
    {
        $role = $this->roles->create(
            $request->string('name')->toString(),
            $request->input('permissions', []),
        );

        $this->audit->record('role.created', $role, [], [
            'name' => $role->name,
            'permissions' => $role->permissions->pluck('name')->all(),
        ]);

        return response()->json(['data' => new RoleResource($role->load('permissions'))], 201);
    }

    public function update(UpdateRoleRequest $request, Role $role): JsonResponse
    {
        $old = [
            'name' => $role->name,
            'permissions' => $role->permissions->pluck('name')->all(),
        ];

        $role = $this->roles->update(
            $role,
            $request->has('name') ? $request->string('name')->toString() : null,
            $request->has('permissions') ? $request->input('permissions') : null,
        );

        $this->audit->record('role.updated', $role, $old, [
            'name' => $role->name,
            'permissions' => $role->permissions->pluck('name')->all(),
        ]);

        return response()->json(['data' => new RoleResource($role)]);
    }

    public function destroy(Request $request, Role $role): JsonResponse
    {
        if ($role->name === 'super-admin') {
            throw ValidationException::withMessages(['role' => __('admin.super_admin_locked')]);
        }

        $this->audit->record('role.deleted', $role, [
            'name' => $role->name,
            'permissions' => $role->permissions->pluck('name')->all(),
        ], []);

        $this->roles->delete($role);

        return response()->json(['message' => __('admin.role_deleted')]);
    }
}
