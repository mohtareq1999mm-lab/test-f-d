<?php

namespace App\Modules\Analytics\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Ads\Domain\Enums\AdStatus;
use App\Modules\Ads\Models\Ad;
use App\Modules\Core\Models\User;
use App\Modules\Packages\Domain\Enums\SubscriptionStatus;
use App\Modules\Packages\Models\Subscription;
use App\Modules\Payments\Domain\Enums\PaymentRequestStatus;
use App\Modules\Payments\Models\PaymentRequest;
use App\Modules\Reviews\Domain\Enums\ReportStatus;
use App\Modules\Reviews\Domain\Enums\ReviewStatus;
use App\Modules\Reviews\Models\Report;
use App\Modules\Reviews\Models\Review;
use Illuminate\Http\JsonResponse;

/**
 * The first screen an admin opens: what is waiting for him, in one request,
 * so the review queues are one click away instead of ten screens.
 */
class DashboardController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => [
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
            ],
        ]);
    }
}
