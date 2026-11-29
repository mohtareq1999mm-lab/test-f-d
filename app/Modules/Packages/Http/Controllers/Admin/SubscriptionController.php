<?php

namespace App\Modules\Packages\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Core\Models\User;
use App\Modules\Core\Support\BusinessClock;
use App\Modules\Packages\Enums\SubscriptionSource;
use App\Modules\Packages\Http\Resources\SubscriptionResource;
use App\Modules\Packages\Models\Package;
use App\Modules\Packages\Models\Subscription;
use App\Modules\Packages\Notifications\SubscriptionGifted;
use App\Modules\Packages\Services\SubscriptionService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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
    ) {}

    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        $subscriptions = Subscription::query()
            ->with('package')
            ->when($data['user_id'] ?? null, fn ($query, $id) => $query->forUser((int) $id))
            ->orderByDesc('id')
            ->paginate(20);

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

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'package_id' => ['required', 'integer', 'exists:packages,id'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $user = User::query()->findOrFail($data['user_id']);
        $package = Package::query()->findOrFail($data['package_id']);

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
