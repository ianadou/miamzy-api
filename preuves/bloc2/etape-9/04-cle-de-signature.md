# Étape 9 : une clé de signature d'au moins 32 caractères

`docker/secrets.sh` tire `JWT_SECRET` au hasard : 32 octets aléatoires (`random_bytes`), écrits en 64 caractères hexadécimaux. Une clé plus courte, par exemple écrite à la main, est refusée au démarrage de la signature comme de la vérification.

## Le refus dans le code

```console
$ grep -n "MIN_SECRET_LENGTH\|strlen\|RuntimeException" app/Auth/JsonWebTokens.php
9:use RuntimeException;
16:    private const int MIN_SECRET_LENGTH = 32;
62:        if (strlen($secret) < self::MIN_SECRET_LENGTH) {
63:            throw new RuntimeException('JWT_SECRET doit contenir au moins '.self::MIN_SECRET_LENGTH.' caractères.');
```

## Les tests qui le vérifient

```console
$ docker compose exec -T app php artisan test --filter 'shorter_than_thirty_two|SecretsTest' --colors=never

   PASS  Tests\Unit\SecretsTest
  ✓ leaves secret empty when example environment is committed with data set "clé laravel"
  ✓ leaves secret empty when example environment is committed with data set "clé de signature des jetons"
  ✓ leaves secret empty when example environment is committed with data set "mot de passe des comptes de démo"
  ✓ leaves secret empty when example environment is committed with data set "mot de passe de la base"
  ✓ ignores real environment file when committing
  ✓ gives database password only through generated file when compose starts postgres

   PASS  Tests\Feature\AuthenticationTest
  ✓ refuses to sign token when secret is shorter than thirty two charac… 0.28s  

  Tests:    7 passed (18 assertions)
  Duration: 0.37s
```

