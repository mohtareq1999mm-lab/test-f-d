<?php

namespace App\Modules\Accounts\Domain\Exceptions\Auth;

class InvalidCodeException extends VerificationException
{
    public function __construct()
    {
        parent::__construct('auth.invalid_code');
    }
}
