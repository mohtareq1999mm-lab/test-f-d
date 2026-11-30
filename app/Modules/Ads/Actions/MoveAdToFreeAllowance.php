<?php

namespace App\Modules\Ads\Actions;

use App\Modules\Accounts\Models\FreePlace;
use App\Modules\Ads\Domain\Enums\AdFunding;
use App\Modules\Ads\Domain\Enums\AdStatus;
use App\Modules\Ads\Models\Ad;
use App\Modules\Ads\Models\AdContent;
use App\Modules\Ads\Services\FreeAllowance;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\AuditLogger;
use App\Modules\Core\Support\BusinessClock;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * An ad whose time ran out (its paid subscription ended, or its own period did)
 * goes back under the free allowance, if the owner still has a free place. It
 * keeps its approved content, so nothing goes back to review, and it runs on
 * the free rules from that moment.
 */
class MoveAdToFreeAllowance
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly FreeAllowance $allowance,
        private readonly BusinessClock $clock,
    ) {}

    public function execute(Ad $ad, User $actor): Ad
    {
        if ($ad->funding_source === AdFunding::Free) {
            throw ValidationException::withMessages(['ad' => __('ads.already_free')]);
        }

        if ($ad->status !== AdStatus::Expired) {
            throw ValidationException::withMessages(['ad' => __('ads.only_expired_can_go_free')]);
        }

        if (! $ad->approvedContent()->exists()) {
            throw ValidationException::withMessages(['ad' => __('packages.move_needs_approved_ad')]);
        }

        if ($ad->category->isRestrictedBranch()) {
            throw ValidationException::withMessages(['ad' => __('packages.restricted_category')]);
        }

        if (! $this->allowance->canTake($ad->user)) {
            throw ValidationException::withMessages(['funding' => __('ads.no_free_allowance')]);
        }

        $place = $this->allowance->nextPlace($ad->user);

        // A free place may allow less media than the package the ad came from.
        // An ad that no longer fits cannot come back free: the owner edits it,
        // and the edit goes to review like any other.
        if ($place !== null && ! $this->fits($ad->approvedContent, $place)) {
            throw ValidationException::withMessages(['ad' => __('ads.free_slot_too_small')]);
        }

        return DB::transaction(function () use ($ad, $place, $actor) {
            $old = [
                'funding' => $ad->funding_source->value,
                'status' => $ad->status->value,
                'subscription_id' => $ad->subscription_id,
            ];

            $publishedAt = $this->clock->now();

            $ad->forceFill([
                'subscription_id' => null,
                'package_slot_id' => null,
                'free_place_id' => $place?->getKey(),
                'funding_source' => AdFunding::Free,
                'status' => AdStatus::Live,
                'published_at' => $publishedAt,
                'expires_at' => $publishedAt->addDays($this->allowance->durationDays()),
            ])->save();

            $this->allowance->take($ad);

            $this->audit->record('ad.moved_to_free_allowance', $ad, $old, [
                'funding' => AdFunding::Free->value,
                'status' => AdStatus::Live->value,
                'expires_at' => $ad->expires_at?->toIso8601String(),
            ], $actor);

            return $ad->refresh();
        });
    }

    /**
     * Whether the ad's approved media fits a slot's limits.
     */
    private function fits(AdContent $content, FreePlace $place): bool
    {
        $images = $content->getMedia(AdContent::COLLECTION_IMAGES);
        $videos = $content->getMedia(AdContent::COLLECTION_VIDEO);

        if ($images->count() > $place->max_images || $videos->count() > $place->max_video_files) {
            return false;
        }

        foreach ($images as $image) {
            if ((int) $image->size > $place->max_image_kb * 1024) {
                return false;
            }
        }

        foreach ($videos as $video) {
            if ((int) $video->size > $place->max_video_kb * 1024) {
                return false;
            }
        }

        return true;
    }
}
