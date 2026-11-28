<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\MyAdResource;
use App\Models\Ad;
use App\Models\Category;
use App\Services\Ads\AdFieldValidator;
use App\Services\Ads\AdService;
use App\Services\Ads\FreeAllowance;
use App\Services\Settings\SettingService;
use App\Support\Categories\CategoryFieldResolver;
use App\Support\Media\MediaLimits;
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
    ) {}

    public function index(Request $request): JsonResponse
    {
        $ads = Ad::query()
            ->ownedBy($request->user()->getKey())
            ->with(['category', 'location', 'approvedContent', 'pendingContent'])
            ->orderByDesc('id')
            ->paginate(20);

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

    public function store(Request $request): JsonResponse
    {
        // The category decides the rest of the form, so it is read and checked
        // first: a missing one is a validation error, not a 404.
        $chosen = $request->validate([
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->where('is_hidden', false)],
        ]);

        $category = Category::query()->findOrFail($chosen['category_id']);

        $data = $request->validate($this->validator->rules($category, $this->limits()));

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

        $data = $request->validate($this->validator->rules($category, $this->limits()));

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
     * Until packages carry their own slots (Epic 4), an ad's media limits are the
     * platform defaults.
     */
    private function limits(): MediaLimits
    {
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
