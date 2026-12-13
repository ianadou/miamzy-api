<?php

namespace App\Queries;

use App\Enums\Role;
use App\Models\User;

final class ShowUserProfile
{
    public function handle(int $userId, User $viewer): User
    {
        return User::query()
            ->when($viewer->role !== Role::Admin, fn ($query) => $query->whereKey($viewer->id))
            ->findOrFail($userId, ['id', 'name', 'role', 'created_at']);
    }
}
