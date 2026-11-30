<?php

namespace App\Modules\Analytics\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Analytics\Repositories\Contracts\DashboardRepository;
use Illuminate\Http\JsonResponse;

/**
 * The first screen an admin opens: what is waiting for him, in one request,
 * so the review queues are one click away instead of ten screens.
 */
class DashboardController extends Controller
{
    public function __construct(private readonly DashboardRepository $dashboard) {}

    public function index(): JsonResponse
    {
        return response()->json(['data' => $this->dashboard->counts()]);
    }
}
