<?php

namespace App\Modules\Reviews\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Reviews\Http\Requests\Admin\AdminReportHandleRequest;
use App\Modules\Reviews\Http\Requests\Admin\AdminReportIndexRequest;
use App\Modules\Reviews\Http\Requests\Admin\AdminReportSuspendRequest;
use App\Modules\Reviews\Http\Resources\ReportResource;
use App\Modules\Reviews\Models\Report;
use App\Modules\Reviews\Services\ReportService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * The report queue. An admin reads each report and either closes it or suspends
 * the ad behind it; both outcomes are audited.
 */
class AdminReportController extends Controller
{
    public function __construct(private readonly ReportService $reports) {}

    public function index(AdminReportIndexRequest $request): AnonymousResourceCollection
    {
        $data = $request->validated();

        $reports = Report::query()
            ->with(['reason', 'ad'])
            ->when($data['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($data['ad_id'] ?? null, fn ($q, $adId) => $q->where('ad_id', $adId))
            ->latest()
            ->paginate(20);

        return ReportResource::collection($reports);
    }

    public function handle(Report $report, AdminReportHandleRequest $request): ReportResource
    {
        $data = $request->validated();

        $report = $this->reports->handle($report, $request->user(), $data['note'] ?? null);

        return new ReportResource($report->load('reason'));
    }

    public function suspend(Report $report, AdminReportSuspendRequest $request): ReportResource
    {
        $data = $request->validated();

        $report = $this->reports->suspend($report, $request->user(), $data['note'] ?? null);

        return new ReportResource($report->load('reason'));
    }
}
