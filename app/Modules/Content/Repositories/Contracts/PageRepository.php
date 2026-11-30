<?php

namespace App\Modules\Content\Repositories\Contracts;

use App\Modules\Content\Models\Page;
use App\Modules\Content\Models\PageVersion;
use Illuminate\Database\Eloquent\Collection;

/**
 * Where pages and their versions are read and written.
 */
interface PageRepository
{
    /**
     * @return Collection<int, Page>
     */
    public function allBySlug(): Collection;

    public function findPublishedBySlug(string $slug): Page;

    public function currentVersion(string $type): ?int;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Page;

    /**
     * @param  array<string, mixed>  $values
     */
    public function saveVersion(Page $page, array $values): PageVersion;
}
