<?php

namespace App\Modules\Content\Actions;

use App\Modules\Content\Models\Page;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * @param  array<string, mixed>  $data
 */
class UpdatePage
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly WriteVersion $writeVersion,
    ) {}

    public function execute(Page $page, array $data, User $admin): Page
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
                $this->writeVersion->execute($page, $admin);
            }

            $this->audit->record('page.updated', $page, $old, [
                'version' => $page->current_version,
                'content_changed' => $changed,
            ], $admin);

            return $page->refresh();
        });
    }
}
