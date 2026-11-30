<?php

namespace App\Modules\Ads\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Ads\Domain\Enums\AdFunding;
use App\Modules\Ads\Http\Requests\MyAdMediaLimitsRequest;
use App\Modules\Ads\Http\Resources\MyAdDetailResource;
use App\Modules\Ads\Http\Resources\MyAdResource;
use App\Modules\Ads\Models\Ad;
use App\Modules\Ads\Repositories\Contracts\AdRepository;
use App\Modules\Ads\Services\AdFieldValidator;
use App\Modules\Ads\Services\AdService;
use App\Modules\Ads\Services\FreeAllowance;
use App\Modules\Ads\Support\MediaLimits;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Repositories\Contracts\CategoryRepository;
use App\Modules\Catalog\Support\CategoryFieldResolver;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\SettingService;
use App\Modules\Packages\Models\Package;
use App\Modules\Packages\Repositories\Contracts\SubscriptionRepository;
use App\Modules\Packages\Services\SubscriptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * The advertiser's side: create an ad, edit it, pause it, resume it, delete it,
 * and see how much of the free allowance is left.
 */
class MyAdController extends Controller
{
    public function __construct(
        private readonly AdService $ads,
        private readonly AdFieldValidator $validator,
        private readonly FreeAllowance $allowance,
        private readonly CategoryFieldResolver $fields,
        private readonly SubscriptionService $subscriptions,
        private readonly AdRepository $repository,
        private readonly CategoryRepository $categories,
        private readonly SubscriptionRepository $subscriptionRepository,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $ads = $this->repository->paginateOwned((int) $request->user()->getKey());

        return response()->json([
            'data' => MyAdResource::collection($ads->items()),
            'meta' => [
                'current_page' => $ads->currentPage(),
                'last_page' => $ads->lastPage(),
                'per_page' => $ads->perPage(),
                'total' => $ads->total(),
            ],
        ]);
    }

    /**
     * The media limits a new ad will be checked against, so the form can refuse
     * a file before it is uploaded. The server still enforces them on save.
     */
    public function mediaLimits(MyAdMediaLimitsRequest $request): JsonResponse
    {
        $data = $request->validated();

        $category = $this->categories->findOrFail($data['category_id']);
        $limits = $this->limitsFor($request->user(), $category, $data['funding'] ?? null);

        return response()->json(['data' => [
            'max_images' => $limits->maxImages,
            'max_image_kb' => $limits->maxImageKb,
            'max_video_files' => $limits->maxVideoFiles,
            'max_video_kb' => $limits->maxVideoKb,
        ]]);
    }

