<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Seo\Sitemap;
use Illuminate\Http\JsonResponse;

/**
 * The addresses a search engine may crawl: live ads and visible categories,
 * built once a day.
 */
class SitemapController extends Controller
{
    public function __construct(private readonly Sitemap $sitemap) {}

    public function index(): JsonResponse
    {
        return response()->json([
            'data' => $this->sitemap->urls(),
            'generated_at' => now()->toIso8601String(),
        ]);
    }
}
