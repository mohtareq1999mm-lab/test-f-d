<?php

namespace App\Modules\Ads\Services;

use App\Modules\Ads\Actions\ApproveAd;
use App\Modules\Ads\Actions\CreateAd;
use App\Modules\Ads\Actions\DeleteAd;
use App\Modules\Ads\Actions\MoveAdCategory;
use App\Modules\Ads\Actions\MoveAdToFreeAllowance;
use App\Modules\Ads\Actions\MoveAdToPackage;
use App\Modules\Ads\Actions\PauseAd;
use App\Modules\Ads\Actions\ReinstateAd;
use App\Modules\Ads\Actions\RejectAd;
use App\Modules\Ads\Actions\ResumeAd;
use App\Modules\Ads\Actions\SubmitAdEdit;
use App\Modules\Ads\Actions\SuspendAd;
use App\Modules\Ads\Actions\WriteContent;
use App\Modules\Ads\Domain\Enums\AdStatus;
use App\Modules\Ads\Models\Ad;
use App\Modules\Ads\Repositories\Contracts\AdRepository;
use App\Modules\Catalog\Models\Category;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\AuditLogger;
use App\Modules\Packages\Models\Subscription;
use Illuminate\Http\UploadedFile;

/**
 * The life of an ad: created pending, approved by the Admin, live until it
 * expires, paused or deleted by its owner, suspended by the Admin.
 *
 * An edit never overwrites what visitors see. It becomes a new pending content
 * version, and the approved version keeps serving the ad until the Admin
 * approves the new one.
 *
 * Every decision lives in an Action; this keeps the names the controllers, the
 * console commands and the tests already call.
 */
class AdService
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly AdRepository $repository,
        private readonly WriteContent $writeContent,
        private readonly CreateAd $createAd,
        private readonly SubmitAdEdit $submitAdEdit,
        private readonly ApproveAd $approveAd,
        private readonly MoveAdToPackage $moveAdToPackage,
        private readonly MoveAdToFreeAllowance $moveAdToFreeAllowance,
        private readonly RejectAd $rejectAd,
        private readonly ReinstateAd $reinstateAd,
        private readonly SuspendAd $suspendAd,
        private readonly MoveAdCategory $moveAdCategory,
        private readonly DeleteAd $deleteAd,
        private readonly ResumeAd $resumeAd,
        private readonly PauseAd $pauseAd,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, UploadedFile|array<int, UploadedFile>>  $files
     */
    public function create(User $owner, array $data, array $files = []): Ad
    {
        return $this->createAd->execute($owner, $data, $files);
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, UploadedFile|array<int, UploadedFile>>  $files
     */
    public function submitEdit(Ad $ad, array $data, array $files = [], ?User $actor = null): Ad
    {
        return $this->submitAdEdit->execute($ad, $data, $files, $actor);
    }

    public function moveToPackage(Ad $ad, ?Subscription $subscription, User $actor): Ad
    {
        return $this->moveAdToPackage->execute($ad, $subscription, $actor);
    }

    public function moveToFreeAllowance(Ad $ad, User $actor): Ad
    {
        return $this->moveAdToFreeAllowance->execute($ad, $actor);
    }

    public function approve(Ad $ad, User $admin): Ad
    {
        return $this->approveAd->execute($ad, $admin);
    }

    public function reject(Ad $ad, User $admin, string $reason): Ad
    {
        return $this->rejectAd->execute($ad, $admin, $reason);
    }

    public function pause(Ad $ad, ?User $actor = null): Ad
    {
        return $this->pauseAd->execute($ad, $actor);
    }

    public function resume(Ad $ad, ?User $actor = null): Ad
    {
        return $this->resumeAd->execute($ad, $actor);
    }

    /**
     * Deleting is the owner's choice, and only for an ad that is not live. The
     * place comes back, and the ad, its media and its reviews are removed a
     * month later.
     */
    public function delete(Ad $ad, ?User $actor = null): void
    {
        $this->deleteAd->execute($ad, $actor);
    }

    public function moveCategory(Ad $ad, Category $category, User $admin): Ad
    {
        return $this->moveAdCategory->execute($ad, $category, $admin);
    }

    public function suspend(Ad $ad, string $reason, User $admin): Ad
    {
        return $this->suspendAd->execute($ad, $reason, $admin);
    }

    public function reinstate(Ad $ad, User $admin): Ad
    {
        return $this->reinstateAd->execute($ad, $admin);
    }

    /**
     * Ads whose time ran out stop being live. Their place does not come back
     * inside the same cycle: it reopens with the next one.
     */
    public function expireDue(): int
    {
        $ads = $this->repository->dueToExpire();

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
        $ads = $this->repository->deletedBefore(now()->subMonth());

        foreach ($ads as $ad) {
            foreach ($ad->contents()->with('media')->get() as $content) {
                $this->writeContent->clear($content);
                $content->values()->delete();
                $content->delete();
            }

            $ad->forceDelete();
        }

        return $ads->count();
    }
}
