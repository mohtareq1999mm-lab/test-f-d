<?php

namespace App\Modules\Ads\Services;

use App\Modules\Accounts\Models\FreePlace;
use App\Modules\Ads\Enums\AdContentStatus;
use App\Modules\Ads\Enums\AdFunding;
use App\Modules\Ads\Enums\AdStatus;
use App\Modules\Ads\Models\Ad;
use App\Modules\Ads\Models\AdContent;
use App\Modules\Ads\Models\AdFieldValue;
use App\Modules\Ads\Notifications\AdApproved;
use App\Modules\Ads\Notifications\AdCategoryMoved;
use App\Modules\Ads\Notifications\AdReinstated;
use App\Modules\Ads\Notifications\AdRejected;
use App\Modules\Ads\Notifications\AdSuspended;
use App\Modules\Ads\Support\AdSlug;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Support\CategoryFieldResolver;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\AuditLogger;
use App\Modules\Core\Support\BusinessClock;
use App\Modules\Packages\Enums\SubscriptionStatus;
use App\Modules\Packages\Models\Package;
use App\Modules\Packages\Models\Subscription;
use App\Modules\Packages\Services\SubscriptionService;
use App\Modules\Search\Support\ArabicText;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The life of an ad: created pending, approved by the Admin, live until it
 * expires, paused or deleted by its owner, suspended by the Admin.
 *
 * An edit never overwrites what visitors see. It becomes a new pending content
 * version, and the approved version keeps serving the ad until the Admin
 * approves the new one.
 */
