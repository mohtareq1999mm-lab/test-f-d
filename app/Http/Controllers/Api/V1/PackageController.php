<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\PackageResource;
use App\Models\Package;
use Illuminate\Http\JsonResponse;

/**
 * What a user may buy: the packages on sale, with their counters, prices,
 * rights and the restricted categories each one unlocks.
 */
class PackageController extends Controller
{
    public function index(): JsonResponse
    {
        $packages = Package::query()
            ->onSale()
            ->with(['slots', 'categories'])
            ->get();

        return response()->json(['data' => PackageResource::collection($packages)]);
    }
}
