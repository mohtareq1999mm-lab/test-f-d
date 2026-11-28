<?php

namespace App\Console\Commands;

use App\Services\Ads\AdService;
use Illuminate\Console\Command;

/**
 * An ad deleted by its owner is kept for one month, then removed for good with
 * its versions, answers and media.
 */
class PurgeDeletedAds extends Command
{
    protected $signature = 'ads:purge';

    protected $description = 'Remove ads deleted more than a month ago, with their media';

    public function handle(AdService $ads): int
    {
        $count = $ads->purgeDeleted();

        $this->info("Purged {$count} ad(s).");

        return self::SUCCESS;
    }
}