class AdService
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly FreeAllowance $allowance,
        private readonly AdFieldValidator $validator,
        private readonly CategoryFieldResolver $fields,
        private readonly AdSlug $slugs,
        private readonly BusinessClock $clock,
        private readonly SubscriptionService $subscriptions,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, UploadedFile|array<int, UploadedFile>>  $files
     */
    public function create(User $owner, array $data, array $files = []): Ad
    {
        $category = Category::query()->findOrFail($data['category_id']);

        $funding = AdFunding::tryFrom((string) ($data['funding'] ?? AdFunding::Free->value)) ?? AdFunding::Free;

        $subscription = null;
        $slot = null;

        if ($funding === AdFunding::Package) {
            // A paid ad takes a place under a subscription that still has ads
            // and that opens this category.
            $subscription = $this->subscriptions->usableFor($owner, $category);
            $slot = $subscription === null ? null : $this->subscriptions->nextSlot($subscription);

            if ($subscription === null || $slot === null) {
                throw ValidationException::withMessages(['funding' => __('packages.no_subscription')]);
            }
        } elseif ($category->isRestrictedBranch()) {
            // A restricted category is open to subscribers only.
            throw ValidationException::withMessages(['category_id' => __('packages.restricted_category')]);
        }

        if ($funding === AdFunding::Free && ! $this->allowance->canTake($owner)) {
            throw ValidationException::withMessages(['funding' => __('ads.no_free_allowance')]);
        }

        // A free ad is built on a free place, so the Admin edits its media
        // limits on the free allowance screen.
        $freePlace = $funding === AdFunding::Free ? $this->allowance->nextPlace($owner) : null;

        return DB::transaction(function () use ($owner, $data, $files, $category, $funding, $subscription, $slot, $freePlace) {
            $ad = Ad::create([
                'user_id' => $owner->getKey(),
                'subscription_id' => $subscription?->getKey(),
                'package_slot_id' => $slot?->getKey(),
                'free_place_id' => $freePlace?->getKey(),
                'category_id' => $category->getKey(),
                'location_id' => $data['location_id'] ?? null,
                'status' => AdStatus::Pending,
                'funding_source' => $funding,
                'contact_whatsapp' => (bool) ($data['contact_whatsapp'] ?? false),
                'contact_phone' => (bool) ($data['contact_phone'] ?? false),
                'whatsapp_number' => $data['whatsapp_number'] ?? null,
                'phone_number' => $data['phone_number'] ?? null,
            ]);

            if ($funding === AdFunding::Free) {
                $this->allowance->take($ad);
            }

            $content = $this->writeContent($ad, $category, $data, $files);

            $ad->forceFill(['slug' => $content->slug])->save();

            $this->audit->record('ad.created', $ad, [], [
                'status' => AdStatus::Pending->value,
                'category_id' => $ad->category_id,
                'funding' => $funding->value,
            ], $owner);

            return $ad->refresh();
        });
    }

    /**
     * An owner sends an edit. On a live or paused ad the approved version keeps
     * serving visitors; on a rejected or expired ad this is the resubmission and
     * it takes the place that came back or reopened.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, UploadedFile|array<int, UploadedFile>>  $files
     */
    public function submitEdit(Ad $ad, array $data, array $files = [], ?User $actor = null): Ad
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
                $this->clearMedia($pending);
                $pending->values()->delete();
                $pending->delete();
            }

            $content = $this->writeContent($ad, $category, $data, $files);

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

    /**
     * A free ad moves into a package without being rewritten: its content is
     * already approved, so nothing goes back to review. What changes is who
     * pays for it. Its duration stops being its own and follows the
     * subscription, and its free place opens at once for the next free ad.
     */
    public function moveToPackage(Ad $ad, ?Subscription $subscription, User $actor): Ad
    {
        if ($ad->funding_source === AdFunding::Package) {
            throw ValidationException::withMessages(['ad' => __('packages.already_in_package')]);
        }

        if ($ad->status === AdStatus::Suspended) {
            throw ValidationException::withMessages(['ad' => __('ads.suspended_ad')]);
        }

        if (! $ad->approvedContent()->exists()) {
            throw ValidationException::withMessages(['ad' => __('packages.move_needs_approved_ad')]);
        }

        $subscription ??= $this->subscriptions->usableFor($ad->user, $ad->category);

        if ($subscription === null
            || ! in_array($subscription->status, [SubscriptionStatus::Approved, SubscriptionStatus::Active], true)
            || $subscription->remainingAds() < 1) {
            throw ValidationException::withMessages(['subscription_id' => __('packages.no_subscription')]);
        }

        $slot = $this->subscriptions->nextSlot($subscription);

        if ($slot === null) {
            throw ValidationException::withMessages(['subscription_id' => __('packages.no_subscription')]);
        }

        return DB::transaction(function () use ($ad, $subscription, $slot, $actor) {
            $old = [
                'funding' => $ad->funding_source->value,
                'status' => $ad->status->value,
                'expires_at' => $ad->expires_at?->toIso8601String(),
            ];

            // An expired ad gets its life back under the package; a live or
            // paused one keeps the state its owner left it in, and a pending
            // edit keeps waiting for review while the approved version serves.
            $status = $ad->status === AdStatus::Expired ? AdStatus::Live : $ad->status;

            $ad->forceFill([
                'subscription_id' => $subscription->getKey(),
                'package_slot_id' => $slot->getKey(),
                'funding_source' => AdFunding::Package,
                'free_cycle_started_on' => null,
                'free_place_id' => null,
                'expires_at' => null,
                'status' => $status,
                'published_at' => $status === AdStatus::Live
                    ? ($ad->published_at ?? $this->clock->now())
                    : $ad->published_at,
            ])->save();

            $this->audit->record('ad.moved_to_package', $ad, $old, [
                'funding' => AdFunding::Package->value,
                'subscription_id' => $subscription->getKey(),
                'package_slot_id' => $slot->getKey(),
                'status' => $status->value,
            ], $actor);

            // The first paid ad that is live starts the subscription's clock.
            if ($status === AdStatus::Live) {
                $this->subscriptions->startForAd($ad->refresh());
            }

            return $ad->refresh();
        });
    }

    /**
     * The other way round: an ad whose time ran out (its paid subscription
     * ended, or its own period did) goes back under the free allowance, if the
     * owner still has a free place. It keeps its approved content, so nothing
     * goes back to review, and it runs on the free rules from that moment.
     */
    public function moveToFreeAllowance(Ad $ad, User $actor): Ad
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

    public function approve(Ad $ad, User $admin): Ad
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

    public function reject(Ad $ad, User $admin, string $reason): Ad
    {
        $content = $ad->pendingContent;

        if ($content === null) {
            throw ValidationException::withMessages(['ad' => __('ads.nothing_to_review')]);
        }

        return DB::transaction(function () use ($ad, $content, $admin, $reason) {
            $hadApproved = $ad->approvedContent()->exists();
            $old = ['status' => $ad->status->value];

            $content->forceFill([
                'status' => AdContentStatus::Rejected,
                'rejection_reason' => $reason,
                'reviewed_by' => $admin->getKey(),
                'reviewed_at' => now(),
            ])->save();

            if ($hadApproved) {
                // A rejected edit keeps the approved version live.
                $ad->forceFill(['rejection_reason' => $reason])->save();
            } else {
                $ad->forceFill([
                    'status' => AdStatus::Rejected,
                    'rejection_reason' => $reason,
                    'free_cycle_started_on' => null,
                ])->save();
            }

            $this->audit->record('ad.rejected', $ad, $old, [
                'status' => $ad->status->value,
                'reason' => $reason,
                'edit_rejected' => $hadApproved,
            ], $admin);

            $ad->user->notify(new AdRejected($ad, $reason, $hadApproved));

            return $ad->refresh();
        });
    }

    public function pause(Ad $ad, ?User $actor = null): Ad
    {
        if ($ad->status !== AdStatus::Live) {
            throw ValidationException::withMessages(['ad' => __('ads.only_live_can_pause')]);
        }

        $ad->forceFill(['status' => AdStatus::Paused])->save();

        $this->audit->record('ad.paused', $ad, ['status' => AdStatus::Live->value], ['status' => AdStatus::Paused->value], $actor);

        return $ad->refresh();
    }

    public function resume(Ad $ad, ?User $actor = null): Ad
    {
        if ($ad->status !== AdStatus::Paused) {
            throw ValidationException::withMessages(['ad' => __('ads.only_paused_can_resume')]);
        }

        if ($ad->expires_at !== null && $ad->expires_at->isPast()) {
            $ad->forceFill(['status' => AdStatus::Expired])->save();

            throw ValidationException::withMessages(['ad' => __('ads.ad_expired')]);
        }

        $ad->forceFill(['status' => AdStatus::Live])->save();

        $this->audit->record('ad.resumed', $ad, ['status' => AdStatus::Paused->value], ['status' => AdStatus::Live->value], $actor);

        return $ad->refresh();
    }

    /**
     * Deleting is the owner's choice, and only for an ad that is not live. The
     * place comes back, and the ad, its media and its reviews are removed a
     * month later.
     */
    public function delete(Ad $ad, ?User $actor = null): void
    {
        // A live ad cannot be removed from under the visitors; pause it first,
        // and a paused one can be deleted.
        if ($ad->status === AdStatus::Live) {
            throw ValidationException::withMessages(['ad' => __('ads.live_cannot_be_deleted')]);
        }

        DB::transaction(function () use ($ad, $actor) {
            $ad->delete();

            $this->audit->record('ad.deleted', $ad, ['status' => $ad->status->value], ['deleted' => true], $actor);
        });
    }

    public function moveCategory(Ad $ad, Category $category, User $admin): Ad
    {
        $old = ['category_id' => $ad->category_id];

        $ad->forceFill(['category_id' => $category->getKey()])->save();

        $this->audit->record('ad.category_moved', $ad, $old, ['category_id' => $category->getKey()], $admin);

        $ad->user->notify(new AdCategoryMoved($ad, $category));

        return $ad->refresh();
    }

    public function suspend(Ad $ad, string $reason, User $admin): Ad
    {
        $old = ['status' => $ad->status->value];

        $ad->forceFill([
            'status' => AdStatus::Suspended,
            'suspension_reason' => $reason,
        ])->save();

        $this->audit->record('ad.suspended', $ad, $old, [
            'status' => AdStatus::Suspended->value,
            'reason' => $reason,
        ], $admin);

        $ad->user->notify(new AdSuspended($ad, $reason));

        return $ad->refresh();
    }

    public function reinstate(Ad $ad, User $admin): Ad
    {
        if ($ad->status !== AdStatus::Suspended) {
            throw ValidationException::withMessages(['ad' => __('ads.not_suspended')]);
        }

        $expired = $ad->expires_at !== null && $ad->expires_at->isPast();

        $ad->forceFill([
            'status' => $expired ? AdStatus::Expired : AdStatus::Live,
            'suspension_reason' => null,
        ])->save();

        $this->audit->record('ad.reinstated', $ad, ['status' => AdStatus::Suspended->value], [
            'status' => $ad->status->value,
        ], $admin);

        $ad->user->notify(new AdReinstated($ad));

        return $ad->refresh();
    }

    /**
     * Ads whose time ran out stop being live. Their place does not come back
     * inside the same cycle: it reopens with the next one.
     */
    public function expireDue(): int
    {
        $ads = Ad::query()
            ->where('status', AdStatus::Live)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->get();

        foreach ($ads as $ad) {
            $ad->forceFill(['status' => AdStatus::Expired])->save();

            $this->audit->record('ad.expired', $ad, ['status' => AdStatus::Live->value], ['status' => AdStatus::Expired->value]);
        }

        return $ads->count();
    }

    /**
     * A month after deletion the ad and everything under it is gone for good.
     */
    public function purgeDeleted(): int
    {
        $ads = Ad::onlyTrashed()->where('deleted_at', '<=', now()->subMonth())->get();

        foreach ($ads as $ad) {
            foreach ($ad->contents()->with('media')->get() as $content) {
                $this->clearMedia($content);
                $content->values()->delete();
                $content->delete();
            }

            $ad->forceDelete();
        }

        return $ads->count();
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, UploadedFile|array<int, UploadedFile>>  $files
     */
    private function writeContent(Ad $ad, Category $category, array $data, array $files): AdContent
    {
        $version = (int) $ad->contents()->max('version') + 1;

        $content = $ad->contents()->create([
            'version' => $version,
            'status' => AdContentStatus::Pending,
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'video_link' => $data['video_link'] ?? null,
            'slug' => $this->slugs->from((string) ($data['title']['ar'] ?? $data['title']['en'] ?? '')),
        ]);

        $answers = $this->validator->valuesFrom($category, $data);

        foreach ($answers as $fieldId => $value) {
            AdFieldValue::create([
                'ad_content_id' => $content->getKey(),
                'category_field_id' => $fieldId,
                'value' => $value,
            ]);
        }

        $this->storeMedia($content, $category, $files);

        // The text a keyword search reads: both languages of the title and the
        // description and every answer, normalized once here so a visitor's
        // spelling does not decide whether he finds the ad.
        $content->forceFill([
            'title_text' => ArabicText::join([$content->title['ar'] ?? '', $content->title['en'] ?? '']),
            'search_text' => ArabicText::join(array_merge([
                $content->title['ar'] ?? '',
                $content->title['en'] ?? '',
                $content->description['ar'] ?? '',
                $content->description['en'] ?? '',
            ], array_values($answers))),
        ])->save();

        return $content->refresh();
    }

    /**
     * @param  array<string, UploadedFile|array<int, UploadedFile>>  $files
     */
    private function storeMedia(AdContent $content, Category $category, array $files): void
    {
        foreach ($this->fields->forCategory($category) as $field) {
            $collection = match ($field->fieldType?->key) {
                'images' => AdContent::COLLECTION_IMAGES,
                'video' => AdContent::COLLECTION_VIDEO,
                default => null,
            };

            if ($collection === null || ! array_key_exists($field->key, $files)) {
                continue;
            }

            $uploads = is_array($files[$field->key]) ? $files[$field->key] : [$files[$field->key]];

            foreach ($uploads as $upload) {
                if ($upload instanceof UploadedFile) {
                    $content->addMedia($upload)->toMediaCollection($collection);
                }
            }
        }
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

    private function clearMedia(AdContent $content): void
    {
        $content->clearMediaCollection(AdContent::COLLECTION_IMAGES);
        $content->clearMediaCollection(AdContent::COLLECTION_VIDEO);
    }
}
