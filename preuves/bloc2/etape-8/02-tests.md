# Étape 8 : les tests

Vérifiés par sabotage : en remettant le code du cas 7 (`whereRaw("name ilike '%".$term."%'")`), 4 tests passent au rouge ; sans échapper `%` et `_`, 1 test passe au rouge.

## Tests de la recherche

```console
$ docker compose exec -T app php artisan test --filter SearchRestaurantsTest --colors=never

   PASS  Tests\Feature\SearchRestaurantsTest
  ✓ returns matching restaurants whatever the case when query is part o… 0.39s  
  ✓ returns no restaurant when query is sql injection                    0.02s  
  ✓ returns no restaurant when query tries to close like pattern         0.02s  
  ✓ treats like wildcards as plain characters                            0.03s  
  ✓ binds query text as parameter                                        0.03s  
  ✓ serves search when request has no token                              0.02s  
  ✓ returns first restaurants by name when query is missing              0.03s  
  ✓ returns validation problem when query is too long                    0.02s  

  Tests:    8 passed (21 assertions)
  Duration: 0.67s
```

## Suite complète

```console
$ docker compose exec -T app php artisan test --colors=never | tail -3
  Tests:    176 passed (550 assertions)
  Duration: 12.06s
```

