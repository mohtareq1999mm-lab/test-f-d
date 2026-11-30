<?php

namespace App\Modules\Core\Domain\Enums;

enum VerificationPurpose: string
{
    case EmailVerification = 'email_verification';
    case PasswordReset = 'password_reset';
}
