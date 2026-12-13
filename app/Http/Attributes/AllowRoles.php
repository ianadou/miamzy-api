<?php

namespace App\Http\Attributes;

use App\Enums\Role;
use Attribute;
use Illuminate\Routing\Route;

#[Attribute(Attribute::TARGET_CLASS)]
final class AllowRoles
{
    /**
     * @var list<Role>
     */
    public readonly array $roles;

    public function __construct(Role ...$roles)
    {
        $this->roles = array_values($roles);
    }

    public static function on(?Route $route): ?self
    {
        return ControllerAttributes::find($route, self::class);
    }

    public function permits(Role $role): bool
    {
        return in_array($role, $this->roles, true);
    }
}
