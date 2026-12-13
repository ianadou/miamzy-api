# Étape 11 : les tests de sécurité

Une commande lance les tests d'attaque (groupe `attaque`), une autre lance toute la suite, TP 1 compris. Chaque classe d'attaque a été vérifiée par sabotage à son étape (voir `preuves/bloc2/etape-N/*tests.md`) : on remet la faille dans le code, au moins un test passe au rouge, puis on la retire.

## Les tests d'attaque

```console
$ docker compose exec -T app composer test:attaques -- --colors=never

  [37;44m INFO [39;49m Configuration cache cleared successfully.  


   PASS  Tests\Unit\SecretsTest
  ✓ leaves secret empty when example environment is committed with data set "clé laravel"
  ✓ leaves secret empty when example environment is committed with data set "clé de signature des jetons"
  ✓ leaves secret empty when example environment is committed with data set "mot de passe des comptes de démo"
  ✓ leaves secret empty when example environment is committed with data set "mot de passe de la base"
  ✓ ignores real environment file when committing
  ✓ gives database password only through generated file when compose starts postgres
[2026-12-13 22:46:02] testing.WARNING: Échec de connexion. {"email":"camille@example.com","ip":"127.0.0.1","failures":1} 
[2026-12-13 22:46:02] testing.WARNING: Échec de connexion. {"email":"inconnu@example.com","ip":"127.0.0.1","failures":1} 

   PASS  Tests\Feature\AuthenticationTest
  ✓ puts no personal data in token when credentials are valid            0.40s  
  ✓ caps token lifetime at fifteen minutes when configured longer        0.03s  
  ✓ returns same response when account is unknown or password is wrong   0.36s  
  ✓ returns unauthenticated problem when token is missing with data set… 0.06s  
  ✓ returns unauthenticated problem when token is missing with data set… 0.02s  
  ✓ returns unauthenticated problem when token is missing with data set… 0.02s  
  ✓ returns unauthenticated problem when token is missing with data set… 0.02s  
  ✓ returns unauthenticated problem when token is missing with data set… 0.01s  
  ✓ returns unauthenticated problem when token is missing with data set… 0.02s  
  ✓ returns unauthenticated problem when token is missing with data set… 0.02s  
  ✓ returns invalid token problem when token is expired                  0.02s  
  ✓ returns invalid token problem when account no longer exists          0.02s  
  ✓ returns invalid token problem when authorization is not a jwt        0.02s  
  ✓ identifies each request by its own token when tokens change          0.03s  
  ✓ refuses to sign token when secret is shorter than thirty two charac… 0.02s  
[2026-12-13 22:46:02] testing.WARNING: Échec de connexion. {"email":"marcel.faivre@example.net","ip":"127.0.0.1","failures":1} 
[2026-12-13 22:46:02] testing.WARNING: Échec de connexion. {"email":"marcel.faivre@example.net","ip":"127.0.0.1","failures":2} 
[2026-12-13 22:46:02] testing.WARNING: Échec de connexion. {"email":"marcel.faivre@example.net","ip":"127.0.0.1","failures":3} 
[2026-12-13 22:46:02] testing.WARNING: Échec de connexion. {"email":"marcel.faivre@example.net","ip":"127.0.0.1","failures":4} 
[2026-12-13 22:46:02] testing.WARNING: Échec de connexion. {"email":"marcel.faivre@example.net","ip":"127.0.0.1","failures":5} 
[2026-12-13 22:46:02] testing.WARNING: Connexion refusée : compte bloqué après trop d'échecs. {"email":"marcel.faivre@example.net","ip":"127.0.0.1"} 
[2026-12-13 22:46:02] testing.WARNING: Échec de connexion. {"email":"benjamin.navarro@example.org","ip":"127.0.0.1","failures":1} 
[2026-12-13 22:46:02] testing.WARNING: Échec de connexion. {"email":"benjamin.navarro@example.org","ip":"127.0.0.1","failures":2} 
[2026-12-13 22:46:02] testing.WARNING: Échec de connexion. {"email":"benjamin.navarro@example.org","ip":"127.0.0.1","failures":3} 
[2026-12-13 22:46:02] testing.WARNING: Échec de connexion. {"email":"benjamin.navarro@example.org","ip":"127.0.0.1","failures":4} 
[2026-12-13 22:46:02] testing.WARNING: Échec de connexion. {"email":"benjamin.navarro@example.org","ip":"127.0.0.1","failures":5} 
[2026-12-13 22:46:02] testing.WARNING: Échec de connexion. {"email":"anais66@example.org","ip":"127.0.0.1","failures":1} 
[2026-12-13 22:46:02] testing.WARNING: Échec de connexion. {"email":"anais66@example.org","ip":"127.0.0.1","failures":2} 
[2026-12-13 22:46:02] testing.WARNING: Échec de connexion. {"email":"anais66@example.org","ip":"127.0.0.1","failures":3} 
[2026-12-13 22:46:02] testing.WARNING: Échec de connexion. {"email":"anais66@example.org","ip":"127.0.0.1","failures":4} 
[2026-12-13 22:46:02] testing.WARNING: Échec de connexion. {"email":"anais66@example.org","ip":"127.0.0.1","failures":5} 
[2026-12-13 22:46:02] testing.WARNING: Connexion refusée : compte bloqué après trop d'échecs. {"email":"anais66@example.org","ip":"127.0.0.1"} 
[2026-12-13 22:46:02] testing.WARNING: Échec de connexion. {"email":"aduhamel@example.net","ip":"127.0.0.1","failures":1} 
[2026-12-13 22:46:02] testing.WARNING: Échec de connexion. {"email":"aduhamel@example.net","ip":"127.0.0.1","failures":2} 
[2026-12-13 22:46:02] testing.WARNING: Échec de connexion. {"email":"aduhamel@example.net","ip":"127.0.0.1","failures":3} 
[2026-12-13 22:46:02] testing.WARNING: Échec de connexion. {"email":"aduhamel@example.net","ip":"127.0.0.1","failures":4} 
[2026-12-13 22:46:02] testing.WARNING: Échec de connexion. {"email":"aduhamel@example.net","ip":"127.0.0.1","failures":5} 
[2026-12-13 22:46:03] testing.WARNING: Échec de connexion. {"email":"personne@miamzy.example","ip":"127.0.0.1","failures":1} 
[2026-12-13 22:46:03] testing.WARNING: Échec de connexion. {"email":"personne@miamzy.example","ip":"127.0.0.1","failures":2} 
[2026-12-13 22:46:03] testing.WARNING: Échec de connexion. {"email":"personne@miamzy.example","ip":"127.0.0.1","failures":3} 
[2026-12-13 22:46:03] testing.WARNING: Échec de connexion. {"email":"personne@miamzy.example","ip":"127.0.0.1","failures":4} 
[2026-12-13 22:46:04] testing.WARNING: Échec de connexion. {"email":"personne@miamzy.example","ip":"127.0.0.1","failures":5} 
[2026-12-13 22:46:04] testing.WARNING: Connexion refusée : compte bloqué après trop d'échecs. {"email":"personne@miamzy.example","ip":"127.0.0.1"} 
[2026-12-13 22:46:04] testing.WARNING: Échec de connexion. {"email":"PDURAND@EXAMPLE.NET","ip":"127.0.0.1","failures":1} 
[2026-12-13 22:46:04] testing.WARNING: Échec de connexion. {"email":"PDURAND@EXAMPLE.NET","ip":"127.0.0.1","failures":2} 
[2026-12-13 22:46:04] testing.WARNING: Échec de connexion. {"email":"PDURAND@EXAMPLE.NET","ip":"127.0.0.1","failures":3} 
[2026-12-13 22:46:04] testing.WARNING: Échec de connexion. {"email":"PDURAND@EXAMPLE.NET","ip":"127.0.0.1","failures":4} 
[2026-12-13 22:46:04] testing.WARNING: Échec de connexion. {"email":"PDURAND@EXAMPLE.NET","ip":"127.0.0.1","failures":5} 
[2026-12-13 22:46:04] testing.WARNING: Connexion refusée : compte bloqué après trop d'échecs. {"email":"pdurand@example.net","ip":"127.0.0.1"} 
[2026-12-13 22:46:04] testing.WARNING: Échec de connexion. {"email":"roger.martin@example.org","ip":"127.0.0.1","failures":1} 
[2026-12-13 22:46:04] testing.WARNING: Échec de connexion. {"email":"roger.martin@example.org","ip":"127.0.0.1","failures":2} 
[2026-12-13 22:46:04] testing.WARNING: Échec de connexion. {"email":"roger.martin@example.org","ip":"127.0.0.1","failures":3} 
[2026-12-13 22:46:04] testing.WARNING: Échec de connexion. {"email":"roger.martin@example.org","ip":"127.0.0.1","failures":4} 
[2026-12-13 22:46:04] testing.WARNING: Échec de connexion. {"email":"roger.martin@example.org","ip":"127.0.0.1","failures":5} 
[2026-12-13 22:46:04] testing.WARNING: Échec de connexion. {"email":"maryse.garnier@example.com","ip":"127.0.0.1","failures":1} 
[2026-12-13 22:46:04] testing.WARNING: Échec de connexion. {"email":"maryse.garnier@example.com","ip":"127.0.0.1","failures":2} 
[2026-12-13 22:46:04] testing.WARNING: Échec de connexion. {"email":"maryse.garnier@example.com","ip":"127.0.0.1","failures":3} 
[2026-12-13 22:46:04] testing.WARNING: Échec de connexion. {"email":"maryse.garnier@example.com","ip":"127.0.0.1","failures":4} 
[2026-12-13 22:46:04] testing.WARNING: Échec de connexion. {"email":"maryse.garnier@example.com","ip":"127.0.0.1","failures":1} 
[2026-12-13 22:46:04] testing.WARNING: Échec de connexion. {"email":"maryse.garnier@example.com","ip":"127.0.0.1","failures":2} 
[2026-12-13 22:46:04] testing.WARNING: Échec de connexion. {"email":"maryse.garnier@example.com","ip":"127.0.0.1","failures":3} 
[2026-12-13 22:46:04] testing.WARNING: Échec de connexion. {"email":"maryse.garnier@example.com","ip":"127.0.0.1","failures":4} 
[2026-12-13 22:46:04] testing.WARNING: Échec de connexion. {"email":"maryse.garnier@example.com","ip":"127.0.0.1","failures":5} 
[2026-12-13 22:46:04] testing.WARNING: Échec de connexion. {"email":"thomas47@example.net","ip":"127.0.0.1","failures":1} 
[2026-12-13 22:46:04] testing.WARNING: Échec de connexion. {"email":"thomas47@example.net","ip":"127.0.0.1","failures":2} 
[2026-12-13 22:46:04] testing.WARNING: Échec de connexion. {"email":"thomas47@example.net","ip":"127.0.0.1","failures":3} 
[2026-12-13 22:46:04] testing.WARNING: Échec de connexion. {"email":"thomas47@example.net","ip":"127.0.0.1","failures":4} 
[2026-12-13 22:46:04] testing.WARNING: Échec de connexion. {"email":"thomas47@example.net","ip":"127.0.0.1","failures":5} 

   PASS  Tests\Feature\BruteForceTest
  ✓ returns too many requests problem with retry after when five attemp… 0.05s  
  ✓ answers unauthorized while attempts remain                           0.04s  
  ✓ refuses correct password when account is locked                      0.04s  
  ✓ accepts correct password when lockout has expired                    0.04s  
  ✓ locks unknown account like existing account                          1.34s  
  ✓ counts failures whatever the email case                              0.04s  
  ✓ keeps other account open when one account is locked                  0.04s  
  ✓ resets failure count when login succeeds                             0.04s  
  ✓ logs failure without attempted password                              0.03s  
  ✓ logs lockout when account is locked                                  0.04s  

   PASS  Tests\Feature\CourierPositionTest
  ✓ keeps courier quota when requests without token flood it             0.03s  

   PASS  Tests\Feature\MassAssignmentTest
  ✓ updates name when user edits own profile                             0.02s  
  ✓ keeps client role when profile update sends admin role               0.02s  
  ✓ returns not found problem when user edits profile of another user    0.02s  
  ✓ returns validation problem when profile update has no name           0.02s  
  ✓ returns validation problem when quantity is negative                 0.03s  
  ✓ ignores prices and status when client sends them with order          0.04s  
  ✓ returns validation problem when order status is unknown              0.03s  

   PASS  Tests\Feature\OwnershipTest
  ✓ lists only own orders when other clients have orders                 0.03s  
  ✓ returns same not found problem when client reads order of another c… 0.02s  
  ✓ returns not found problem without paying when client pays order of…  0.03s  
  ✓ returns not found problem when client reads profile of another user  0.02s  
  ✓ returns own profile when client reads it                             0.02s  
  ✓ assigns order to signed in client when body names another user       0.03s  
  ✓ does not replay payment of another client when idempotency key is r… 0.03s  
  ✓ returns any order and profile when admin reads them                  0.03s  

   PASS  Tests\Feature\PartnerTokenTest
  ✓ returns token once and stores only its hash when admin creates part… 0.03s  
  ✓ lists orders of its restaurant only when partner reads them          0.03s  
  ✓ returns forbidden problem when partner reads orders of another rest… 0.03s  
  ✓ returns forbidden problem when partner creates or pays order         0.03s  
  ✓ returns unauthenticated problem without affecting other partner whe… 0.03s  
  ✓ returns unauthenticated problem when partner token is made up        0.02s  
  ✓ returns forbidden problem when client reads restaurant orders or ma… 0.02s  
  ✓ returns validation problem when partner token names unknown restaur… 0.03s  
  ✓ returns not found problem when admin revokes unknown partner token   0.02s  

   PASS  Tests\Feature\RoleAccessTest
  ✓ lists orders of every client when admin calls admin route            0.04s  
  ✓ returns forbidden problem when client calls admin route              0.02s  
  ✓ returns forbidden problem when courier calls admin route             0.02s  
  ✓ returns unauthenticated problem when admin route is called without…  0.02s  
  ✓ marks order delivered when courier delivers paid order               0.03s  
  ✓ returns forbidden problem without change when client marks own orde… 0.03s  
  ✓ returns conflict problem when courier delivers order twice           0.04s  
  ✓ returns not found problem when courier delivers unpaid order         0.03s  
  ✓ returns validation problem when courier sends unknown status         0.03s  
  ✓ returns validation problem when courier moves order back to pending  0.03s  
  ✓ returns paid order but hides pending order when courier reads them   0.04s  
  ✓ returns forbidden problem when courier uses client routes            0.03s  
  ✓ returns forbidden problem when courier sends position of another co… 0.03s  
  ✓ returns forbidden problem when client sends courier position         0.03s  
  ✓ returns forbidden problem when route declares no role                0.02s  
  ✓ declares who may call when route is registered                       0.01s  

   PASS  Tests\Feature\SearchRestaurantsTest
  ✓ returns matching restaurants whatever the case when query is part o… 0.03s  
  ✓ returns no restaurant when query is sql injection                    0.02s  
  ✓ returns no restaurant when query tries to close like pattern         0.02s  
  ✓ treats like wildcards as plain characters                            0.02s  
  ✓ binds query text as parameter                                        0.02s  
  ✓ serves search when request has no token                              0.02s  
  ✓ returns first restaurants by name when query is missing              0.03s  
  ✓ returns validation problem when query is too long                    0.02s  

   PASS  Tests\Feature\TamperedTokenTest
  ✓ returns invalid token problem when role is changed by hand           0.02s  
  ✓ returns invalid token problem when user is changed by hand           0.02s  
  ✓ returns invalid token problem when token has no signature            0.02s  
  ✓ returns invalid token problem when token is signed with another key  0.02s  
  ✓ returns invalid token problem when token uses another algorithm wit… 0.02s  
  ✓ returns invalid token problem when signed token has no expiration    0.02s  
  ✓ returns invalid token problem when signed token targets another aud… 0.02s  
  ✓ serves request when claims are signed with our key                   0.02s  

  Tests:    88 passed (303 assertions)
  Duration: 4.34s
```

## Toute la suite

```console
$ docker compose exec -T app composer test -- --colors=never | tail -4

  Tests:    191 passed (600 assertions)
  Duration: 11.05s
```

