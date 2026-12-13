<?php

namespace App\Http\Attributes;

use Illuminate\Routing\Route;
use ReflectionClass;

final class ControllerAttributes
{
    /**
     * @template T of object
     *
     * @param  class-string<T>  $attribute
     * @return T|null
     */
    public static function find(?Route $route, string $attribute): ?object
    {
        $controller = $route?->getControllerClass();

        if ($controller === null || ! class_exists($controller)) {
            return null;
        }

        $found = (new ReflectionClass($controller))->getAttributes($attribute)[0] ?? null;

        return $found?->newInstance();
    }
}
