<?php

namespace App\Models;

use Illuminate\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'restaurant_id', 'token_hash'])]
final class PartnerToken extends Model implements AuthenticatableContract
{
    use Authenticatable;

    public const string SCOPE = 'orders:read';

    protected $casts = [
        'revoked_at' => 'datetime',
    ];

    protected $hidden = ['token_hash'];
}
