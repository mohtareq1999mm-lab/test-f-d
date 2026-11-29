<?php

namespace App\Modules\Packages\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Packages\Http\Resources\PackageResource;
use App\Modules\Packages\Repositories\Contracts\PackageRepository;
use Illuminate\Http\JsonResponse;

/**
 * What a user may buy: the packages on sale, with their counters, prices,
 * rights and the restricted categories each one unlocks.
 */
class PackageController extends Controller
{
    public function __construct(private readonly PackageRepository $packages) {}

    public function index(): JsonResponse
    {
        $packages = $this->packages->onSale();

        return response()->json(['data' => PackageResource::collection($packages)]);
    }
}
