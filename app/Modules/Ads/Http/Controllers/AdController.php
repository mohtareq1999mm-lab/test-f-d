<?php

namespace App\Modules\Ads\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Ads\Http\Resources\AdResource;
use App\Modules\Ads\Models\Ad;
use App\Modules\Analytics\Services\AdVisitService;
use App\Modules\Core\Models\User;
use App\Modules\Search\Services\AdSearchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * What a visitor sees: only ads that are live and not expired, and only the
 * approved version of each. No account is needed to browse.
 */
class AdController extends Controller
{
    public function __construct(
        private readonly AdSearchService $search,
        private readonly AdVisitService $visits,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'location_id' => ['nullable', 'integer', 'exists:locations,id'],
            'filters' => ['nullable', 'array'],
            'sort' => ['nullable', 'string', 'in:'.implode(',', AdSearchService::SORTS)],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $ads = $this->search->paginate($data);

        return response()->json([
            'data' => AdResource::collection($ads->items()),
            'meta' => [
                'current_page' => $ads->currentPage(),
                'last_page' => $ads->lastPage(),
                'per_page' => $ads->perPage(),
                'total' => $ads->total(),
            ],
        ]);
    }

    /**
     * The readable address. A wrong or old slug still lands on the ad: the id in
     * front of it is the identity, and the rest is the title the buyer reads.
     */
    public function show(Request $request, string $address)
    {
        $id = (int) strtok($address, '-');

        $ad = Ad::query()
            ->visible()
            ->with(['category', 'location', 'approvedContent'])
            ->findOrFail($id);

        if ($address !== $ad->address()) {
            return redirect('/api/v1/ads/'.$ad->address(), 301);
        }

        // The visit is counted on the real page, not on the redirect, and the
        // visit service drops the owner and known bots.
        $this->visits->record(
            $ad,
            $this->optionalUser($request),
            $request->header('X-Visitor-Token') ?: $request->query('visitor_token'),
            $request->userAgent(),
        );

        return response()->json(['data' => new AdResource($ad)]);
    }

    /**
     * The page is public: a broken or expired token is simply an anonymous
     * visitor, not a failed request.
     */
    private function optionalUser(Request $request): ?User
    {
        $token = $request->bearerToken();

        if ($token === null || $token === '') {
            return null;
        }

        try {
            $guard = auth('api');
            $guard->forgetUser();

            return $guard->setToken($token)->user();
        } catch (\Throwable) {
            return null;
        }
    }
}
