<?php

namespace App\Modules\Placement\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Ads\Http\Resources\AdCardResource;
use App\Modules\Ads\Models\Ad;
use App\Modules\Placement\Http\Resources\HomePlacementResource;
use App\Modules\Placement\Models\HomePlacement;
use App\Modules\Placement\Services\HomePlacements;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * The Admin's control of the home page slider: which paid ads may go there, for
 * which hours, in which order, and the override that puts any live ad there.
 */
class HomePlacementController extends Controller
{
    public function __construct(private readonly HomePlacements $placements) {}

    public function index(): JsonResponse
    {
        $placements = HomePlacement::query()
            ->with(['ad.approvedContent', 'subscription'])
            ->orderBy('position')
            ->orderByDesc('starts_at')
            ->get();

        return response()->json(['data' => HomePlacementResource::collection($placements)]);
    }

    /**
     * The ads the Admin may place from a package: the package still has room on
     * the home page for them.
     */
    public function eligible(): JsonResponse
    {
        $eligible = $this->placements->eligible();

        return response()->json([
            'data' => AdCardResource::collection($eligible),
            'meta' => ['shown' => $eligible->count()],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'ad_id' => ['required', 'integer', 'exists:ads,id'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'is_override' => ['sometimes', 'boolean'],
        ]);

        $ad = Ad::query()->findOrFail($data['ad_id']);

        $placement = $this->placements->place(
            $ad,
            Carbon::parse($data['starts_at']),
            Carbon::parse($data['ends_at']),
            $request->user(),
            (bool) ($data['is_override'] ?? false),
        );

        return response()->json([
            'data' => new HomePlacementResource($placement->load('ad.approvedContent')),
            'message' => __('admin.placement_created'),
        ], 201);
    }

    public function update(Request $request, HomePlacement $placement): JsonResponse
    {
        $data = $request->validate([
            'starts_at' => ['sometimes', 'date'],
            'ends_at' => ['sometimes', 'date'],
            'position' => ['sometimes', 'integer', 'min:0'],
        ]);

        foreach (['starts_at', 'ends_at'] as $field) {
            if (array_key_exists($field, $data)) {
                $data[$field] = Carbon::parse($data[$field]);
            }
        }

        $updated = $this->placements->update($placement, $data, $request->user());

        return response()->json([
            'data' => new HomePlacementResource($updated->load('ad.approvedContent')),
            'message' => __('admin.placement_updated'),
        ]);
    }

    public function destroy(Request $request, HomePlacement $placement): JsonResponse
    {
        $this->placements->remove($placement, $request->user());

        return response()->json(['message' => __('admin.placement_removed')]);
    }
}
