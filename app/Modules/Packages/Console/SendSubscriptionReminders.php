<?php

namespace App\Modules\Packages\Console;

use App\Modules\Packages\Services\ReminderService;
use Illuminate\Console\Command;

/**
 * Sends the week-left, day-left and ended reminders. Safe to run twice: the
 * reminder table decides what already went out.
 */
class SendSubscriptionReminders extends Command
{
    protected $signature = 'subscriptions:remind';

    protected $description = 'Send the package reminders that are due today';

    public function handle(ReminderService $reminders): int
    {
        $count = $reminders->sendDue();

        $this->info("Sent {$count} reminder(s).");

        return self::SUCCESS;
    }
}
