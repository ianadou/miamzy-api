<?php

namespace App\Exceptions;

use RuntimeException;

final class AccountLockedException extends RuntimeException
{
    public function __construct(public readonly int $retryAfterSeconds)
    {
        parent::__construct(sprintf('Trop d\'échecs de connexion pour ce compte : réessayez dans %d secondes.', $retryAfterSeconds));
    }
}