    public function show(Request $request, Ad $ad): JsonResponse
    {
        $this->ensureOwner($request, $ad);

        return response()->json([
            'data' => new MyAdDetailResource($ad->load([
                'category', 'location', 'approvedContent', 'pendingContent',
            ])),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        // The category decides the rest of the form, so it is read and checked
        // first: a missing one is a validation error, not a 404.
        $chosen = $request->validate([
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->where('is_hidden', false)],
        ]);

        $category = $this->categories->findOrFail($chosen['category_id']);

        $data = $request->validate($this->validator->rules(
            $category,
            $this->limitsFor($request->user(), $category, $request->input('funding')),
        ));

        $ad = $this->ads->create($request->user(), $data, $this->files($request, $category));

        return response()->json([
            'data' => new MyAdResource($ad->load(['category', 'location', 'approvedContent', 'pendingContent'])),
            'message' => __('ads.created'),
        ], 201);
    }

    public function update(Request $request, Ad $ad): JsonResponse
    {
        $this->ensureOwner($request, $ad);

        $category = $ad->category;

        $data = $request->validate($this->validator->rules(
            $category,
            $ad->packageSlot?->limits()
                ?? $ad->freePlace?->limits()
                ?? $this->limitsFor($request->user(), $category, $ad->funding_source->value),
        ));

        $updated = $this->ads->submitEdit($ad, $data, $this->files($request, $category), $request->user());

        return response()->json([
            'data' => new MyAdResource($updated->load(['category', 'location', 'approvedContent', 'pendingContent'])),
            'message' => __('ads.edit_submitted'),
        ]);
    }

    public function pause(Request $request, Ad $ad): JsonResponse
    {
        $this->ensureOwner($request, $ad);

        $paused = $this->ads->pause($ad, $request->user());

        return response()->json([
            'data' => new MyAdResource($paused->load(['category', 'location', 'approvedContent', 'pendingContent'])),
            'message' => __('ads.paused'),
        ]);
    }

    public function resume(Request $request, Ad $ad): JsonResponse
    {
        $this->ensureOwner($request, $ad);

        $resumed = $this->ads->resume($ad, $request->user());

        return response()->json([
            'data' => new MyAdResource($resumed->load(['category', 'location', 'approvedContent', 'pendingContent'])),
            'message' => __('ads.resumed'),
        ]);
    }

    /**
     * Moving a free ad into a package asks for confirmation on the screen,
     * because the subscription may start now: that is the client's job, and
     * this endpoint does the move it confirmed.
     */
    public function moveToPackage(Request $request, Ad $ad): JsonResponse
    {
        $this->ensureOwner($request, $ad);

        $data = $request->validate([
            'subscription_id' => [
                'nullable', 'integer',
                Rule::exists('subscriptions', 'id')->where('user_id', $request->user()->getKey()),
            ],
        ]);

        $subscription = isset($data['subscription_id'])
            ? $this->subscriptionRepository->findForUserOrFail($request->user(), $data['subscription_id'])
            : null;

        $moved = $this->ads->moveToPackage($ad, $subscription, $request->user());

        return response()->json([
            'data' => new MyAdResource($moved->load(['category', 'location', 'approvedContent', 'pendingContent'])),
            'message' => __('ads.moved_to_package'),
        ]);
    }

    /**
     * An expired ad the owner still wants: back under the free allowance, on
     * the free rules, as long as a free place is still unused.
     */
    public function moveToFreeAllowance(Request $request, Ad $ad): JsonResponse
    {
        $this->ensureOwner($request, $ad);

        $moved = $this->ads->moveToFreeAllowance($ad, $request->user());

        return response()->json([
            'data' => new MyAdResource($moved->load(['category', 'location', 'approvedContent', 'pendingContent'])),
            'message' => __('ads.moved_to_free_allowance'),
        ]);
    }

    public function destroy(Request $request, Ad $ad): JsonResponse
    {
        $this->ensureOwner($request, $ad);

        $this->ads->delete($ad, $request->user());

        return response()->json(['message' => __('ads.deleted')]);
    }

    public function allowance(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->allowance->summary($request->user())]);
    }

    private function ensureOwner(Request $request, Ad $ad): void
    {
        abort_unless($ad->user_id === $request->user()?->getKey(), 403);
    }

    /**
     * A paid ad is built under the limits of the package slot it takes; a free
     * ad uses the platform defaults until the free package carries its own.
     */
    private function limitsFor(?User $user, Category $category, mixed $funding): MediaLimits
    {
        // No funding in the request means a free ad, the same default the
        // service takes.
        $funding = AdFunding::tryFrom((string) $funding) ?? AdFunding::Free;

        if ($user !== null && $funding === AdFunding::Free) {
            $place = $this->allowance->nextPlace($user);

            if ($place !== null) {
                return $place->limits();
            }
        }

        if ($user !== null && $funding === AdFunding::Package) {
            $subscription = $this->subscriptions->usableFor($user, $category);
            $slot = $subscription === null ? null : $this->subscriptions->nextSlot($subscription);

            if ($slot !== null) {
                return $slot->limits();
            }
        }

        return MediaLimits::fromSettings(app(SettingService::class));
    }

    /**
     * @return array<string, mixed>
     */
    private function files(Request $request, Category $category): array
    {
        $files = [];

        foreach ($this->fields->forCategory($category) as $field) {
            if (! in_array($field->fieldType?->key, ['images', 'video'], true)) {
                continue;
            }

            $uploaded = $request->file($field->key);

            if ($uploaded !== null) {
                $files[$field->key] = $uploaded;
            }
        }

        return $files;
    }
}
