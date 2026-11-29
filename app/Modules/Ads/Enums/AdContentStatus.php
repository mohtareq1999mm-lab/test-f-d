<?php

namespace App\Modules\Ads\Enums;

enum AdContentStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
}
