<?php

namespace App\Http\Attributes;

use Attribute;
use Illuminate\Routing\Route;
use ReflectionClass;

#[Attribute(Attribute::TARGET_CLASS)]
final class PublicEndpoint
{
    public static function covers(?Route $route): bool
    {
        $controller = $route?->getControllerClass();

        return $controller !== null && class_exists($controller) && (new ReflectionClass($controller))->getAttributes(self::class) !== [];
    }
}
