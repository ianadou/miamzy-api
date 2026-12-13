<?php

namespace App\Actions;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use SensitiveParameter;

final class RegisterUser
{
    public function handle(string $name, string $email, #[SensitiveParameter] string $password): User
    {
        $user = new User;
        $user->name = $name;
        $user->email = $email;
        $user->password = Hash::make($password);
        $user->role = Role::Client;
        $user->save();

        return $user;
    }
}
