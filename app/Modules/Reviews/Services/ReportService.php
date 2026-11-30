<?php

namespace App\Modules\Reviews\Services;

use App\Modules\Ads\Models\Ad;
use App\Modules\Ads\Services\AdService;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\AuditLogger;
use App\Modules\Reviews\Domain\Enums\ReportStatus;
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
    ) {}

    /**
     * @param  array{report_reason_id?:int|null, note?:string|null}  $data
     */
    public function report(Ad $ad, User $user, array $data): Report
    {
        if ((int) $ad->user_id === (int) $user->getKey()) {
            throw ValidationException::withMessages(['ad' => __('reports.own_ad')]);
        }

        $open = Report::query()
            ->where('ad_id', $ad->getKey())
            ->where('user_id', $user->getKey())
            ->where('status', ReportStatus::Open)
            ->exists();

        if ($open) {
            throw ValidationException::withMessages(['ad' => __('reports.already_reported')]);
        }

        $report = Report::create([
            'ad_id' => $ad->getKey(),
            'user_id' => $user->getKey(),
            'report_reason_id' => $data['report_reason_id'] ?? null,
            'note' => $data['note'] ?? null,
            'status' => ReportStatus::Open,
        ]);

        $this->audit->record('report.filed', $report, [], [
            'ad_id' => $ad->getKey(),
            'reason_id' => $report->report_reason_id,
            'status' => ReportStatus::Open->value,
        ], $user);

        return $report;
    }

    public function handle(Report $report, User $admin, ?string $note = null): Report
    {
        if (! $report->isOpen()) {
            throw ValidationException::withMessages(['report' => __('reports.not_open')]);
        }

        $report->forceFill([
            'status' => ReportStatus::Handled,
            'handled_by' => $admin->getKey(),
            'handled_at' => now(),
            'handler_note' => $note,
        ])->save();

        $this->audit->record('report.handled', $report, ['status' => ReportStatus::Open->value], [
            'status' => ReportStatus::Handled->value,
            'note' => $note,
        ], $admin);

        return $report;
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
