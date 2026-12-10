<?php

namespace App\Exceptions;

use RuntimeException;

final class OrderAlreadyPaidException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Cette commande est déjà payée.');
    }
}
