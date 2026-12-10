<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

final class UserSeeder extends Seeder
{
    private const string OLDEST_MEMBER_SINCE = '-2 years';

    private const string NEWEST_MEMBER_SINCE = '-6 months';

    public function run(): void
    {
        $password = Hash::make(fake()->password());

        $users = collect()->times(config()->integer('miamzy.seed.users'), function () use ($password) {
            $createdAt = fake()->dateTimeBetween(self::OLDEST_MEMBER_SINCE, self::NEWEST_MEMBER_SINCE);

            return [
                'name' => fake()->name(),
                'email' => fake()->unique()->safeEmail(),
                'phone' => fake()->e164PhoneNumber(),
                'password' => $password,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ];
        });

        User::query()->insert($users->all());
    }
}
