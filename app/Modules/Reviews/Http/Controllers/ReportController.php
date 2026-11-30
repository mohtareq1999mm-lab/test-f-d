<?php

namespace App\Modules\Reviews\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Ads\Models\Ad;
use App\Modules\Reviews\Http\Requests\ReportStoreRequest;
use App\Modules\Reviews\Http\Resources\ReportReasonResource;
use App\Modules\Reviews\Http\Resources\ReportResource;
use App\Modules\Reviews\Repositories\Contracts\ReportReasonRepository;
use App\Modules\Reviews\Services\ReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * A logged-in visitor reports an ad. Filing a report never changes the ad's
 * state; the admin queue does that.
 */
class ReportController extends Controller
{
    public function __construct(
        private readonly ReportService $reports,
        private readonly ReportReasonRepository $reasons,
    ) {}

    /**
     * The reasons the form offers: active ones only, in the Admin's order.
     */
    public function reasons(): AnonymousResourceCollection
    {
        return ReportReasonResource::collection(
            $this->reasons->activeOrdered()
        );
    }

    public function store(Ad $ad, ReportStoreRequest $request): JsonResponse
    {
        $data = $request->validated();

        $report = $this->reports->report($ad, $request->user(), $data);

        return (new ReportResource($report->load('reason')))->response()->setStatusCode(201);
    }
}
