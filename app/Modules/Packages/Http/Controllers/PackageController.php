<?php

namespace App\Modules\Packages\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Packages\Http\Resources\PackageResource;
use App\Modules\Packages\Models\Package;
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
