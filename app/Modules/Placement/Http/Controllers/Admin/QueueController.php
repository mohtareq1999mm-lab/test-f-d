<?php

namespace App\Modules\Placement\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Ads\Models\Ad;
use App\Modules\Catalog\Models\Category;
use App\Modules\Placement\Http\Requests\Admin\QueuePinRequest;
use App\Modules\Placement\Http\Requests\Admin\QueueUpdateRequest;
use App\Modules\Placement\Http\Resources\QueueEntryResource;
use App\Modules\Placement\Models\AdQueueEntry;
use App\Modules\Placement\Services\CategoryQueue;
use Illuminate\Http\JsonResponse;

/**
 * The Admin's control of a category's paid queue: what is in it, in which order,
 * how long each ad holds the first place, and which ads stay pinned above it.
 */
class QueueController extends Controller
{
    public function __construct(private readonly CategoryQueue $queue) {}

    public function index(Category $category): JsonResponse
    {
        return response()->json([
            'data' => QueueEntryResource::collection($this->queue->entriesFor($category->getKey())),
            'meta' => ['category_id' => $category->getKey()],
        ]);
    }

    public function update(QueueUpdateRequest $request, AdQueueEntry $entry): JsonResponse
    {
        $data = $request->validated();

        if (array_key_exists('position', $data)) {
            $entry = $this->queue->move($entry, (int) $data['position']);
        }

        if (array_key_exists('hold_hours', $data)) {
            $entry = $this->queue->setHoldHours($entry, (int) $data['hold_hours']);
        }

        return response()->json([
            'data' => new QueueEntryResource($entry->load('ad.approvedContent')),
            'message' => __('admin.queue_updated'),
        ]);
    }

    public function pin(QueuePinRequest $request, Ad $ad): JsonResponse
    {
        $data = $request->validated();

        $pinned = $this->queue->pin($ad, (bool) $data['pinned'], $request->user());

        return response()->json([
            'data' => ['id' => $pinned->getKey(), 'is_pinned' => (bool) $pinned->is_pinned],
            'message' => __('admin.queue_pin_updated'),
        ]);
    }
}
