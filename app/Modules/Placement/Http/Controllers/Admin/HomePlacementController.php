<?php

namespace App\Modules\Placement\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Ads\Http\Resources\AdCardResource;
use App\Modules\Ads\Models\Ad;
use App\Modules\Ads\Repositories\Contracts\AdRepository;
use App\Modules\Placement\Http\Requests\Admin\HomePlacementStoreRequest;
use App\Modules\Placement\Http\Requests\Admin\HomePlacementUpdateRequest;
use App\Modules\Placement\Http\Resources\HomePlacementResource;
use App\Modules\Placement\Models\HomePlacement;
use App\Modules\Placement\Repositories\Contracts\HomePlacementRepository;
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
    public function __construct(
        private readonly HomePlacements $placements,
        private readonly HomePlacementRepository $repository,
        private readonly AdRepository $ads,
    ) {}

    public function index(): JsonResponse
    {
        return response()->json(['data' => HomePlacementResource::collection($this->repository->orderedWithAd())]);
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

    public function store(HomePlacementStoreRequest $request): JsonResponse
    {
        $data = $request->validated();

        $ad = $this->ads->findOrFail($data['ad_id']);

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

    public function update(HomePlacementUpdateRequest $request, HomePlacement $placement): JsonResponse
    {
        $data = $request->validated();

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
