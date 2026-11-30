<?php

namespace App\Modules\Accounts\Domain\Exceptions\Auth;

class ExpiredCodeException extends VerificationException
{
    public function __construct()
    {
        parent::__construct('auth.code_expired');
    }
}
