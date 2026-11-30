<?php

namespace App\Modules\Accounts\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Accounts\Http\Requests\Admin\AssignRolesRequest;
use App\Modules\Accounts\Http\Requests\Admin\UserIndexRequest;
use App\Modules\Accounts\Http\Resources\UserResource;
use App\Modules\Accounts\Repositories\Contracts\UserRepository;
use App\Modules\Accounts\Services\TokenService;
use App\Modules\Core\Domain\Enums\UserStatus;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly TokenService $tokens,
        private readonly UserRepository $users,
    ) {}

    /**
     * The user list the moderation screens need: who is here, in what state,
     * and with which roles.
     */
    public function index(UserIndexRequest $request): JsonResponse
    {
        $data = $request->validated();

        $users = $this->users->paginateForAdmin($data, $data['per_page'] ?? 20);

        return response()->json([
            'data' => UserResource::collection($users->items()),
            'meta' => [
                'current_page' => $users->currentPage(),
                'last_page' => $users->lastPage(),
                'per_page' => $users->perPage(),
                'total' => $users->total(),
            ],
        ]);
    }

    public function assignRoles(AssignRolesRequest $request, User $user): JsonResponse
    {
        $old = ['roles' => $user->getRoleNames()->all()];

        $user->syncRoles($request->input('roles'));

        $this->audit->record('user.roles_changed', $user, $old, [
            'roles' => $user->getRoleNames()->all(),
        ]);

        return response()->json(['data' => new UserResource($user->refresh())]);
    }

    public function suspend(User $user): JsonResponse
    {
        if ($user->status === UserStatus::Suspended) {
            throw ValidationException::withMessages(['user' => __('admin.already_suspended')]);
        }

        $old = ['status' => $user->status->value];

        $user->forceFill([
            'status' => UserStatus::Suspended,
            'suspended_at' => now(),
        ])->save();

        // Suspension signs the account out everywhere at once.
        $this->tokens->revokeEverySession($user);

        $this->audit->record('user.suspended', $user, $old, [
            'status' => UserStatus::Suspended->value,
        ]);

        return response()->json(['data' => new UserResource($user->refresh())]);
    }
}
