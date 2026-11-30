<?php

namespace App\Modules\Reviews\Actions;

use App\Modules\Ads\Models\Ad;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\AuditLogger;
use App\Modules\Reviews\Domain\Enums\ReportStatus;
use App\Modules\Reviews\Models\Report;
use App\Modules\Reviews\Repositories\Contracts\ReportRepository;
use Illuminate\Validation\ValidationException;

class ReportAd
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly ReportRepository $reports,
    ) {}

    public function execute(Ad $ad, User $user, array $data): Report
    {
        if ((int) $ad->user_id === (int) $user->getKey()) {
            throw ValidationException::withMessages(['ad' => __('reports.own_ad')]);
        }

        $open = $this->reports->hasOpen($ad->getKey(), $user->getKey());

        if ($open) {
            throw ValidationException::withMessages(['ad' => __('reports.already_reported')]);
        }

        $report = $this->reports->create([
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
