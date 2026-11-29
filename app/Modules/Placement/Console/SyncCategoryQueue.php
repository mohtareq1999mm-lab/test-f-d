<?php

namespace App\Modules\Placement\Console;

use App\Modules\Placement\Services\CategoryQueue;
use Illuminate\Console\Command;

/**
 * Brings every category queue in line with the database: ads that stopped being
 * eligible leave, and eligible ads that are missing enter.
 */
class SyncCategoryQueue extends Command
{
    protected $signature = 'queue:sync';

    protected $description = 'Add eligible paid ads to their category queue and drop the ones that left';

    public function handle(CategoryQueue $queue): int
    {
        $result = $queue->sync();

        $this->info("Queue synced: {$result['added']} added, {$result['removed']} removed.");

        return self::SUCCESS;
    }
}
