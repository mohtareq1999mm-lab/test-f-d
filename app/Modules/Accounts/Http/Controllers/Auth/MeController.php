<?php

namespace App\Modules\Accounts\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Modules\Accounts\Http\Requests\Auth\ChangePasswordRequest;
use App\Modules\Accounts\Http\Requests\Auth\UpdateProfileRequest;
use App\Modules\Accounts\Http\Resources\UserResource;
use App\Modules\Accounts\Services\TokenService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MeController extends Controller
{
    public function __construct(private readonly TokenService $tokens) {}

    public function show(Request $request): JsonResponse
    {
        return response()->json(['data' => new UserResource($request->user()->loadMissing('roles'))]);
    }

    public function updateProfile(UpdateProfileRequest $request): JsonResponse
    {
        $user = $request->user();

        $user->forceFill($request->safe()->only(['mobile', 'area', 'location_id', 'name']))->save();

        return response()->json([
            'data' => new UserResource($user->refresh()),
            'message' => __('auth.profile_updated'),
        ]);
    }

    public function updateLocale(Request $request): JsonResponse
    {
        $request->validate([
            'locale' => ['required', 'string', Rule::in(config('core.locales'))],
        ]);

        $user = $request->user();
        $user->forceFill(['locale' => $request->string('locale')->toString()])->save();

        return response()->json([
            'data' => new UserResource($user->refresh()),
            'message' => __('auth.locale_updated'),
        ]);
    }

    public function changePassword(ChangePasswordRequest $request): JsonResponse
    {
        $user = $request->user();

        $user->forceFill(['password' => $request->string('password')->toString()])->save();

        $this->tokens->revokeEverySession($user);

        return response()->json(['message' => __('auth.password_changed')]);
    }
}
