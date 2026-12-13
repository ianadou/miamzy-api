<?php

namespace App\Exceptions;

use RuntimeException;

final class RestaurantNotCoveredException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct("Ce jeton partenaire ne donne accès qu'aux commandes de son restaurant.");
    }
}
