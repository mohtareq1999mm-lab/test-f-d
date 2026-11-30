<?php

namespace App\Modules\Content\Actions;

use App\Modules\Content\Models\Page;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * @param  array<string, mixed>  $data
 */
class CreatePage
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly WriteVersion $writeVersion,
    ) {}

    public function execute(array $data, User $admin): Page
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

            $this->writeVersion->execute($page, $admin);

            $this->audit->record('page.created', $page, [], [
                'slug' => $page->slug,
                'type' => $page->type,
                'version' => $page->current_version,
            ], $admin);

            return $page->refresh();
        });
    }
}
