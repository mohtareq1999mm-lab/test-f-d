<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\AdStatus;
use App\Enums\PaymentRequestStatus;
use App\Enums\ReportStatus;
use App\Enums\ReviewStatus;
use App\Enums\SubscriptionStatus;
use App\Http\Controllers\Controller;
use App\Models\Ad;
use App\Models\PaymentRequest;
use App\Models\Report;
use App\Models\Review;
use App\Models\Subscription;
use App\Models\User;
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
