<?php

namespace App\Modules\Catalog\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Http\Resources\LocationResource;
use App\Modules\Catalog\Models\Location;
use App\Modules\Catalog\Repositories\Contracts\LocationRepository;
use Illuminate\Http\JsonResponse;

/**
 * The location picker: governorates with their visible areas.
 */
class LocationController extends Controller
{
    public function __construct(private readonly LocationRepository $repository) {}

    public function index(): JsonResponse
    {
        $locations = $this->repository->visibleTree();

        return response()->json(['data' => LocationResource::collection($locations)]);
    }
}
