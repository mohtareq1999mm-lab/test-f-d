<?php

namespace App\Modules\Content\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Content\Http\Resources\PageResource;
use App\Modules\Content\Models\Page;
use App\Modules\Content\Services\PageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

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

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'slug' => ['required', 'string', 'max:120', 'alpha_dash', Rule::unique('pages', 'slug')],
            'type' => ['sometimes', Rule::in(Page::TYPES)],
            'title' => ['required', 'array'],
            'title.ar' => ['required', 'string', 'max:160'],
            'title.en' => ['nullable', 'string', 'max:160'],
            'body' => ['required', 'array'],
            'body.ar' => ['required', 'string'],
            'body.en' => ['nullable', 'string'],
            'is_published' => ['sometimes', 'boolean'],
        ]);

        $page = $this->pages->create($data, $request->user());

        return response()->json(['data' => new PageResource($page)], 201);
    }

    public function update(Request $request, Page $page): JsonResponse
    {
        $data = $request->validate([
            'title' => ['sometimes', 'array'],
            'title.ar' => ['required_with:title', 'string', 'max:160'],
            'title.en' => ['nullable', 'string', 'max:160'],
            'body' => ['sometimes', 'array'],
            'body.ar' => ['required_with:body', 'string'],
            'body.en' => ['nullable', 'string'],
        ]);

        $updated = $this->pages->update($page, $data, $request->user());

        return response()->json(['data' => new PageResource($updated)]);
    }

    public function publish(Request $request, Page $page): JsonResponse
    {
        $data = $request->validate(['is_published' => ['required', 'boolean']]);

        $updated = $this->pages->publish($page, (bool) $data['is_published'], $request->user());

        return response()->json([
            'data' => new PageResource($updated),
            'message' => $data['is_published'] ? __('admin.page_published') : __('admin.page_unpublished'),
        ]);
    }
}
