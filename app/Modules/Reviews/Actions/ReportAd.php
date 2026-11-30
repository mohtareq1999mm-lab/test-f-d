<?php

namespace App\Modules\Reviews\Actions;

use App\Modules\Ads\Models\Ad;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\AuditLogger;
use App\Modules\Reviews\Domain\Enums\ReportStatus;
use App\Modules\Reviews\Models\Report;
use Illuminate\Validation\ValidationException;

/**
 * @param  array{report_reason_id?:int|null, note?:string|null}  $data
 */
class ReportAd
{
    public function __construct(
        private readonly AuditLogger $audit,
    ) {}

    public function execute(Ad $ad, User $user, array $data): Report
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
}
