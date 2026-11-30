<?php

namespace App\Modules\Ads\Actions;

use App\Modules\Ads\Domain\Enums\AdFunding;
use App\Modules\Ads\Domain\Enums\AdStatus;
use App\Modules\Ads\Models\Ad;
use App\Modules\Ads\Services\FreeAllowance;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\AuditLogger;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * An owner sends an edit. On a live or paused ad the approved version keeps
 * serving visitors; on a rejected or expired ad this is the resubmission and
 * it takes the place that came back or reopened.
 */
class SubmitAdEdit
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly FreeAllowance $allowance,
        private readonly WriteContent $writeContent,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, UploadedFile|array<int, UploadedFile>>  $files
     */
    public function execute(Ad $ad, array $data, array $files = [], ?User $actor = null): Ad
    {
        if ($ad->status === AdStatus::Suspended) {
            throw ValidationException::withMessages(['ad' => __('ads.suspended_ad')]);
        }

        $resubmitting = in_array($ad->status, [AdStatus::Rejected, AdStatus::Expired], true);

        if ($resubmitting && $ad->funding_source === AdFunding::Free && ! $this->allowance->canTake($ad->user)) {
            throw ValidationException::withMessages(['funding' => __('ads.no_free_allowance')]);
        }

        return DB::transaction(function () use ($ad, $data, $files, $actor, $resubmitting) {
            $category = $ad->category;

            // A pending edit is replaced, not stacked: the owner is still working
            // on the same change.
            $pending = $ad->pendingContent;

            if ($pending !== null) {
                $this->writeContent->clear($pending);
                $pending->values()->delete();
                $pending->delete();
            }

            $content = $this->writeContent->execute($ad, $category, $data, $files);

            if ($resubmitting) {
                if ($ad->funding_source === AdFunding::Free) {
                    $this->allowance->take($ad);
                }

                $ad->forceFill([
                    'status' => AdStatus::Pending,
                    'rejection_reason' => null,
                ])->save();
            }

            $this->audit->record('ad.edit_submitted', $ad, [], [
                'version' => $content->version,
                'resubmission' => $resubmitting,
            ], $actor);

            return $ad->refresh();
        });
    }
}
