# Étape 7 : les tests

Trois de ces protections existaient déjà au TP 1 (prix pris en base, quantité minimale, statut absent du corps) : les tests passaient dès leur écriture. Ils ont donc été vérifiés par sabotage : corps copié dans le modèle (`forceFill(request()->all())`), prix lu dans le corps, minimum de quantité retiré, statut libre ; chaque sabotage fait passer un test au rouge.

## Tests des champs autorisés

```console
$ docker compose exec -T app php artisan test --filter MassAssignmentTest --colors=never

   PASS  Tests\Feature\MassAssignmentTest
  ✓ updates name when user edits own profile                             0.91s  
  ✓ keeps client role when profile update sends admin role               0.07s  
  ✓ returns not found problem when user edits profile of another user    0.07s  
  ✓ returns validation problem when profile update has no name           0.05s  
  ✓ returns validation problem when quantity is negative                 0.06s  
  ✓ ignores prices and status when client sends them with order          0.09s  
  ✓ returns validation problem when order status is unknown              0.07s  

  Tests:    7 passed (27 assertions)
  Duration: 1.52s
```

## Suite complète

```console
$ docker compose exec -T app php artisan test --colors=never | tail -3
  Tests:    167 passed (527 assertions)
  Duration: 13.13s
```

