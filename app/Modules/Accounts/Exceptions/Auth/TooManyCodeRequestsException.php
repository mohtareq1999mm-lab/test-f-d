<?php

namespace App\Modules\Accounts\Exceptions\Auth;

class TooManyCodeRequestsException extends VerificationException
{
    public function __construct()
    {
        parent::__construct('auth.code_rate_limited', 429);
    }
}
