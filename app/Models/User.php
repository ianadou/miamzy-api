<?php

namespace App\Models;

use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

final class User extends Model implements AuthenticatableContract
{
    public const int MAX_NAME_LENGTH = 100;

    use Authenticatable;

    /** @use HasFactory<UserFactory> */
    use HasFactory;

    protected $casts = [
        'role' => Role::class,
    ];
}
