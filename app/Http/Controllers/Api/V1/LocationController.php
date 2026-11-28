<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\LocationResource;
use App\Models\Location;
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
            ->with(['children' => fn ($query) => $query->where('is_hidden', false)])
            ->orderBy('position')
            ->get();

        return response()->json(['data' => LocationResource::collection($locations)]);
    }
}
