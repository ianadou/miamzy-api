# Étape 1 : les tests

## Tests de l'inscription et des comptes de démo

```console
$ docker compose exec -T app php artisan test --filter 'RegisterUserTest|DatabaseSeederTest' --colors=never

   PASS  Tests\Feature\DatabaseSeederTest
  ✓ creates five thousand orders when database is empty                  2.25s  
  ✓ creates twenty restaurants when database is empty                    0.07s  
  ✓ order totals match their lines when database is seeded               0.09s  
  ✓ pays each paid order for its total when database is seeded           0.08s  
  ✓ adds no order when database is already seeded                        0.08s  
  ✓ creates demo accounts for each role when database is seeded          0.09s  
  ✓ links each demo courier account to a courier when database is seede… 0.08s  
  ✓ creates demo accounts when database was seeded before they existed   0.09s  

   PASS  Tests\Feature\RegisterUserTest
  ✓ creates client account when registration is valid                    0.07s  
  ✓ creates client account when registration asks for admin role         0.02s  
  ✓ stores only a bcrypt hash when account is created                    0.02s  
  ✓ hides password and its hash when account is created                  0.02s  
  ✓ stores email in lowercase when account is created                    0.02s  
  ✓ returns validation problem when email is already used                0.02s  
  ✓ returns validation problem when password is too short                0.02s  
  ✓ returns validation problem when password exceeds bcrypt limit        0.02s  

  Tests:    16 passed (37 assertions)
  Duration: 3.12s
```

