<?php

namespace App\Modules\Content\Actions;

use App\Modules\Content\Models\Page;
use App\Modules\Content\Models\PageVersion;
use App\Modules\Content\Repositories\Contracts\PageRepository;
use App\Modules\Core\Models\User;

class WriteVersion
{
    public function __construct(private readonly PageRepository $pages) {}

    public function execute(Page $page, ?User $admin = null): PageVersion
    {
        return $this->pages->saveVersion($page, [
            'title' => $page->title,
            'body' => $page->body,
            'created_by' => $admin?->getKey(),
        ]);
    }
}
