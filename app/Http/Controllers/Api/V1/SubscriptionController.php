<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\SubscriptionResource;
use App\Services\Packages\SubscriptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The advertiser's subscriptions: what is left in each one and when it ends.
 */
class SubscriptionController extends Controller
{
    public function __construct(private readonly SubscriptionService $subscriptions) {}

    public function index(Request $request): JsonResponse
    {
        $subscriptions = $this->subscriptions->forUser($request->user());

        return response()->json(['data' => SubscriptionResource::collection($subscriptions)]);
    }
}
