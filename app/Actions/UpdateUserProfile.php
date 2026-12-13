<?php

namespace App\Actions;

use App\Models\User;

final class UpdateUserProfile
{
    public function handle(int $userId, User $editor, string $name): User
    {
        $user = User::query()->whereKey($editor->id)->findOrFail($userId);
        $user->name = $name;
        $user->save();

        return $user;
    }
}
