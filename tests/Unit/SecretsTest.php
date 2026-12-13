<?php

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

#[Group('attaque')]
final class SecretsTest extends TestCase
{
    /**
     * @return iterable<string, array{string}>
     */
    public static function secretNames(): iterable
    {
        yield 'clé Laravel' => ['APP_KEY'];
        yield 'clé de signature des jetons' => ['JWT_SECRET'];
        yield 'mot de passe des comptes de démo' => ['MIAMZY_DEMO_PASSWORD'];
        yield 'mot de passe de la base' => ['DB_PASSWORD'];
    }

    #[DataProvider('secretNames')]
    public function test_leaves_secret_empty_when_example_environment_is_committed(string $name): void
    {
        $example = $this->read('.env.example');

        $this->assertMatchesRegularExpression("/^{$name}=$/m", $example);
    }

    public function test_ignores_real_environment_file_when_committing(): void
    {
        $this->assertMatchesRegularExpression('/^\.env$/m', $this->read('.gitignore'));
        $this->assertMatchesRegularExpression('/^\*$/m', $this->read('docker/secrets/.gitignore'));
    }

    public function test_gives_database_password_only_through_generated_file_when_compose_starts_postgres(): void
    {
        $compose = $this->read('compose.yaml');

        $this->assertStringNotContainsString('POSTGRES_PASSWORD:', $compose);
        $this->assertStringNotContainsString('DB_PASSWORD', $compose);
        $this->assertStringContainsString('$(cat /run/miamzy-secrets/db_password)', $compose);
    }

    private function read(string $path): string
    {
        $contents = file_get_contents(dirname(__DIR__, 2).'/'.$path);
        $this->assertIsString($contents);

        return $contents;
    }
}
