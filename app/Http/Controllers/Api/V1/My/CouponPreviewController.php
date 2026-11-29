<?php

namespace App\Http\Controllers\Api\V1\My;

use App\Http\Controllers\Controller;
use App\Modules\Packages\Models\Package;
use App\Services\Coupons\CouponService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * What a code does to a package price before the user pays anything: the same
 * checks the request makes, without holding a use.
 */
class CouponPreviewController extends Controller
{
    public function __construct(private readonly CouponService $coupons) {}

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'package_id' => ['required', 'integer', 'exists:packages,id'],
            'coupon_code' => ['required', 'string', 'max:64'],
        ]);

        $package = Package::query()->findOrFail($data['package_id']);

        return response()->json([
            'data' => $this->coupons->preview($request->user(), $package, $data['coupon_code']),
        ]);
    }
}
