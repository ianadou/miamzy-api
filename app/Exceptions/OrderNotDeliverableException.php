<?php

namespace App\Exceptions;

use RuntimeException;

final class OrderNotDeliverableException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Seule une commande payée peut être marquée livrée.');
    }
}
