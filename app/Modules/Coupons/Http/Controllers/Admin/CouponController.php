<?php

namespace App\Modules\Coupons\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Coupons\Http\Requests\Admin\CouponIndexRequest;
use App\Modules\Coupons\Http\Resources\CouponResource;
use App\Modules\Coupons\Models\Coupon;
use App\Modules\Coupons\Repositories\Contracts\CouponRepository;
use App\Modules\Coupons\Services\CouponReport;
use Illuminate\Http\JsonResponse;

/**
 * The dashboard: every code with its state, filtered by partner, batch or
 * state, and one code opened to show who spent it and when.
 */
class CouponController extends Controller
{
    public function __construct(
        private readonly CouponReport $report,
        private readonly CouponRepository $coupons,
    ) {}

    public function index(CouponIndexRequest $request): JsonResponse
    {
        $data = $request->validated();

        $status = $data['status'] ?? 'all';

        $coupons = $this->coupons->paginateForAdmin(
            $data['partner_id'] ?? null,
            $data['batch_id'] ?? null,
            $status,
        );

        return response()->json([
            'data' => CouponResource::collection($coupons->items()),
            'meta' => [
                'current_page' => $coupons->currentPage(),
                'last_page' => $coupons->lastPage(),
                'per_page' => $coupons->perPage(),
                'total' => $coupons->total(),
                'counts' => $this->report->counts($data['partner_id'] ?? null, $data['batch_id'] ?? null),
            ],
        ]);
    }

    public function show(Coupon $coupon): JsonResponse
    {
        return response()->json([
            'data' => new CouponResource($coupon->load(['batch', 'usages.user'])),
        ]);
    }
}
