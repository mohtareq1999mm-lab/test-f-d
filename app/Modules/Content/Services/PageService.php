<?php

namespace App\Modules\Content\Services;

use App\Modules\Content\Models\Page;
use App\Modules\Content\Models\PageVersion;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * The pages the Admin writes. Terms and Privacy keep a version for every
 * published change, and a new registration records the version it accepted.
 */
class PageService
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $admin): Page
    {
        return DB::transaction(function () use ($data, $admin) {
            $page = Page::query()->create([
                'slug' => $data['slug'],
                'type' => $data['type'] ?? 'page',
                'title' => $data['title'],
                'body' => $data['body'],
                'is_published' => (bool) ($data['is_published'] ?? false),
                'current_version' => 1,
            ]);

            $this->writeVersion($page, $admin);

            $this->audit->record('page.created', $page, [], [
                'slug' => $page->slug,
                'type' => $page->type,
                'version' => $page->current_version,
            ], $admin);

            return $page->refresh();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Page $page, array $data, User $admin): Page
    {
        return DB::transaction(function () use ($page, $data, $admin) {
            $old = ['title' => $page->title, 'body' => $page->body, 'version' => $page->current_version];

            $page->fill(array_intersect_key($data, array_flip(['title', 'body'])));

            $changed = $page->isDirty(['title', 'body']);

            if ($changed && $page->isVersioned() && $page->is_published) {
                $page->current_version = $page->current_version + 1;
            }

            $page->save();

            if ($changed && $page->isVersioned()) {
                $this->writeVersion($page, $admin);
            }

            $this->audit->record('page.updated', $page, $old, [
                'version' => $page->current_version,
                'content_changed' => $changed,
            ], $admin);

            return $page->refresh();
        });
    }

    public function publish(Page $page, bool $published, User $admin): Page
    {
        $old = ['is_published' => $page->is_published];

        $page->forceFill(['is_published' => $published])->save();

        $this->audit->record($published ? 'page.published' : 'page.unpublished', $page, $old, [
            'is_published' => $published,
            'version' => $page->current_version,
        ], $admin);

        return $page->refresh();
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
        return PageVersion::query()->updateOrCreate(
            ['page_id' => $page->getKey(), 'version' => $page->current_version],
            ['title' => $page->title, 'body' => $page->body, 'created_by' => $admin?->getKey()],
        );
    }
}
