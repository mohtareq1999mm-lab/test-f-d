<?php

namespace App\Modules\Coupons\Http\Controllers\My;

use App\Http\Controllers\Controller;
use App\Modules\Coupons\Http\Requests\My\CouponPreviewStoreRequest;
use App\Modules\Coupons\Services\CouponService;
use App\Modules\Packages\Repositories\Contracts\PackageRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * What a code does to a package price before the user pays anything: the same
 * checks the request makes, without holding a use.
 */
class CouponPreviewController extends Controller
{
    public function __construct(
        private readonly CouponService $coupons,
        private readonly PackageRepository $packages,
    ) {}

    public function store(CouponPreviewStoreRequest $request): JsonResponse
    {
        $data = $request->validated();

        $package = $this->packages->findOrFail($data['package_id']);

        return response()->json([
            'data' => $this->coupons->preview($request->user(), $package, $data['coupon_code']),
        ]);
    }
}
