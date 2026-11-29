<?php

namespace App\Modules\Payments\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Payments\Http\Resources\PaymentMethodResource;
use App\Modules\Payments\Models\PaymentMethod;
use Illuminate\Http\JsonResponse;

/**
 * Where the user pays: the enabled methods, in the Admin's order, with the
 * instructions and the account number as they stand right now.
 */
class PaymentMethodController extends Controller
{
    public function index(): JsonResponse
    {
        $methods = PaymentMethod::query()->enabled()->orderBy('position')->get();

        return response()->json(['data' => PaymentMethodResource::collection($methods)]);
    }
}
