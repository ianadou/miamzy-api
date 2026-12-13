<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Courier;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

final class DemoAccountSeeder extends Seeder
{
    private const array ACCOUNTS = [
        ['name' => 'Alice Martin', 'email' => 'client1@miamzy.example', 'role' => Role::Client],
        ['name' => 'Bastien Leroy', 'email' => 'client2@miamzy.example', 'role' => Role::Client],
        ['name' => 'Chloé Garnier', 'email' => 'livreur1@miamzy.example', 'role' => Role::Courier],
        ['name' => 'Driss Benali', 'email' => 'livreur2@miamzy.example', 'role' => Role::Courier],
        ['name' => 'Emma Admin', 'email' => 'admin@miamzy.example', 'role' => Role::Admin],
    ];

    private const int MIN_PASSWORD_LENGTH = 12;

    public function run(): void
    {
        $password = $this->demoPassword();
        $now = now();

        User::query()->upsert(
            array_map(fn (array $account) => [
                ...$account,
                'role' => $account['role']->value,
                'password' => Hash::make($password),
                'created_at' => $now,
                'updated_at' => $now,
            ], self::ACCOUNTS),
            ['email'],
            ['name', 'role', 'password', 'updated_at'],
        );

        $this->linkCouriers();
    }

    private function demoPassword(): string
    {
        $password = config()->string('miamzy.demo_password', '');

        if (mb_strlen($password) < self::MIN_PASSWORD_LENGTH) {
            throw new RuntimeException('MIAMZY_DEMO_PASSWORD doit contenir au moins '.self::MIN_PASSWORD_LENGTH.' caractères.');
        }

        return $password;
    }

    private function linkCouriers(): void
    {
        $courierAccounts = User::query()
            ->whereIn('email', array_column(self::ACCOUNTS, 'email'))
            ->where('role', Role::Courier)
            ->orderBy('email')
            ->get(['id', 'name']);
        $courierIds = Courier::query()->orderBy('id')->limit($courierAccounts->count())->pluck('id')->all();

        foreach ($courierAccounts->values() as $index => $account) {
            Courier::query()->whereKey($courierIds[$index] ?? null)->update(['user_id' => $account->id, 'name' => Str::before($account->name, ' ')]);
        }
    }
}
