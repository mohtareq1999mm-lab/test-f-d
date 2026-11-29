<?php

namespace App\Modules\Accounts\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Accounts\Models\FreeGrant;
use App\Modules\Accounts\Services\FreeAllowanceService;
use App\Modules\Accounts\Services\FreeGrantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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
    ) {}

    public function show(): JsonResponse
    {
        $lastGrant = FreeGrant::query()->latest('id')->first();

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

    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'ads_count' => ['sometimes', 'integer', 'min:1', 'max:50'],
            'duration_days' => ['sometimes', 'integer', 'min:1', 'max:3650'],
            'renews_monthly' => ['sometimes', 'boolean'],
            'auto_grant' => ['sometimes', 'boolean'],
            'home_ads_count' => ['sometimes', 'integer', 'min:0', 'max:50'],
            'top_of_category' => ['sometimes', 'boolean'],
            'related_ads' => ['sometimes', 'boolean'],
            'places' => ['sometimes', 'array'],
            'places.*.id' => ['required', 'integer', 'exists:free_places,id'],
            'places.*.max_images' => ['sometimes', 'integer', 'min:0', 'max:50'],
            'places.*.max_image_kb' => ['sometimes', 'integer', 'min:1', 'max:51200'],
            'places.*.max_video_files' => ['sometimes', 'integer', 'min:0', 'max:10'],
            'places.*.max_video_kb' => ['sometimes', 'integer', 'min:1', 'max:512000'],
        ]);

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
    public function renew(Request $request): JsonResponse
    {
        $data = $request->validate([
            'force' => ['sometimes', 'boolean'],
        ]);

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
