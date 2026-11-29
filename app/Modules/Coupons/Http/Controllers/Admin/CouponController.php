<?php

namespace App\Modules\Coupons\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Coupons\Http\Resources\CouponResource;
use App\Modules\Coupons\Models\Coupon;
use App\Modules\Coupons\Models\CouponBatch;
use App\Modules\Coupons\Services\CouponReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The dashboard: every code with its state, filtered by partner, batch or
 * state, and one code opened to show who spent it and when.
 */
class CouponController extends Controller
{
    public function __construct(private readonly CouponReport $report) {}

    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'partner_id' => ['nullable', 'integer', 'exists:partners,id'],
            'batch_id' => ['nullable', 'integer', 'exists:coupon_batches,id'],
            'status' => ['nullable', 'string', 'in:unused,reserved,used,expired,all'],
        ]);

        $status = $data['status'] ?? 'all';

        $query = Coupon::query()
            ->with('batch')
            ->when($data['batch_id'] ?? null, fn ($builder, $id) => $builder->where('coupon_batch_id', $id))
            ->when(
                ($data['partner_id'] ?? null) && ! ($data['batch_id'] ?? null),
                fn ($builder, $id) => $builder->whereIn(
                    'coupon_batch_id',
                    CouponBatch::query()->where('partner_id', $id)->select('id'),
                ),
            )
            ->when($status !== 'all', fn ($builder) => $builder->status($status))
            ->orderBy('id');

        $coupons = $query->paginate(50);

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
