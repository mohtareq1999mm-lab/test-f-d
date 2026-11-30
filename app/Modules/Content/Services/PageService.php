<?php

namespace App\Modules\Content\Services;

use App\Modules\Content\Actions\CreatePage;
use App\Modules\Content\Actions\PublishPage;
use App\Modules\Content\Actions\UpdatePage;
use App\Modules\Content\Actions\WriteVersion;
use App\Modules\Content\Models\Page;
use App\Modules\Content\Models\PageVersion;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\AuditLogger;

/**
 * The pages the Admin writes. Terms and Privacy keep a version for every
 * published change, and a new registration records the version it accepted.
 */
class PageService
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly PublishPage $publishPage,
        private readonly WriteVersion $writeVersion,
        private readonly CreatePage $createPage,
        private readonly UpdatePage $updatePage,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $admin): Page
    {
        return $this->createPage->execute($data, $admin);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Page $page, array $data, User $admin): Page
    {
        return $this->updatePage->execute($page, $data, $admin);
    }

    public function publish(Page $page, bool $published, User $admin): Page
    {
        return $this->publishPage->execute($page, $published, $admin);
    }

    /**
     * The version a new registration accepts: the published Terms page, or the
     * configured version while no page is published yet.
     */
    public function currentVersion(string $type): ?int
    {
        return Page::query()
            ->where('type', $type)
            ->where('is_published', true)
            ->latest('id')
            ->value('current_version');
    }

    private function writeVersion(Page $page, ?User $admin = null): PageVersion
    {
        return $this->writeVersion->execute($page, $admin);
    }
}
