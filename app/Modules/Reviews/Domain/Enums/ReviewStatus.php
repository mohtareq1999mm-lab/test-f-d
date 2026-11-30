<?php

namespace App\Modules\Reviews\Domain\Enums;

/**
 * A review waits for a moderator before it counts, so one angry visitor cannot
 * move an ad's rating before a person has read the words.
 */
enum ReviewStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
}
