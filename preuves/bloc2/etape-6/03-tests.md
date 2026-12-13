# Étape 6 : les tests

Vérifiés par sabotage : sans vérification du blocage (5 rouges), blocage vérifié seulement quand le mot de passe est faux (3 rouges, dont « refuse le bon mot de passe pendant le blocage »), clé sensible à la casse de l'e-mail (1 rouge), mot de passe ajouté au journal (1 rouge).

## Tests de la force brute

```console
$ docker compose exec -T app php artisan test --filter BruteForceTest --colors=never
[2026-12-13 22:23:54] testing.WARNING: Échec de connexion. {"email":"elise44@example.org","ip":"127.0.0.1","failures":1} 
[2026-12-13 22:23:54] testing.WARNING: Échec de connexion. {"email":"elise44@example.org","ip":"127.0.0.1","failures":2} 
[2026-12-13 22:23:54] testing.WARNING: Échec de connexion. {"email":"elise44@example.org","ip":"127.0.0.1","failures":3} 
[2026-12-13 22:23:54] testing.WARNING: Échec de connexion. {"email":"elise44@example.org","ip":"127.0.0.1","failures":4} 
[2026-12-13 22:23:54] testing.WARNING: Échec de connexion. {"email":"elise44@example.org","ip":"127.0.0.1","failures":5} 
[2026-12-13 22:23:54] testing.WARNING: Connexion refusée : compte bloqué après trop d'échecs. {"email":"elise44@example.org","ip":"127.0.0.1"} 
[2026-12-13 22:23:54] testing.WARNING: Échec de connexion. {"email":"bertrand99@example.net","ip":"127.0.0.1","failures":1} 
[2026-12-13 22:23:54] testing.WARNING: Échec de connexion. {"email":"bertrand99@example.net","ip":"127.0.0.1","failures":2} 
[2026-12-13 22:23:54] testing.WARNING: Échec de connexion. {"email":"bertrand99@example.net","ip":"127.0.0.1","failures":3} 
[2026-12-13 22:23:54] testing.WARNING: Échec de connexion. {"email":"bertrand99@example.net","ip":"127.0.0.1","failures":4} 
[2026-12-13 22:23:54] testing.WARNING: Échec de connexion. {"email":"bertrand99@example.net","ip":"127.0.0.1","failures":5} 
[2026-12-13 22:23:54] testing.WARNING: Échec de connexion. {"email":"dossantos.catherine@example.net","ip":"127.0.0.1","failures":1} 
[2026-12-13 22:23:54] testing.WARNING: Échec de connexion. {"email":"dossantos.catherine@example.net","ip":"127.0.0.1","failures":2} 
[2026-12-13 22:23:54] testing.WARNING: Échec de connexion. {"email":"dossantos.catherine@example.net","ip":"127.0.0.1","failures":3} 
[2026-12-13 22:23:54] testing.WARNING: Échec de connexion. {"email":"dossantos.catherine@example.net","ip":"127.0.0.1","failures":4} 
[2026-12-13 22:23:54] testing.WARNING: Échec de connexion. {"email":"dossantos.catherine@example.net","ip":"127.0.0.1","failures":5} 
[2026-12-13 22:23:54] testing.WARNING: Connexion refusée : compte bloqué après trop d'échecs. {"email":"dossantos.catherine@example.net","ip":"127.0.0.1"} 
[2026-12-13 22:23:54] testing.WARNING: Échec de connexion. {"email":"rmace@example.org","ip":"127.0.0.1","failures":1} 
[2026-12-13 22:23:54] testing.WARNING: Échec de connexion. {"email":"rmace@example.org","ip":"127.0.0.1","failures":2} 
[2026-12-13 22:23:54] testing.WARNING: Échec de connexion. {"email":"rmace@example.org","ip":"127.0.0.1","failures":3} 
[2026-12-13 22:23:54] testing.WARNING: Échec de connexion. {"email":"rmace@example.org","ip":"127.0.0.1","failures":4} 
[2026-12-13 22:23:54] testing.WARNING: Échec de connexion. {"email":"rmace@example.org","ip":"127.0.0.1","failures":5} 
[2026-12-13 22:23:55] testing.WARNING: Échec de connexion. {"email":"personne@miamzy.example","ip":"127.0.0.1","failures":1} 
[2026-12-13 22:23:55] testing.WARNING: Échec de connexion. {"email":"personne@miamzy.example","ip":"127.0.0.1","failures":2} 
[2026-12-13 22:23:56] testing.WARNING: Échec de connexion. {"email":"personne@miamzy.example","ip":"127.0.0.1","failures":3} 
[2026-12-13 22:23:56] testing.WARNING: Échec de connexion. {"email":"personne@miamzy.example","ip":"127.0.0.1","failures":4} 
[2026-12-13 22:23:57] testing.WARNING: Échec de connexion. {"email":"personne@miamzy.example","ip":"127.0.0.1","failures":5} 
[2026-12-13 22:23:57] testing.WARNING: Connexion refusée : compte bloqué après trop d'échecs. {"email":"personne@miamzy.example","ip":"127.0.0.1"} 
[2026-12-13 22:23:57] testing.WARNING: Échec de connexion. {"email":"GEORGES.NOEL@EXAMPLE.ORG","ip":"127.0.0.1","failures":1} 
[2026-12-13 22:23:57] testing.WARNING: Échec de connexion. {"email":"GEORGES.NOEL@EXAMPLE.ORG","ip":"127.0.0.1","failures":2} 
[2026-12-13 22:23:57] testing.WARNING: Échec de connexion. {"email":"GEORGES.NOEL@EXAMPLE.ORG","ip":"127.0.0.1","failures":3} 
[2026-12-13 22:23:57] testing.WARNING: Échec de connexion. {"email":"GEORGES.NOEL@EXAMPLE.ORG","ip":"127.0.0.1","failures":4} 
[2026-12-13 22:23:57] testing.WARNING: Échec de connexion. {"email":"GEORGES.NOEL@EXAMPLE.ORG","ip":"127.0.0.1","failures":5} 
[2026-12-13 22:23:57] testing.WARNING: Connexion refusée : compte bloqué après trop d'échecs. {"email":"georges.noel@example.org","ip":"127.0.0.1"} 
[2026-12-13 22:23:57] testing.WARNING: Échec de connexion. {"email":"glebrun@example.org","ip":"127.0.0.1","failures":1} 
[2026-12-13 22:23:57] testing.WARNING: Échec de connexion. {"email":"glebrun@example.org","ip":"127.0.0.1","failures":2} 
[2026-12-13 22:23:57] testing.WARNING: Échec de connexion. {"email":"glebrun@example.org","ip":"127.0.0.1","failures":3} 
[2026-12-13 22:23:57] testing.WARNING: Échec de connexion. {"email":"glebrun@example.org","ip":"127.0.0.1","failures":4} 
[2026-12-13 22:23:57] testing.WARNING: Échec de connexion. {"email":"glebrun@example.org","ip":"127.0.0.1","failures":5} 
[2026-12-13 22:23:57] testing.WARNING: Échec de connexion. {"email":"pichon.olivie@example.org","ip":"127.0.0.1","failures":1} 
[2026-12-13 22:23:57] testing.WARNING: Échec de connexion. {"email":"pichon.olivie@example.org","ip":"127.0.0.1","failures":2} 
[2026-12-13 22:23:57] testing.WARNING: Échec de connexion. {"email":"pichon.olivie@example.org","ip":"127.0.0.1","failures":3} 
[2026-12-13 22:23:57] testing.WARNING: Échec de connexion. {"email":"pichon.olivie@example.org","ip":"127.0.0.1","failures":4} 
[2026-12-13 22:23:57] testing.WARNING: Échec de connexion. {"email":"pichon.olivie@example.org","ip":"127.0.0.1","failures":1} 
[2026-12-13 22:23:57] testing.WARNING: Échec de connexion. {"email":"pichon.olivie@example.org","ip":"127.0.0.1","failures":2} 
[2026-12-13 22:23:57] testing.WARNING: Échec de connexion. {"email":"pichon.olivie@example.org","ip":"127.0.0.1","failures":3} 
[2026-12-13 22:23:57] testing.WARNING: Échec de connexion. {"email":"pichon.olivie@example.org","ip":"127.0.0.1","failures":4} 
[2026-12-13 22:23:57] testing.WARNING: Échec de connexion. {"email":"pichon.olivie@example.org","ip":"127.0.0.1","failures":5} 
[2026-12-13 22:23:57] testing.WARNING: Échec de connexion. {"email":"marianne.boyer@example.org","ip":"127.0.0.1","failures":1} 
[2026-12-13 22:23:57] testing.WARNING: Échec de connexion. {"email":"marianne.boyer@example.org","ip":"127.0.0.1","failures":2} 
[2026-12-13 22:23:57] testing.WARNING: Échec de connexion. {"email":"marianne.boyer@example.org","ip":"127.0.0.1","failures":3} 
[2026-12-13 22:23:57] testing.WARNING: Échec de connexion. {"email":"marianne.boyer@example.org","ip":"127.0.0.1","failures":4} 
[2026-12-13 22:23:57] testing.WARNING: Échec de connexion. {"email":"marianne.boyer@example.org","ip":"127.0.0.1","failures":5} 

   PASS  Tests\Feature\BruteForceTest
  ✓ returns too many requests problem with retry after when five attemp… 0.65s  
  ✓ answers unauthorized while attempts remain                           0.09s  
  ✓ refuses correct password when account is locked                      0.08s  
  ✓ accepts correct password when lockout has expired                    0.09s  
  ✓ locks unknown account like existing account                          2.16s  
  ✓ counts failures whatever the email case                              0.06s  
  ✓ keeps other account open when one account is locked                  0.06s  
  ✓ resets failure count when login succeeds                             0.07s  
  ✓ logs failure without attempted password                              0.04s  
  ✓ logs lockout when account is locked                                  0.06s  

  Tests:    10 passed (65 assertions)
  Duration: 3.51s
```

## Suite complète

```console
$ docker compose exec -T app php artisan test --colors=never | tail -3
  Tests:    160 passed (500 assertions)
  Duration: 16.99s
```

