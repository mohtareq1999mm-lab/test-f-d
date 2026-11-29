<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\ReportStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\ReportResource;
use App\Models\Report;
use App\Services\Reports\ReportService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

/**
 * The report queue. An admin reads each report and either closes it or suspends
 * the ad behind it; both outcomes are audited.
 */
class AdminReportController extends Controller
{
    public function __construct(private readonly ReportService $reports) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $data = $request->validate([
            'status' => ['nullable', Rule::enum(ReportStatus::class)],
            'ad_id' => ['nullable', 'integer'],
        ]);

        $reports = Report::query()
            ->with(['reason', 'ad'])
            ->when($data['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($data['ad_id'] ?? null, fn ($q, $adId) => $q->where('ad_id', $adId))
            ->latest()
            ->paginate(20);

        return ReportResource::collection($reports);
    }

    public function handle(Report $report, Request $request): ReportResource
    {
        $data = $request->validate(['note' => ['nullable', 'string', 'max:1000']]);

        $report = $this->reports->handle($report, $request->user(), $data['note'] ?? null);

        return new ReportResource($report->load('reason'));
    }

    public function suspend(Report $report, Request $request): ReportResource
    {
        $data = $request->validate(['note' => ['nullable', 'string', 'max:1000']]);

        $report = $this->reports->suspend($report, $request->user(), $data['note'] ?? null);

        return new ReportResource($report->load('reason'));
    }
}
