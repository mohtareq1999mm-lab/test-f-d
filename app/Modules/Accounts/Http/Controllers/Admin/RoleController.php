<?php

namespace App\Modules\Accounts\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Accounts\Http\Requests\Admin\StoreRoleRequest;
use App\Modules\Accounts\Http\Requests\Admin\UpdateRoleRequest;
use App\Modules\Accounts\Http\Resources\RoleResource;
use App\Modules\Core\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function index(): JsonResponse
    {
        $roles = Role::query()->with('permissions')->withCount('users')->orderBy('name')->get();

        return response()->json(['data' => RoleResource::collection($roles)]);
    }

    public function store(StoreRoleRequest $request): JsonResponse
    {
        $role = Role::create(['name' => $request->string('name')->toString(), 'guard_name' => 'api']);
        $role->syncPermissions($request->input('permissions'));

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

        if ($request->has('name')) {
            $role->update(['name' => $request->string('name')->toString()]);
        }

        if ($request->has('permissions')) {
            $role->syncPermissions($request->input('permissions'));
        }

        $role->load('permissions');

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

        $role->delete();

        return response()->json(['message' => __('admin.role_deleted')]);
    }
}
