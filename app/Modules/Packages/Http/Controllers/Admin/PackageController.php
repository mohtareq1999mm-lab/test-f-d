<?php

namespace App\Modules\Packages\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Packages\Http\Resources\PackageResource;
use App\Modules\Packages\Models\Package;
use App\Modules\Packages\Repositories\Contracts\PackageRepository;
use App\Modules\Packages\Services\PackageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Packages are the Admin's product: a counter, a price, a period, the rights
 * each ad gets and the restricted categories it unlocks.
 */
class PackageController extends Controller
{
    public function __construct(
        private readonly PackageService $packages,
        private readonly PackageRepository $repository,
    ) {}

    public function index(): JsonResponse
    {
        $packages = $this->repository->allOrdered();

        return response()->json(['data' => PackageResource::collection($packages)]);
    }

    public function store(Request $request): JsonResponse
    {
        $package = $this->packages->create($this->validated($request, true), $request->user());

        return response()->json([
            'data' => new PackageResource($package),
            'message' => __('packages.created'),
        ], 201);
    }

    public function update(Request $request, Package $package): JsonResponse
    {
        $updated = $this->packages->update($package, $this->validated($request, false), $request->user());

        return response()->json([
            'data' => new PackageResource($updated),
            'message' => __('packages.updated'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, bool $creating): array
    {
        $required = $creating ? 'required' : 'sometimes';

        return $request->validate([
            'name' => [$required, 'array'],
            'name.ar' => [$required, 'string', 'max:120'],
            'name.en' => ['nullable', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:120', 'alpha_dash', Rule::unique('packages', 'slug')->ignore($request->route('package'))],
            'price' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'ads_count' => [$required, 'integer', 'min:1', 'max:50'],
            'period_days' => [$required, 'integer', 'min:1', 'max:3650'],
            'home_ads_count' => ['nullable', 'integer', 'min:0', 'max:50'],
            'top_of_category' => ['sometimes', 'boolean'],
            'related_ads' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
            'position' => ['sometimes', 'integer', 'min:0'],
            'category_ids' => ['sometimes', 'array'],
            'category_ids.*' => ['integer', 'exists:categories,id'],
        ]);
    }
}
