<?php

namespace App\Http\Attributes;

use Attribute;
use Illuminate\Routing\Route;

#[Attribute(Attribute::TARGET_CLASS)]
final class AllowPartners
{
    public static function on(?Route $route): bool
    {
        return ControllerAttributes::find($route, self::class) !== null;
    }
}
