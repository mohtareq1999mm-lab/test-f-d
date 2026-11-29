<?php

namespace App\Modules\Placement\Console;

use App\Modules\Placement\Services\CategoryQueue;
use Illuminate\Console\Command;

/**
 * Moves the head of each category queue to the end when its hours are up, so
 * the next paid ad gets its turn at the top.
 */
class RotateCategoryQueue extends Command
{
    protected $signature = 'queue:rotate';

    protected $description = 'Rotate the category queues whose first place has run out';

    public function handle(CategoryQueue $queue): int
    {
        $rotated = $queue->rotate();

        $this->info("Rotated {$rotated} category queues.");

        return self::SUCCESS;
    }
}
