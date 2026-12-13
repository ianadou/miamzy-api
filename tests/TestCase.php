<?php

namespace Tests;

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

        config(['miamzy.demo_password' => Str::random(24)]);
    }

    protected function assertMatchesContract(Response $response, string $method, string $path): void
    {
        self::$contract ??= ValidatorBuilder::fromYamlFile(base_path('openapi.yaml'))->getValidator();

        $this->assertTrue(self::$contract->validate($response, $path, $method));
    }
}
