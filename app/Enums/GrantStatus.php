<?php

namespace App\Enums;

/**
 * How far a run that hands the free package to every registered user got.
 */
enum GrantStatus: string
{
    case Queued = 'queued';
    case Running = 'running';
    case Completed = 'completed';
}
