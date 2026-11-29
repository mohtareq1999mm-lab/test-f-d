<?php

namespace App\Modules\Catalog\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Http\Resources\LocationResource;
use App\Modules\Catalog\Models\Location;
use App\Modules\Catalog\Services\LocationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LocationController extends Controller
{
    public function __construct(private readonly LocationService $locations) {}

    public function index(): JsonResponse
    {
        $locations = Location::query()
            ->whereNull('parent_id')
            ->with('childrenRecursive')
            ->orderBy('position')
            ->get();

        return response()->json(['data' => LocationResource::collection($locations)]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'parent_id' => ['nullable', 'integer', Rule::exists('locations', 'id')],
            'name' => ['required', 'array'],
            'name.ar' => ['required', 'string', 'max:120'],
            'name.en' => ['nullable', 'string', 'max:120'],
            'slug' => ['required', 'string', 'max:120', 'alpha_dash', Rule::unique('locations', 'slug')],
            'is_hidden' => ['sometimes', 'boolean'],
        ]);

        $location = $this->locations->create($data, $request->user());

        return response()->json(['data' => new LocationResource($location->load('childrenRecursive'))], 201);
    }

    public function update(Request $request, Location $location): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'array'],
            'name.ar' => ['required_with:name', 'string', 'max:120'],
            'name.en' => ['nullable', 'string', 'max:120'],
            'slug' => ['sometimes', 'string', 'max:120', 'alpha_dash', Rule::unique('locations', 'slug')->ignore($location->id)],
            'parent_id' => ['sometimes', 'nullable', 'integer', Rule::exists('locations', 'id')],
            'is_hidden' => ['sometimes', 'boolean'],
        ]);

        $updated = $this->locations->update($location, $data, $request->user());

        return response()->json(['data' => new LocationResource($updated->load('childrenRecursive'))]);
    }

    public function destroy(Request $request, Location $location): JsonResponse
    {
        $this->locations->delete($location, $request->user());

        return response()->json(['message' => __('admin.location_deleted')]);
    }

    public function reorder(Request $request): JsonResponse
    {
        $data = $request->validate([
            'parent_id' => ['nullable', 'integer', Rule::exists('locations', 'id')],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', Rule::exists('locations', 'id')],
        ]);

        $this->locations->reorder($data['parent_id'] ?? null, $data['ids'], $request->user());

        return response()->json(['message' => __('admin.location_reordered')]);
    }
}
