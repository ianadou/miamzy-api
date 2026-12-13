<?php

namespace App\Actions;

use App\Auth\IssuedToken;
use App\Auth\LoginAttempts;
use App\Auth\UserTokens;
use App\Exceptions\InvalidCredentialsException;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use SensitiveParameter;

final class LogIn
{
    private const string UNKNOWN_ACCOUNT_HASH = '$2y$12$iYiqnoLTIz7ne8/Vdcp/dOjsq4ocyl6E2yC9SgGb.E17V/YbyL8ke';

    public function __construct(private readonly UserTokens $userTokens, private readonly LoginAttempts $attempts) {}

    public function handle(string $email, #[SensitiveParameter] string $password, string $ip): IssuedToken
    {
        $attempt = $this->attempts->reserve($email, $ip);
        $user = User::query()->where('email', mb_strtolower($email))->first();
        $passwordMatches = Hash::check($password, $user->password ?? self::UNKNOWN_ACCOUNT_HASH);

        if ($user === null || ! $passwordMatches) {
            $this->attempts->recordFailure($email, $ip, $attempt);

            throw new InvalidCredentialsException;
        }

        $this->attempts->clear($email);

        return $this->userTokens->issue($user);
    }
}
