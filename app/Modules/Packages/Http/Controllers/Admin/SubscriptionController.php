<?php

namespace App\Modules\Packages\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Accounts\Repositories\Contracts\UserRepository;
use App\Modules\Core\Support\BusinessClock;
use App\Modules\Packages\Domain\Enums\SubscriptionSource;
use App\Modules\Packages\Http\Requests\Admin\SubscriptionIndexRequest;
use App\Modules\Packages\Http\Requests\Admin\SubscriptionStoreRequest;
use App\Modules\Packages\Http\Resources\SubscriptionResource;
use App\Modules\Packages\Models\Subscription;
use App\Modules\Packages\Notifications\SubscriptionGifted;
use App\Modules\Packages\Repositories\Contracts\PackageRepository;
use App\Modules\Packages\Repositories\Contracts\SubscriptionRepository;
use App\Modules\Packages\Services\SubscriptionService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;

/**
 * Gifts: the Admin hands a user a package for a period he chooses. It is a
 * normal subscription with no payment and no invoice behind it, so everything
 * else (allowance, rights, stopping at the end) works the same.
 */
class SubscriptionController extends Controller
{
    public function __construct(
        private readonly SubscriptionService $subscriptions,
        private readonly BusinessClock $clock,
        private readonly SubscriptionRepository $repository,
        private readonly UserRepository $users,
        private readonly PackageRepository $packages,
    ) {}

    public function index(SubscriptionIndexRequest $request): JsonResponse
    {
        $data = $request->validated();

        $subscriptions = $this->repository->paginateForAdmin($data['user_id'] ?? null);

        return response()->json([
            'data' => SubscriptionResource::collection($subscriptions->items()),
            'meta' => [
                'current_page' => $subscriptions->currentPage(),
                'last_page' => $subscriptions->lastPage(),
                'per_page' => $subscriptions->perPage(),
                'total' => $subscriptions->total(),
            ],
        ]);
    }

    public function store(SubscriptionStoreRequest $request): JsonResponse
    {
        $data = $request->validated();

        $user = $this->users->findOrFail($data['user_id']);
        $package = $this->packages->findOrFail($data['package_id']);

        $subscription = $this->subscriptions->create(
            $user,
            $package,
            SubscriptionSource::AdminGift,
            $request->user(),
            $this->businessStart($data['starts_at']),
            isset($data['ends_at']) ? $this->businessEnd($data['ends_at']) : null,
            $data['note'] ?? null,
        );

        $user->notify(new SubscriptionGifted($subscription));

        return response()->json([
            'data' => new SubscriptionResource($subscription->load('package')),
            'message' => __('packages.gift_sent'),
        ], 201);
    }

    /**
     * The Admin picks calendar dates in the business timezone: the gift starts
     * at the beginning of its day and ends at the end of its last day.
     */
    private function businessStart(string $date): CarbonImmutable
    {
        return $this->clock->toUtc(CarbonImmutable::parse($date)->toDateString().' 00:00:00');
    }

    private function businessEnd(string $date): CarbonImmutable
    {
        return $this->clock->toUtc(CarbonImmutable::parse($date)->toDateString().' 23:59:59');
    }
}
