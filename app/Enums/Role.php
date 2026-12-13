<?php

namespace App\Enums;

enum Role: string
{
    case Client = 'client';
    case Courier = 'courier';
    case Admin = 'admin';
}
