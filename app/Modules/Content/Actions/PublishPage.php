<?php

namespace App\Modules\Content\Actions;

use App\Modules\Content\Models\Page;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\AuditLogger;

class PublishPage
{
    public function __construct(
        private readonly AuditLogger $audit,
    ) {}

    public function execute(Page $page, bool $published, User $admin): Page
    {
        $old = ['is_published' => $page->is_published];

        $page->forceFill(['is_published' => $published])->save();

        $this->audit->record($published ? 'page.published' : 'page.unpublished', $page, $old, [
            'is_published' => $published,
            'version' => $page->current_version,
        ], $admin);

        return $page->refresh();
    }
}
