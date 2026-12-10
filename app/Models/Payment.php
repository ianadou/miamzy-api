<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['order_id', 'amount_cents', 'currency', 'method', 'status'])]
final class Payment extends Model
{
    protected $casts = [
        'method' => PaymentMethod::class,
        'status' => PaymentStatus::class,
    ];
}
