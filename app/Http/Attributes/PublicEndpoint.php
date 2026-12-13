<?php

namespace App\Http\Attributes;

use Attribute;
use Illuminate\Routing\Route;

#[Attribute(Attribute::TARGET_CLASS)]
final class PublicEndpoint
{
    public static function covers(?Route $route): bool
    {
        return ControllerAttributes::find($route, self::class) !== null;
    }
}
