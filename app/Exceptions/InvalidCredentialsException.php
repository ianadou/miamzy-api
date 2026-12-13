<?php

namespace App\Exceptions;

use RuntimeException;

final class InvalidCredentialsException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('E-mail ou mot de passe incorrect.');
    }
}
