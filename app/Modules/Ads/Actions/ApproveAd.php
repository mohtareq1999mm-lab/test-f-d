<?php

namespace App\Modules\Ads\Actions;

use App\Modules\Ads\Domain\Enums\AdContentStatus;
use App\Modules\Ads\Domain\Enums\AdStatus;
use App\Modules\Ads\Models\Ad;
use App\Modules\Ads\Models\AdContent;
use App\Modules\Ads\Notifications\AdApproved;
use App\Modules\Ads\Services\FreeAllowance;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\AuditLogger;
use App\Modules\Core\Support\BusinessClock;
use App\Modules\Packages\Services\SubscriptionService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The Admin approves the pending version: it becomes what visitors see, and the
 * ad goes live. A paid ad starts its subscription here, not at the payment.
 */
class ApproveAd
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly FreeAllowance $allowance,
        private readonly SubscriptionService $subscriptions,
        private readonly BusinessClock $clock,
    ) {}

    public function execute(Ad $ad, User $admin): Ad
    {
        $content = $ad->pendingContent;

        if ($content === null) {
            throw ValidationException::withMessages(['ad' => __('ads.nothing_to_review')]);
        }

        // An approval on an ad that already had a published version is an edit
        // approval, and the message says so.
        $wasEdit = $ad->approvedContent()->exists();

        return DB::transaction(function () use ($ad, $content, $admin, $wasEdit) {
            $old = ['status' => $ad->status->value];

            $content->forceFill([
                'status' => AdContentStatus::Approved,
                'reviewed_by' => $admin->getKey(),
                'reviewed_at' => now(),
                'rejection_reason' => null,
            ])->save();

            $publishedAt = $this->clock->now();

            $ad->forceFill([
                'status' => AdStatus::Live,
                'published_at' => $publishedAt,
                'expires_at' => $publishedAt->addDays($this->allowance->durationDays()),
                'slug' => $content->slug,
                'rejection_reason' => null,
                'price' => $this->priceFrom($content),
            ])->save();

            $this->audit->record('ad.approved', $ad, $old, [
                'status' => AdStatus::Live->value,
                'version' => $content->version,
            ], $admin);

            // A paid ad that goes live starts its subscription: the period
            // runs from here, not from the payment.
            $this->subscriptions->startForAd($ad->refresh());

            $ad->user->notify(new AdApproved($ad, $wasEdit));

            return $ad->refresh();
        });
    }

    /**
     * The price the ad shows, taken from the answer of the category's price
     * field: a category without one has no price, and the card simply omits it.
     */
    private function priceFrom(AdContent $content): ?string
    {
        $raw = $content->values()
            ->whereHas('field', fn ($query) => $query->where('key', 'price'))
            ->value('value');

        $decoded = is_string($raw) ? json_decode($raw, true) : $raw;
        $number = is_array($decoded) ? reset($decoded) : $decoded;

        return is_numeric($number) ? number_format((float) $number, 2, '.', '') : null;
    }
}
