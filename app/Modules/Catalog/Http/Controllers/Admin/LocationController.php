<?php

namespace App\Modules\Catalog\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Http\Requests\Admin\LocationReorderRequest;
use App\Modules\Catalog\Http\Requests\Admin\LocationStoreRequest;
use App\Modules\Catalog\Http\Resources\LocationResource;
use App\Modules\Catalog\Models\Location;
use App\Modules\Catalog\Repositories\Contracts\LocationRepository;
use App\Modules\Catalog\Services\LocationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LocationController extends Controller
{
    public function __construct(
        private readonly LocationService $locations,
        private readonly LocationRepository $repository,
    ) {}

    public function index(): JsonResponse
    {
        $locations = $this->repository->adminTree();

        return response()->json(['data' => LocationResource::collection($locations)]);
    }

    public function store(LocationStoreRequest $request): JsonResponse
    {
        $data = $request->validated();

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

    public function reorder(LocationReorderRequest $request): JsonResponse
    {
        $data = $request->validated();

        $this->locations->reorder($data['parent_id'] ?? null, $data['ids'], $request->user());

        return response()->json(['message' => __('admin.location_reordered')]);
    }
}
