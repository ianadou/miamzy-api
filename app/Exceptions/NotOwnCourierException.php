<?php

namespace App\Exceptions;

use RuntimeException;

final class NotOwnCourierException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Un livreur ne peut envoyer que sa propre position.');
    }
}
