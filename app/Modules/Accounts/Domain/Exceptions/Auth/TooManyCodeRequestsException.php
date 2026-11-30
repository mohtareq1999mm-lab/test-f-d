<?php

namespace App\Modules\Accounts\Domain\Exceptions\Auth;

class TooManyCodeRequestsException extends VerificationException
{
    public function __construct()
    {
        parent::__construct('auth.code_rate_limited', 429);
    }
}
