<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Home\HomePage;
use Illuminate\Http\JsonResponse;

/**
 * The home page the Admin built, section by section. A visitor needs no
 * account, and a change the Admin saves shows on the next request.
 */
class HomeController extends Controller
{
    public function __construct(private readonly HomePage $home) {}

    public function index(): JsonResponse
    {
        return response()->json(['data' => $this->home->sections()]);
    }
}
