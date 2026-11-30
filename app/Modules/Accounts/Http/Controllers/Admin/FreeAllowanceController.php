<?php

namespace App\Modules\Accounts\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Accounts\Http\Requests\Admin\FreeAllowanceRenewRequest;
use App\Modules\Accounts\Http\Requests\Admin\FreeAllowanceUpdateRequest;
use App\Modules\Accounts\Repositories\Contracts\FreeGrantRepository;
use App\Modules\Accounts\Services\FreeAllowanceService;
use App\Modules\Accounts\Services\FreeGrantService;
use Illuminate\Http\JsonResponse;

/**
 * The free ads, which are not a package: how many there are, how long each
 * runs, where they appear, and the media limits of each place. The two buttons
 * here give them to every registered user and switch them on for new ones.
 */
class FreeAllowanceController extends Controller
{
    public function __construct(
        private readonly FreeAllowanceService $allowance,
        private readonly FreeGrantService $grants,
        private readonly FreeGrantRepository $grantRepository,
    ) {}

    public function show(): JsonResponse
    {
        $lastGrant = $this->grantRepository->latest();

        return response()->json([
            'data' => [
                'settings' => $this->allowance->settings(),
                'places' => $this->allowance->places(),
                'last_grant' => $lastGrant === null ? null : [
                    'id' => $lastGrant->getKey(),
                    'status' => $lastGrant->status->value,
                    'total_users' => $lastGrant->total_users,
                    'granted_count' => $lastGrant->granted_count,
                    'started_at' => $lastGrant->started_at?->toIso8601String(),
                    'finished_at' => $lastGrant->finished_at?->toIso8601String(),
                ],
            ],
        ]);
    }

    public function update(FreeAllowanceUpdateRequest $request): JsonResponse
    {
        $data = $request->validated();

        $this->allowance->update($data, $request->user());

        return response()->json([
            'data' => [
                'settings' => $this->allowance->settings(),
                'places' => $this->allowance->places(),
            ],
            'message' => __('free.updated'),
        ]);
    }

    /**
     * The renew button: reset the free places of every registered user.
     */
    public function renew(FreeAllowanceRenewRequest $request): JsonResponse
    {
        $data = $request->validated();

        $grant = $this->grants->start($request->user(), (bool) ($data['force'] ?? false));

        return response()->json([
            'data' => [
                'grant_id' => $grant->getKey(),
                'status' => $grant->status->value,
                'total_users' => $grant->total_users,
            ],
            'message' => __('free.grant_started'),
        ], 202);
    }
}
