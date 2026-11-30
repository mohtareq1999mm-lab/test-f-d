<?php

namespace App\Modules\Analytics\Repositories\Eloquent;

use App\Modules\Ads\Domain\Enums\AdStatus;
use App\Modules\Ads\Models\Ad;
use App\Modules\Analytics\Repositories\Contracts\DashboardRepository;
use App\Modules\Core\Models\User;
use App\Modules\Packages\Domain\Enums\SubscriptionStatus;
use App\Modules\Packages\Models\Subscription;
use App\Modules\Payments\Domain\Enums\PaymentRequestStatus;
use App\Modules\Payments\Models\PaymentRequest;
use App\Modules\Reviews\Domain\Enums\ReportStatus;
use App\Modules\Reviews\Domain\Enums\ReviewStatus;
use App\Modules\Reviews\Models\Report;
use App\Modules\Reviews\Models\Review;

class EloquentDashboardRepository implements DashboardRepository
{
    public function counts(): array
    {
        return [
            'ads' => [
                'pending' => Ad::query()->where('status', AdStatus::Pending)->count(),
                'live' => Ad::query()->where('status', AdStatus::Live)->count(),
                'expired' => Ad::query()->where('status', AdStatus::Expired)->count(),
                'pending_edits' => Ad::query()->whereHas('pendingContent')->count(),
            ],
            'reports' => [
                'open' => Report::query()->where('status', ReportStatus::Open)->count(),
            ],
            'reviews' => [
                'pending' => Review::query()->where('status', ReviewStatus::Pending)->count(),
            ],
            'payments' => [
                'pending' => PaymentRequest::query()->where('status', PaymentRequestStatus::Pending)->count(),
            ],
            'users' => [
                'total' => User::query()->count(),
            ],
            'subscriptions' => [
                'active' => Subscription::query()->where('status', SubscriptionStatus::Active)->count(),
            ],
        ];
    }
}
