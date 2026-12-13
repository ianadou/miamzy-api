# Étape 5 : les tests

Vérifiés par sabotage : autoriser tout rôle (5 rouges), laisser passer une route sans attribut (1 rouge), laisser un livreur envoyer la position d'un autre (1 rouge), montrer toutes les commandes au livreur (2 rouges), autoriser une deuxième livraison (1 rouge).

## Tests des rôles

```console
$ docker compose exec -T app php artisan test --filter RoleAccessTest --colors=never

   PASS  Tests\Feature\RoleAccessTest
  ✓ lists orders of every client when admin calls admin route            0.69s  
  ✓ returns forbidden problem when client calls admin route              0.04s  
  ✓ returns forbidden problem when courier calls admin route             0.04s  
  ✓ returns unauthenticated problem when admin route is called without…  0.03s  
  ✓ marks order delivered when courier delivers paid order               0.06s  
  ✓ returns forbidden problem without change when client marks own orde… 0.05s  
  ✓ returns conflict problem when courier delivers order twice           0.06s  
  ✓ returns not found problem when courier delivers unpaid order         0.05s  
  ✓ returns validation problem when courier sends unknown status         0.05s  
  ✓ returns validation problem when courier moves order back to pending  0.06s  
  ✓ returns paid order but hides pending order when courier reads them   0.07s  
  ✓ returns forbidden problem when courier uses client routes            0.06s  
  ✓ returns forbidden problem when courier sends position of another co… 0.05s  
  ✓ returns forbidden problem when client sends courier position         0.04s  
  ✓ returns forbidden problem when route declares no role                0.03s  
  ✓ declares who may call when route is registered                       0.03s  

  Tests:    16 passed (36 assertions)
  Duration: 1.63s
```

## Suite complète

```console
$ docker compose exec -T app php artisan test --colors=never | tail -3
  Tests:    150 passed (435 assertions)
  Duration: 15.62s
```

