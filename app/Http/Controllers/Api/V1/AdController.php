<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\AdResource;
use App\Models\Ad;
use App\Models\Category;
use App\Models\Location;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * What a visitor sees: only ads that are live and not expired, and only the
 * approved version of each. No account is needed to browse.
 */
class AdController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'category_id' => ['sometimes', 'integer', 'exists:categories,id'],
            'location_id' => ['sometimes', 'integer', 'exists:locations,id'],
            'q' => ['sometimes', 'string', 'max:120'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:50'],
        ]);

        $query = Ad::query()
            ->visible()
            ->with(['category', 'location', 'approvedContent']);

        if (isset($data['category_id'])) {
            // A parent category shows its whole branch: the tree is open depth,
            // so a buyer filtering "cars" means every car under it.
            $category = Category::query()->findOrFail($data['category_id']);
            $query->whereIn('category_id', array_merge([$category->getKey()], $category->descendantIds()));
        }

        if (isset($data['location_id'])) {
            $location = Location::query()->findOrFail($data['location_id']);
            $query->whereIn('location_id', array_merge([$location->getKey()], $location->descendantIds()));
        }

        if (isset($data['q'])) {
            $term = '%'.$data['q'].'%';

            $query->whereHas('approvedContent', fn ($content) => $content
                ->where('title->ar', 'like', $term)
                ->orWhere('title->en', 'like', $term));
        }

        $ads = $query->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate($data['per_page'] ?? 20);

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
    public function show(string $address)
    {
        $id = (int) strtok($address, '-');

        $ad = Ad::query()
            ->visible()
            ->with(['category', 'location', 'approvedContent'])
            ->findOrFail($id);

        if ($address !== $ad->address()) {
            return redirect('/api/v1/ads/'.$ad->address(), 301);
        }

        return response()->json(['data' => new AdResource($ad)]);
    }
}
