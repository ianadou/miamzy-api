<?php

namespace App\Models;

use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

final class User extends Model
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    protected $casts = [
        'role' => Role::class,
    ];
}
