<?php

namespace App\Modules\Reviews\Actions;

use App\Modules\Core\Models\User;
use App\Modules\Core\Services\AuditLogger;
use App\Modules\Reviews\Domain\Enums\ReportStatus;
use App\Modules\Reviews\Models\Report;
use Illuminate\Validation\ValidationException;

class HandleReport
{
    public function __construct(
        private readonly AuditLogger $audit,
    ) {}

    public function execute(Report $report, User $admin, ?string $note = null): Report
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
}
