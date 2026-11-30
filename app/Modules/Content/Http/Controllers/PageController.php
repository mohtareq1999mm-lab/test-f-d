<?php

namespace App\Modules\Content\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Content\Http\Resources\PageResource;
use App\Modules\Content\Services\PageService;
use Illuminate\Http\JsonResponse;

/**
 * A published page, by its readable address. An unpublished page does not
 * exist for a visitor.
 */
class PageController extends Controller
{
    public function __construct(private readonly PageService $pages) {}

    public function show(string $slug): JsonResponse
    {
        $page = $this->pages->findPublishedBySlug($slug);

        return response()->json(['data' => new PageResource($page)]);
    }
}
