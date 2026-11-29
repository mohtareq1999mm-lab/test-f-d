<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\PaymentMethodResource;
use App\Models\PaymentMethod;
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
