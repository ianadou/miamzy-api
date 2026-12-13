<?php

namespace Tests;

use App\Auth\PartnerTokens;
use App\Auth\UserTokens;
use App\Models\Courier;
use App\Models\PartnerToken;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Str;
use Osteel\OpenApi\Testing\ValidatorBuilder;
use Osteel\OpenApi\Testing\ValidatorInterface;
use Symfony\Component\HttpFoundation\Response;

abstract class TestCase extends BaseTestCase
{
    private static ?ValidatorInterface $contract = null;

    protected function setUp(): void
    {
        parent::setUp();

        config(['miamzy.demo_password' => Str::random(24), 'miamzy.jwt.secret' => Str::random(64)]);
    }

    protected function signInAsCourier(?Courier $courier = null): Courier
    {
        $account = User::factory()->courier()->create();
        $courier ??= Courier::factory()->create();
        $courier->forceFill(['user_id' => $account->id])->save();
        $this->signIn($account);

        return $courier;
    }

    protected function signInAsPartner(Restaurant $restaurant): PartnerToken
    {
        $issued = app(PartnerTokens::class)->issue('Partenaire de test', $restaurant->id);
        $this->withToken($issued->token);

        return $issued->partnerToken;
    }

    protected function signIn(?User $user = null): User
    {
        $user ??= User::factory()->create();
        $this->withToken(app(UserTokens::class)->issue($user)->token);

        return $user;
    }

    /**
     * @return array<string, string>
     */
    protected function authorizationServerVariables(): array
    {
        return $this->transformHeadersToServerVars($this->defaultHeaders);
    }

    protected function assertMatchesContract(Response $response, string $method, string $path): void
    {
        self::$contract ??= ValidatorBuilder::fromYamlFile(base_path('openapi.yaml'))->getValidator();

        $this->assertTrue(self::$contract->validate($response, $path, $method));
    }
}
