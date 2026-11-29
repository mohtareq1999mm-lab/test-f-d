<?php

namespace App\Modules\Coupons\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Coupons\Http\Resources\CouponBatchResource;
use App\Modules\Coupons\Models\CouponBatch;
use App\Modules\Coupons\Services\CouponBatchService;
use App\Modules\Coupons\Services\CouponReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * A batch is the deal: it carries the discount, the dates, the limits and the
 * packages, and creating it writes all of its codes.
 */
class CouponBatchController extends Controller
{
    public function __construct(
        private readonly CouponBatchService $batches,
        private readonly CouponReport $report,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'partner_id' => ['nullable', 'integer', 'exists:partners,id'],
        ]);

        $batches = CouponBatch::query()
            ->with(['partner', 'packages'])
            ->when($data['partner_id'] ?? null, fn ($query, $id) => $query->where('partner_id', $id))
            ->orderByDesc('id')
            ->get();

        $batches->each(function (CouponBatch $batch): void {
            $batch->code_counts = $this->report->counts(null, $batch->getKey());
        });

        return response()->json(['data' => CouponBatchResource::collection($batches)]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'partner_id' => ['required', 'integer', 'exists:partners,id'],
            'name' => ['required', 'array'],
            'name.ar' => ['required', 'string', 'max:120'],
            'name.en' => ['nullable', 'string', 'max:120'],
            'quantity' => ['required', 'integer', 'min:1', 'max:5000'],
            'prefix' => ['required', 'string', 'regex:/^[A-Za-z]{3}$/'],
            'digits' => ['nullable', 'integer', 'min:6', 'max:12'],
            'discount_type' => ['required', 'string', 'in:percent,fixed'],
            'discount_value' => ['required', 'numeric', 'min:0'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'total_uses' => ['nullable', 'integer', 'min:1'],
            'uses_per_code' => ['nullable', 'integer', 'min:1', 'max:100'],
            'uses_per_user' => ['nullable', 'integer', 'min:1', 'max:100'],
            'package_ids' => ['nullable', 'array'],
            'package_ids.*' => ['integer', 'exists:packages,id'],
        ]);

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
