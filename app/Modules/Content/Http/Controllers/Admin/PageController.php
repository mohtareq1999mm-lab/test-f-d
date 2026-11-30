<?php

namespace App\Modules\Content\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Content\Http\Requests\Admin\PagePublishRequest;
use App\Modules\Content\Http\Requests\Admin\PageStoreRequest;
use App\Modules\Content\Http\Requests\Admin\PageUpdateRequest;
use App\Modules\Content\Http\Resources\PageResource;
use App\Modules\Content\Models\Page;
use App\Modules\Content\Services\PageService;
use Illuminate\Http\JsonResponse;

/**
 * The Admin writes the pages himself. Terms and Privacy keep a version for
 * every published change, so a registration records what the person accepted.
 */
class PageController extends Controller
{
    public function __construct(private readonly PageService $pages) {}

    public function index(): JsonResponse
    {
        return response()->json([
            'data' => PageResource::collection(Page::query()->orderBy('slug')->get()),
        ]);
    }

    public function store(PageStoreRequest $request): JsonResponse
    {
        $data = $request->validated();

        $page = $this->pages->create($data, $request->user());

        return response()->json(['data' => new PageResource($page)], 201);
    }

    public function update(PageUpdateRequest $request, Page $page): JsonResponse
    {
        $data = $request->validated();

        $updated = $this->pages->update($page, $data, $request->user());

        return response()->json(['data' => new PageResource($updated)]);
    }

    public function publish(PagePublishRequest $request, Page $page): JsonResponse
    {
        $data = $request->validated();

        $updated = $this->pages->publish($page, (bool) $data['is_published'], $request->user());

        return response()->json([
            'data' => new PageResource($updated),
            'message' => $data['is_published'] ? __('admin.page_published') : __('admin.page_unpublished'),
        ]);
    }
}
