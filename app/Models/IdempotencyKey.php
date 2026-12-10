<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['key', 'fingerprint', 'response_status', 'response_content_type', 'response_body'])]
final class IdempotencyKey extends Model {}
