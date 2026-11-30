<?php

namespace App\Modules\Content\Actions;

use App\Modules\Content\Models\Page;
use App\Modules\Content\Models\PageVersion;
use App\Modules\Core\Models\User;

class WriteVersion
{
    public function execute(Page $page, ?User $admin = null): PageVersion
    {
        return PageVersion::query()->updateOrCreate(
            ['page_id' => $page->getKey(), 'version' => $page->current_version],
            ['title' => $page->title, 'body' => $page->body, 'created_by' => $admin?->getKey()],
        );
    }
}
