# Étape 10 : les tests

Vérifiés par sabotage : partenaire autorisé sur tous les restaurants (1 rouge), révocation ignorée (1 rouge), jeton partenaire accepté sur toutes les routes (1 rouge), jeton stocké en clair (5 rouges).

## Tests du jeton partenaire

```console
$ docker compose exec -T app php artisan test --filter PartnerTokenTest --colors=never

   PASS  Tests\Feature\PartnerTokenTest
  ✓ returns token once and stores only its hash when admin creates part… 0.39s  
  ✓ lists orders of its restaurant only when partner reads them          0.04s  
  ✓ returns forbidden problem when partner reads orders of another rest… 0.03s  
  ✓ returns forbidden problem when partner creates or pays order         0.03s  
  ✓ returns unauthenticated problem without affecting other partner whe… 0.03s  
  ✓ returns unauthenticated problem when partner token is made up        0.02s  
  ✓ returns forbidden problem when client reads restaurant orders or ma… 0.03s  
  ✓ returns validation problem when partner token names unknown restaur… 0.02s  
  ✓ returns not found problem when admin revokes unknown partner token   0.03s  

  Tests:    9 passed (34 assertions)
  Duration: 0.72s
```

## Suite complète

```console
$ docker compose exec -T app php artisan test --colors=never | tail -3
  Tests:    191 passed (600 assertions)
  Duration: 12.81s
```

