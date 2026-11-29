<?php

namespace App\Modules\Packages\Console;

use App\Modules\Packages\Services\SubscriptionService;
use Illuminate\Console\Command;

/**
 * Ends the subscriptions whose period is over and stops every ad under them.
 * Safe to run twice: a subscription that already ended changes nothing.
 */
class ExpireSubscriptions extends Command
{
    protected $signature = 'subscriptions:expire';

    protected $description = 'End subscriptions whose period ended and stop their ads';

    public function handle(SubscriptionService $subscriptions): int
    {
        $count = $subscriptions->expireDue();

        $this->info("Ended {$count} subscription(s).");

        return self::SUCCESS;
    }
}
