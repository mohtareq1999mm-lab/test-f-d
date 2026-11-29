<?php

namespace App\Modules\Reviews\Enums;

/**
 * A report is open until an admin either handles it or suspends the ad.
 */
enum ReportStatus: string
{
    case Open = 'open';
    case Handled = 'handled';
}
