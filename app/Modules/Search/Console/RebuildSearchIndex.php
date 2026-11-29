<?php

namespace App\Modules\Search\Console;

use App\Modules\Search\Services\AdIndex;
use Illuminate\Console\Command;

/**
 * Rebuilds the search index from the database. Safe to run at any time: the
 * index is a copy, the database is the record.
 */
class RebuildSearchIndex extends Command
{
    protected $signature = 'search:rebuild {--chunk=200 : Ads read per batch}';

    protected $description = 'Rebuild the ads search index from the database';

    public function handle(AdIndex $index): int
    {
        $chunk = max(1, (int) $this->option('chunk'));
        $count = $index->rebuild($chunk);

        $this->info("Indexed {$count} live ads.");

        return self::SUCCESS;
    }
}
