<?php

namespace App\Modules\Coupons\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Coupons\Http\Requests\Admin\CouponBatchIndexRequest;
use App\Modules\Coupons\Http\Requests\Admin\CouponBatchStoreRequest;
use App\Modules\Coupons\Http\Resources\CouponBatchResource;
use App\Modules\Coupons\Models\CouponBatch;
use App\Modules\Coupons\Repositories\Contracts\CouponBatchRepository;
use App\Modules\Coupons\Services\CouponBatchService;
use App\Modules\Coupons\Services\CouponReport;
use Illuminate\Http\JsonResponse;

/**
 * A batch is the deal: it carries the discount, the dates, the limits and the
 * packages, and creating it writes all of its codes.
 */
class CouponBatchController extends Controller
{
    public function __construct(
        private readonly CouponBatchService $batches,
        private readonly CouponReport $report,
        private readonly CouponBatchRepository $batchRepo,
    ) {}

    public function index(CouponBatchIndexRequest $request): JsonResponse
    {
        $data = $request->validated();

        $batches = $this->batchRepo->forAdmin($data['partner_id'] ?? null);

        $batches->each(function (CouponBatch $batch): void {
            $batch->code_counts = $this->report->counts(null, $batch->getKey());
        });

        return response()->json(['data' => CouponBatchResource::collection($batches)]);
    }

    public function store(CouponBatchStoreRequest $request): JsonResponse
    {
        $data = $request->validated();

        if ($data['discount_type'] === 'percent' && (float) $data['discount_value'] > 100) {
            return response()->json([
                'message' => __('coupons.percent_too_high'),
                'errors' => ['discount_value' => [__('coupons.percent_too_high')]],
            ], 422);
        }

        $batch = $this->batches->create($data, $request->user());
        $batch->code_counts = $this->report->counts(null, $batch->getKey());

        return response()->json([
            'data' => new CouponBatchResource($batch->load(['partner', 'packages'])),
            'message' => __('coupons.batch_created', ['count' => $batch->quantity]),
        ], 201);
    }

    public function show(CouponBatch $couponBatch): JsonResponse
    {
        $couponBatch->code_counts = $this->report->counts(null, $couponBatch->getKey());

        return response()->json([
            'data' => new CouponBatchResource($couponBatch->load(['partner', 'packages'])),
        ]);
    }
}
