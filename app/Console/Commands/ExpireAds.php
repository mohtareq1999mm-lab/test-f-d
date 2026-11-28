<?php

namespace App\Console\Commands;

use App\Services\Ads\AdService;
use Illuminate\Console\Command;

/**
 * Ads whose time ran out stop being live. Run on a schedule; the same check is
 * applied when an ad is read, so a late run never shows an expired ad.
 */
class ExpireAds extends Command
{
    protected $signature = 'ads:expire';

    protected $description = 'Move live ads whose duration ended to expired';

    public function handle(AdService $ads): int
    {
        $count = $ads->expireDue();

        $this->info("Expired {$count} ad(s).");

        return self::SUCCESS;
    }
}
