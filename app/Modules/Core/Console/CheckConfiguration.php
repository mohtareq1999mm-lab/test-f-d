<?php

namespace App\Modules\Core\Console;

use App\Modules\Core\Support\CriticalSettings;
use Illuminate\Console\Command;

/**
 * The same check the app runs at startup, available to a deployment script
 * before it swaps the release in.
 */
class CheckConfiguration extends Command
{
    protected $signature = 'app:check-config';

    protected $description = 'Verify the critical settings are present';

    public function handle(CriticalSettings $settings): int
    {
        $missing = $settings->missing();

        if ($missing !== []) {
            $this->error('Missing settings: '.implode(', ', $missing));

            return self::FAILURE;
        }

        $this->info('Configuration OK.');

        return self::SUCCESS;
    }
}
