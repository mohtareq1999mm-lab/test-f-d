<?php

namespace App\Modules\Ads\Domain\Enums;

enum AdContentStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
}
