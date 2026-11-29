<?php

namespace App\Modules\Placement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Placement\Services\HomePage;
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
