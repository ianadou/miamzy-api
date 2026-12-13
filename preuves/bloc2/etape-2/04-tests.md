# Étape 2 : les tests

## Tests de la connexion et du jeton

```console
$ docker compose exec -T app php artisan test --filter AuthenticationTest --colors=never

   PASS  Tests\Feature\AuthenticationTest
  ✓ returns signed token valid fifteen minutes when credentials are val… 0.85s  
  ✓ puts no personal data in token when credentials are valid            0.10s  
  ✓ caps token lifetime at fifteen minutes when configured longer        0.10s  
  ✓ accepts email in any case when credentials are valid                 0.10s  
  ✓ returns invalid credentials problem when password is wrong           0.13s  
  ✓ returns same response when account is unknown or password is wrong   0.78s  
  ✓ returns validation problem when credentials are missing              0.03s  
  ✓ serves request when token is valid                                   0.05s  
  ✓ returns unauthenticated problem when token is missing with data set… 0.03s  
  ✓ returns unauthenticated problem when token is missing with data set… 0.03s  
  ✓ returns unauthenticated problem when token is missing with data set… 0.03s  
  ✓ returns unauthenticated problem when token is missing with data set… 0.04s  
  ✓ returns unauthenticated problem when token is missing with data set… 0.03s  
  ✓ returns unauthenticated problem when token is missing with data set… 0.03s  
  ✓ returns unauthenticated problem when token is missing with data set… 0.04s  
  ✓ returns invalid token problem when token is expired                  0.04s  
  ✓ serves request until last second when token is about to expire       0.06s  
  ✓ returns invalid token problem when account no longer exists          0.04s  
  ✓ returns invalid token problem when authorization is not a jwt        0.03s  
  ✓ identifies each request by its own token when tokens change          0.05s  
  ✓ refuses to sign token when secret is shorter than thirty two charac… 0.03s  

  Tests:    21 passed (82 assertions)
  Duration: 2.87s
```

## Suite complète, TP 1 compris

```console
$ docker compose exec -T app php artisan test --colors=never | tail -4

  Tests:    118 passed (358 assertions)
  Duration: 15.71s
```

