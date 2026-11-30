<?php

namespace App\Modules\Ads\Actions;

use App\Modules\Ads\Domain\Enums\AdFunding;
use App\Modules\Ads\Domain\Enums\AdStatus;
use App\Modules\Ads\Models\Ad;
use App\Modules\Ads\Repositories\Contracts\AdRepository;
use App\Modules\Ads\Services\FreeAllowance;
use App\Modules\Catalog\Models\Category;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\AuditLogger;
use App\Modules\Packages\Services\SubscriptionService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * A new ad starts pending: it is not visible to visitors until the Admin
 * approves its content.
 */
class CreateAd
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly FreeAllowance $allowance,
        private readonly SubscriptionService $subscriptions,
        private readonly AdRepository $repository,
        private readonly WriteContent $writeContent,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, UploadedFile|array<int, UploadedFile>>  $files
     */
    public function execute(User $owner, array $data, array $files = []): Ad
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
            $ad = $this->repository->create([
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

            $content = $this->writeContent->execute($ad, $category, $data, $files);

            $ad->forceFill(['slug' => $content->slug])->save();

            $this->audit->record('ad.created', $ad, [], [
                'status' => AdStatus::Pending->value,
                'category_id' => $ad->category_id,
                'funding' => $funding->value,
            ], $owner);

            return $ad->refresh();
        });
    }
}
