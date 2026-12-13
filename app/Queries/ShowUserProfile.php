<?php

namespace App\Queries;

use App\Models\User;

final class ShowUserProfile
{
    public function handle(int $userId): User
    {
        return User::query()->findOrFail($userId, ['id', 'name', 'role', 'created_at']);
    }
}
