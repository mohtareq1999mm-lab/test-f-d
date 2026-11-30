<?php

namespace App\Modules\Accounts\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Ads\Models\Ad;
use App\Modules\Ads\Repositories\Contracts\AdRepository;
use App\Modules\Ads\Services\FreeAllowance;
use App\Modules\Analytics\Services\AdStatsService;
use App\Modules\Packages\Domain\Enums\SubscriptionStatus;
use App\Modules\Packages\Services\SubscriptionService;
use App\Modules\Payments\Models\Invoice;
use App\Modules\Payments\Models\PaymentRequest;
use App\Modules\Payments\Repositories\Contracts\InvoiceRepository;
use App\Modules\Payments\Repositories\Contracts\PaymentRequestRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * One screen for the advertiser: the ads and what waits for approval, the
 * package and what is left of it, the requests and invoices, and the numbers
 * for each ad. Numbers only, never who contacted.
 */
class MyDashboardController extends Controller
{
    public function __construct(
        private readonly AdStatsService $stats,
        private readonly SubscriptionService $subscriptions,
        private readonly FreeAllowance $allowance,
        private readonly AdRepository $ads,
        private readonly PaymentRequestRepository $requests,
        private readonly InvoiceRepository $invoices,
    ) {}

    public function show(Request $request): JsonResponse
    {
        $user = $request->user();

        $ads = $this->ads->ownedWithContent((int) $user->getKey());

        $stats = $this->stats->forMany($ads);

        $active = $this->subscriptions->forUser($user)
            ->first(fn ($subscription) => $subscription->status === SubscriptionStatus::Active);

        return response()->json([
            'data' => [
                'ads' => $ads->map(fn (Ad $ad) => [
                    'id' => $ad->getKey(),
                    'address' => $ad->address(),
                    'title' => $ad->approvedContent?->title ?? $ad->pendingContent?->title,
                    'status' => $ad->status->value,
                    'waiting_for_approval' => $ad->pendingContent !== null,
                    'rating' => [
                        'count' => (int) $ad->reviews_count,
                        'average' => (float) $ad->rating_avg,
                        'good' => (int) $ad->good_reviews_count,
                    ],
                    'stats' => $stats[$ad->getKey()],
                ])->values(),
                'allowance' => $this->allowance->summary($user),
                'package' => $active === null ? null : [
                    'id' => $active->getKey(),
                    'name' => $active->package?->name,
                    'ends_at' => $active->ends_at?->toIso8601String(),
                ],
                'payment_requests' => $this->requests->recentForUser((int) $user->getKey())
                    ->map(fn (PaymentRequest $paymentRequest) => [
                        'id' => $paymentRequest->getKey(),
                        'package_name' => $paymentRequest->package_name,
                        'total_amount' => (float) $paymentRequest->total_amount,
                        'status' => $paymentRequest->status->value,
                        'created_at' => $paymentRequest->created_at?->toIso8601String(),
                    ])->values(),
                'invoices' => $this->invoices->recentForUser((int) $user->getKey())
                    ->map(fn (Invoice $invoice) => [
                        'id' => $invoice->getKey(),
                        'number' => $invoice->number,
                        'total_amount' => (float) $invoice->total_amount,
                        'currency' => $invoice->currency,
                        'issued_at' => $invoice->issued_at?->toIso8601String(),
                    ])->values(),
                'unread_notifications' => $user->unreadNotifications()->count(),
            ],
        ]);
    }
}
