<?php

namespace App\Modules\Coupons\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Coupons\Http\Resources\CouponResource;
use App\Modules\Coupons\Models\Coupon;
use App\Modules\Coupons\Repositories\Contracts\CouponRepository;
use App\Modules\Coupons\Services\CouponReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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

    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'partner_id' => ['nullable', 'integer', 'exists:partners,id'],
            'batch_id' => ['nullable', 'integer', 'exists:coupon_batches,id'],
            'status' => ['nullable', 'string', 'in:unused,reserved,used,expired,all'],
        ]);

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
