<?php

namespace App\Modules\Reviews\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Ads\Models\Ad;
use App\Modules\Reviews\Http\Resources\ReportReasonResource;
use App\Modules\Reviews\Http\Resources\ReportResource;
use App\Modules\Reviews\Models\ReportReason;
use App\Modules\Reviews\Services\ReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * A logged-in visitor reports an ad. Filing a report never changes the ad's
 * state; the admin queue does that.
 */
class ReportController extends Controller
{
    public function __construct(private readonly ReportService $reports) {}

    /**
     * The reasons the form offers: active ones only, in the Admin's order.
     */
    public function reasons(): AnonymousResourceCollection
    {
        return ReportReasonResource::collection(
            ReportReason::query()->where('is_active', true)->orderBy('position')->orderBy('id')->get()
        );
    }

    public function store(Ad $ad, Request $request): JsonResponse
    {
        $data = $request->validate([
            'report_reason_id' => ['nullable', 'integer', 'exists:report_reasons,id'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $report = $this->reports->report($ad, $request->user(), $data);

        return (new ReportResource($report->load('reason')))->response()->setStatusCode(201);
    }
}
