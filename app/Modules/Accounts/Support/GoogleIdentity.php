<?php

namespace App\Modules\Accounts\Support;

/**
 * The parts of a verified Google identity the platform keeps. Everything here
 * comes from a token Google itself signed and confirmed.
 */
final readonly class GoogleIdentity
{
    public function __construct(
        public string $subject,
        public string $email,
        public ?string $name,
    ) {}
}
