<?php

namespace App\Modules\Accounts\Domain\Enums;

/**
 * How far a run that hands the free package to every registered user got.
 */
enum GrantStatus: string
{
    case Queued = 'queued';
    case Running = 'running';
    case Completed = 'completed';

    /** A run the Admin abandoned with a forced new one; its chunks stop. */
    case Abandoned = 'abandoned';
}
