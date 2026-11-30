<?php

namespace App\Modules\Coupons\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Coupons\Http\Requests\Admin\PartnerIndexRequest;
use App\Modules\Coupons\Http\Resources\PartnerResource;
use App\Modules\Coupons\Models\Partner;
use App\Modules\Coupons\Repositories\Contracts\PartnerRepository;
use App\Modules\Coupons\Services\CouponReport;
use App\Modules\Coupons\Services\PartnerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The businesses the platform made deals with. Each one is listed with its
 * batches and what its codes are doing.
 */
class PartnerController extends Controller
{
    public function __construct(
        private readonly PartnerService $partners,
        private readonly CouponReport $report,
        private readonly PartnerRepository $repository,
    ) {}

    public function index(PartnerIndexRequest $request): JsonResponse
    {
        $data = $request->validated();

        $partners = $this->repository->index(
            array_key_exists('is_active', $data) ? (bool) $data['is_active'] : null,
        );

        $partners->each(function (Partner $partner): void {
            $partner->coupons_count = $this->report->counts($partner->getKey());
        });

        return response()->json(['data' => PartnerResource::collection($partners)]);
    }

    public function store(Request $request): JsonResponse
    {
        $partner = $this->partners->create($this->validated($request, true), $request->user());

        $partner->coupons_count = $this->report->counts($partner->getKey());

        return response()->json([
            'data' => new PartnerResource($partner->loadCount('batches')),
            'message' => __('coupons.partner_created'),
        ], 201);
    }

    public function update(Request $request, Partner $partner): JsonResponse
    {
        $updated = $this->partners->update($partner, $this->validated($request, false), $request->user());

        $updated->coupons_count = $this->report->counts($updated->getKey());

        return response()->json([
            'data' => new PartnerResource($updated->loadCount('batches')),
            'message' => __('coupons.partner_updated'),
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
            'is_active' => ['sometimes', 'boolean'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);
    }
}
