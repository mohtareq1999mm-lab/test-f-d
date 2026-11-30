<?php

namespace App\Modules\Reviews\Services;

use App\Modules\Ads\Models\Ad;
use App\Modules\Ads\Services\AdService;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\AuditLogger;
use App\Modules\Reviews\Actions\HandleReport;
use App\Modules\Reviews\Actions\ReportAd;
use App\Modules\Reviews\Models\Report;
use Illuminate\Validation\ValidationException;

/**
 * Reporting an ad is a signal, not a sentence: the ad stays live until an admin
 * reads the report and either handles it or suspends the ad.
 */
class ReportService
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly AdService $ads,
        private readonly ReportAd $reportAd,
        private readonly HandleReport $handleReport,
    ) {}

    /**
     * @param  array{report_reason_id?:int|null, note?:string|null}  $data
     */
    public function report(Ad $ad, User $user, array $data): Report
    {
        return $this->reportAd->execute($ad, $user, $data);
    }

    public function handle(Report $report, User $admin, ?string $note = null): Report
    {
        return $this->handleReport->execute($report, $admin, $note);
    }

    /**
     * The heavier outcome: suspend the ad, then close the report that caused it.
     */
    public function suspend(Report $report, User $admin, ?string $note = null): Report
    {
        if (! $report->isOpen()) {
            throw ValidationException::withMessages(['report' => __('reports.not_open')]);
        }

        $reason = $note ?: $report->reason?->label() ?: __('reports.suspended_default');

        $this->ads->suspend($report->ad, $reason, $admin);

        return $this->handle($report, $admin, $note ?? $reason);
    }
}
