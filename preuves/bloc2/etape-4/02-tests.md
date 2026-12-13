# Étape 4 : les tests

Vérifiés par sabotage : en retirant le filtre de `ListOrders`, `ShowOrder`, `PayOrder` ou `ShowUserProfile`, ou le propriétaire de la clé d'idempotence, au moins un test passe au rouge à chaque fois.

## Tests de propriété

```console
$ docker compose exec -T app php artisan test --filter OwnershipTest --colors=never

   PASS  Tests\Feature\OwnershipTest
  ✓ lists only own orders when other clients have orders                 0.50s  
  ✓ returns same not found problem when client reads order of another c… 0.05s  
  ✓ returns not found problem without paying when client pays order of…  0.04s  
  ✓ returns not found problem when client reads profile of another user  0.03s  
  ✓ returns own profile when client reads it                             0.03s  
  ✓ assigns order to signed in client when body names another user       0.05s  
  ✓ does not replay payment of another client when idempotency key is r… 0.05s  
  ✓ returns any order and profile when admin reads them                  0.04s  

  Tests:    8 passed (23 assertions)
  Duration: 0.94s
```

## Suite complète

```console
$ docker compose exec -T app php artisan test --colors=never | tail -3
  Tests:    134 passed (399 assertions)
  Duration: 11.39s
```

