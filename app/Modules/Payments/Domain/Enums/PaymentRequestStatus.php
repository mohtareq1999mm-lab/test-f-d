<?php

namespace App\Modules\Payments\Domain\Enums;

/**
 * A request waits for the Admin and nothing else moves it: it never rejects
 * itself, so a payment sent on Friday is still there on Sunday.
 */
enum PaymentRequestStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function isPending(): bool
    {
        return $this === self::Pending;
    }
}
