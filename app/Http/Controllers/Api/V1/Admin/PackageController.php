<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\PackageResource;
use App\Models\Package;
use App\Services\Packages\FreePackageGrantService;
use App\Services\Packages\PackageService;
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
        private readonly FreePackageGrantService $grants,
    ) {}

    public function index(): JsonResponse
    {
        $packages = Package::query()
            ->with(['slots', 'categories'])
            ->orderBy('position')
            ->get();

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
     * The Admin's grant button: hand this package to every registered user.
     * The users are granted in queued chunks, so the answer says the run
     * started rather than waiting for it.
     */
    public function grant(Request $request, Package $package): JsonResponse
    {
        $data = $request->validate([
            'force' => ['sometimes', 'boolean'],
        ]);

        $grant = $this->grants->start($package, $request->user(), (bool) ($data['force'] ?? false));

        return response()->json([
            'data' => [
                'grant_id' => $grant->getKey(),
                'status' => $grant->status->value,
                'total_users' => $grant->total_users,
            ],
            'message' => __('packages.grant_started'),
        ], 202);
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
            'auto_grant' => ['sometimes', 'boolean'],
            'position' => ['sometimes', 'integer', 'min:0'],
            'category_ids' => ['sometimes', 'array'],
            'category_ids.*' => ['integer', 'exists:categories,id'],
        ]);
    }
}
