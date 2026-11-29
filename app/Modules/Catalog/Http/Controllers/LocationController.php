<?php

namespace App\Modules\Catalog\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Http\Resources\LocationResource;
use App\Modules\Catalog\Models\Location;
use Illuminate\Http\JsonResponse;

/**
 * The location picker: governorates with their visible areas.
 */
class LocationController extends Controller
{
    public function index(): JsonResponse
    {
        $locations = Location::query()
            ->visible()
            ->whereNull('parent_id')
            ->with('visibleChildren')
            ->orderBy('position')
            ->get();

        return response()->json(['data' => LocationResource::collection($locations)]);
    }
}
