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
[2026-12-13 22:56:49] testing.WARNING: Échec de connexion. {"account":"8d791188e6b46d6d92f8186762f04adbd543d89a918be034d662f446c53b6b85","ip":"127.0.0.1","failures":1} 
[2026-12-13 22:56:49] testing.WARNING: Échec de connexion. {"account":"620166caaefa7e6bc4c5d8b2413b7ace1b2cf6713ef531fef8260600c901eda0","ip":"127.0.0.1","failures":1} 

   PASS  Tests\Feature\AuthenticationTest
  ✓ puts no personal data in token when credentials are valid            0.32s  
  ✓ caps token lifetime at fifteen minutes when configured longer        0.02s  
  ✓ returns same response when account is unknown or password is wrong   0.28s  
  ✓ returns unauthenticated problem when token is missing with data set… 0.06s  
  ✓ returns unauthenticated problem when token is missing with data set… 0.02s  
  ✓ returns unauthenticated problem when token is missing with data set… 0.02s  
  ✓ returns unauthenticated problem when token is missing with data set… 0.02s  
  ✓ returns unauthenticated problem when token is missing with data set… 0.02s  
  ✓ returns unauthenticated problem when token is missing with data set… 0.02s  
  ✓ returns unauthenticated problem when token is missing with data set… 0.02s  
  ✓ returns invalid token problem when token is expired                  0.03s  
  ✓ returns invalid token problem when account no longer exists          0.03s  
  ✓ returns invalid token problem when authorization is not a jwt        0.02s  
  ✓ identifies each request by its own token when tokens change          0.04s  
  ✓ refuses to sign token when secret is shorter than thirty two charac… 0.02s  
[2026-12-13 22:56:50] testing.WARNING: Échec de connexion. {"account":"2aa55df61fd1b4ac0651bf9bd29e1107e8dfcd46ab80f2b96695053cae2e2386","ip":"127.0.0.1","failures":1} 
[2026-12-13 22:56:50] testing.WARNING: Échec de connexion. {"account":"2aa55df61fd1b4ac0651bf9bd29e1107e8dfcd46ab80f2b96695053cae2e2386","ip":"127.0.0.1","failures":2} 
[2026-12-13 22:56:50] testing.WARNING: Échec de connexion. {"account":"2aa55df61fd1b4ac0651bf9bd29e1107e8dfcd46ab80f2b96695053cae2e2386","ip":"127.0.0.1","failures":3} 
[2026-12-13 22:56:50] testing.WARNING: Échec de connexion. {"account":"2aa55df61fd1b4ac0651bf9bd29e1107e8dfcd46ab80f2b96695053cae2e2386","ip":"127.0.0.1","failures":4} 
[2026-12-13 22:56:50] testing.WARNING: Échec de connexion. {"account":"2aa55df61fd1b4ac0651bf9bd29e1107e8dfcd46ab80f2b96695053cae2e2386","ip":"127.0.0.1","failures":5} 
[2026-12-13 22:56:50] testing.WARNING: Connexion refusée : compte bloqué après trop d'échecs. {"account":"2aa55df61fd1b4ac0651bf9bd29e1107e8dfcd46ab80f2b96695053cae2e2386","ip":"127.0.0.1"} 
[2026-12-13 22:56:50] testing.WARNING: Échec de connexion. {"account":"85084ed68d2e4d0060d996152fdb85c61127bfdf38e7e1cf6f6e19bcd47f2711","ip":"127.0.0.1","failures":1} 
[2026-12-13 22:56:50] testing.WARNING: Échec de connexion. {"account":"85084ed68d2e4d0060d996152fdb85c61127bfdf38e7e1cf6f6e19bcd47f2711","ip":"127.0.0.1","failures":2} 
[2026-12-13 22:56:50] testing.WARNING: Échec de connexion. {"account":"85084ed68d2e4d0060d996152fdb85c61127bfdf38e7e1cf6f6e19bcd47f2711","ip":"127.0.0.1","failures":3} 
[2026-12-13 22:56:50] testing.WARNING: Échec de connexion. {"account":"85084ed68d2e4d0060d996152fdb85c61127bfdf38e7e1cf6f6e19bcd47f2711","ip":"127.0.0.1","failures":4} 
[2026-12-13 22:56:50] testing.WARNING: Échec de connexion. {"account":"85084ed68d2e4d0060d996152fdb85c61127bfdf38e7e1cf6f6e19bcd47f2711","ip":"127.0.0.1","failures":5} 
[2026-12-13 22:56:50] testing.WARNING: Échec de connexion. {"account":"e2026106e90c0fc0a1a15b68b243edec1237290841164c7042c6dda4f67966ea","ip":"127.0.0.1","failures":1} 
[2026-12-13 22:56:50] testing.WARNING: Échec de connexion. {"account":"e2026106e90c0fc0a1a15b68b243edec1237290841164c7042c6dda4f67966ea","ip":"127.0.0.1","failures":2} 
[2026-12-13 22:56:50] testing.WARNING: Échec de connexion. {"account":"e2026106e90c0fc0a1a15b68b243edec1237290841164c7042c6dda4f67966ea","ip":"127.0.0.1","failures":3} 
[2026-12-13 22:56:50] testing.WARNING: Échec de connexion. {"account":"e2026106e90c0fc0a1a15b68b243edec1237290841164c7042c6dda4f67966ea","ip":"127.0.0.1","failures":4} 
[2026-12-13 22:56:50] testing.WARNING: Échec de connexion. {"account":"e2026106e90c0fc0a1a15b68b243edec1237290841164c7042c6dda4f67966ea","ip":"127.0.0.1","failures":5} 
[2026-12-13 22:56:50] testing.WARNING: Connexion refusée : compte bloqué après trop d'échecs. {"account":"e2026106e90c0fc0a1a15b68b243edec1237290841164c7042c6dda4f67966ea","ip":"127.0.0.1"} 
[2026-12-13 22:56:50] testing.WARNING: Échec de connexion. {"account":"2f09118a12c3d0c0e0bf6827346cbf01fb50148566f57b947810ae72c5cf886a","ip":"127.0.0.1","failures":1} 
[2026-12-13 22:56:50] testing.WARNING: Échec de connexion. {"account":"2f09118a12c3d0c0e0bf6827346cbf01fb50148566f57b947810ae72c5cf886a","ip":"127.0.0.1","failures":2} 
[2026-12-13 22:56:50] testing.WARNING: Échec de connexion. {"account":"2f09118a12c3d0c0e0bf6827346cbf01fb50148566f57b947810ae72c5cf886a","ip":"127.0.0.1","failures":3} 
[2026-12-13 22:56:50] testing.WARNING: Échec de connexion. {"account":"2f09118a12c3d0c0e0bf6827346cbf01fb50148566f57b947810ae72c5cf886a","ip":"127.0.0.1","failures":4} 
[2026-12-13 22:56:50] testing.WARNING: Échec de connexion. {"account":"2f09118a12c3d0c0e0bf6827346cbf01fb50148566f57b947810ae72c5cf886a","ip":"127.0.0.1","failures":5} 
[2026-12-13 22:56:50] testing.WARNING: Échec de connexion. {"account":"333d1d0da35bc66d7fa06eb5a8b34fa6fdf5f1b4e8a1e73fb4df23d2edadcbca","ip":"127.0.0.1","failures":1} 
[2026-12-13 22:56:51] testing.WARNING: Échec de connexion. {"account":"333d1d0da35bc66d7fa06eb5a8b34fa6fdf5f1b4e8a1e73fb4df23d2edadcbca","ip":"127.0.0.1","failures":2} 
[2026-12-13 22:56:51] testing.WARNING: Échec de connexion. {"account":"333d1d0da35bc66d7fa06eb5a8b34fa6fdf5f1b4e8a1e73fb4df23d2edadcbca","ip":"127.0.0.1","failures":3} 
[2026-12-13 22:56:51] testing.WARNING: Échec de connexion. {"account":"333d1d0da35bc66d7fa06eb5a8b34fa6fdf5f1b4e8a1e73fb4df23d2edadcbca","ip":"127.0.0.1","failures":4} 
[2026-12-13 22:56:52] testing.WARNING: Échec de connexion. {"account":"333d1d0da35bc66d7fa06eb5a8b34fa6fdf5f1b4e8a1e73fb4df23d2edadcbca","ip":"127.0.0.1","failures":5} 
[2026-12-13 22:56:52] testing.WARNING: Connexion refusée : compte bloqué après trop d'échecs. {"account":"333d1d0da35bc66d7fa06eb5a8b34fa6fdf5f1b4e8a1e73fb4df23d2edadcbca","ip":"127.0.0.1"} 
[2026-12-13 22:56:52] testing.WARNING: Échec de connexion. {"account":"d41e2ad3c10d1b92e14fe3465694527035f0ecd0658473234e7de2ed00b5bcfe","ip":"127.0.0.1","failures":1} 
[2026-12-13 22:56:52] testing.WARNING: Échec de connexion. {"account":"d41e2ad3c10d1b92e14fe3465694527035f0ecd0658473234e7de2ed00b5bcfe","ip":"127.0.0.1","failures":2} 
[2026-12-13 22:56:52] testing.WARNING: Échec de connexion. {"account":"d41e2ad3c10d1b92e14fe3465694527035f0ecd0658473234e7de2ed00b5bcfe","ip":"127.0.0.1","failures":3} 
[2026-12-13 22:56:52] testing.WARNING: Échec de connexion. {"account":"d41e2ad3c10d1b92e14fe3465694527035f0ecd0658473234e7de2ed00b5bcfe","ip":"127.0.0.1","failures":4} 
[2026-12-13 22:56:52] testing.WARNING: Échec de connexion. {"account":"d41e2ad3c10d1b92e14fe3465694527035f0ecd0658473234e7de2ed00b5bcfe","ip":"127.0.0.1","failures":5} 
[2026-12-13 22:56:52] testing.WARNING: Connexion refusée : compte bloqué après trop d'échecs. {"account":"d41e2ad3c10d1b92e14fe3465694527035f0ecd0658473234e7de2ed00b5bcfe","ip":"127.0.0.1"} 
[2026-12-13 22:56:52] testing.WARNING: Échec de connexion. {"account":"4e097fd304e96eee1b9bb46793e39957adc1a96cdee84efb458b2df85acb86d0","ip":"127.0.0.1","failures":1} 
[2026-12-13 22:56:52] testing.WARNING: Échec de connexion. {"account":"4e097fd304e96eee1b9bb46793e39957adc1a96cdee84efb458b2df85acb86d0","ip":"127.0.0.1","failures":2} 
[2026-12-13 22:56:52] testing.WARNING: Échec de connexion. {"account":"4e097fd304e96eee1b9bb46793e39957adc1a96cdee84efb458b2df85acb86d0","ip":"127.0.0.1","failures":3} 
[2026-12-13 22:56:52] testing.WARNING: Échec de connexion. {"account":"4e097fd304e96eee1b9bb46793e39957adc1a96cdee84efb458b2df85acb86d0","ip":"127.0.0.1","failures":4} 
[2026-12-13 22:56:52] testing.WARNING: Échec de connexion. {"account":"4e097fd304e96eee1b9bb46793e39957adc1a96cdee84efb458b2df85acb86d0","ip":"127.0.0.1","failures":5} 
[2026-12-13 22:56:52] testing.WARNING: Échec de connexion. {"account":"288f558892c8e1650d6c1b5bd029568d29ee0673ddda2cc010c6e12821f66ab5","ip":"127.0.0.1","failures":1} 
[2026-12-13 22:56:52] testing.WARNING: Échec de connexion. {"account":"288f558892c8e1650d6c1b5bd029568d29ee0673ddda2cc010c6e12821f66ab5","ip":"127.0.0.1","failures":2} 
[2026-12-13 22:56:52] testing.WARNING: Échec de connexion. {"account":"288f558892c8e1650d6c1b5bd029568d29ee0673ddda2cc010c6e12821f66ab5","ip":"127.0.0.1","failures":3} 
[2026-12-13 22:56:52] testing.WARNING: Échec de connexion. {"account":"288f558892c8e1650d6c1b5bd029568d29ee0673ddda2cc010c6e12821f66ab5","ip":"127.0.0.1","failures":4} 
[2026-12-13 22:56:52] testing.WARNING: Échec de connexion. {"account":"288f558892c8e1650d6c1b5bd029568d29ee0673ddda2cc010c6e12821f66ab5","ip":"127.0.0.1","failures":1} 
[2026-12-13 22:56:52] testing.WARNING: Échec de connexion. {"account":"288f558892c8e1650d6c1b5bd029568d29ee0673ddda2cc010c6e12821f66ab5","ip":"127.0.0.1","failures":2} 
[2026-12-13 22:56:52] testing.WARNING: Échec de connexion. {"account":"288f558892c8e1650d6c1b5bd029568d29ee0673ddda2cc010c6e12821f66ab5","ip":"127.0.0.1","failures":3} 
[2026-12-13 22:56:52] testing.WARNING: Échec de connexion. {"account":"288f558892c8e1650d6c1b5bd029568d29ee0673ddda2cc010c6e12821f66ab5","ip":"127.0.0.1","failures":4} 
[2026-12-13 22:56:52] testing.WARNING: Échec de connexion. {"account":"288f558892c8e1650d6c1b5bd029568d29ee0673ddda2cc010c6e12821f66ab5","ip":"127.0.0.1","failures":5} 
[2026-12-13 22:56:52] testing.WARNING: Échec de connexion. {"account":"915abcb1697421de9e55f8ada00dc50c1c1bc8b60fc71690019920052bc6c734","ip":"127.0.0.1","failures":1} 
[2026-12-13 22:56:52] testing.WARNING: Échec de connexion. {"account":"915abcb1697421de9e55f8ada00dc50c1c1bc8b60fc71690019920052bc6c734","ip":"127.0.0.1","failures":2} 
[2026-12-13 22:56:52] testing.WARNING: Échec de connexion. {"account":"915abcb1697421de9e55f8ada00dc50c1c1bc8b60fc71690019920052bc6c734","ip":"127.0.0.1","failures":3} 
[2026-12-13 22:56:52] testing.WARNING: Échec de connexion. {"account":"915abcb1697421de9e55f8ada00dc50c1c1bc8b60fc71690019920052bc6c734","ip":"127.0.0.1","failures":4} 
[2026-12-13 22:56:52] testing.WARNING: Échec de connexion. {"account":"915abcb1697421de9e55f8ada00dc50c1c1bc8b60fc71690019920052bc6c734","ip":"127.0.0.1","failures":5} 
[2026-12-13 22:56:52] testing.WARNING: Connexion refusée : compte bloqué après trop d'échecs. {"account":"6a441427d7512393879593e93a952e0864692383ab6b837921c4a5ed0e9c6ae8","ip":"203.0.113.8"} 
[2026-12-13 22:56:52] testing.WARNING: Connexion refusée : compte bloqué après trop d'échecs. {"account":"6a441427d7512393879593e93a952e0864692383ab6b837921c4a5ed0e9c6ae8","ip":"203.0.113.7"} 
[2026-12-13 22:56:52] testing.WARNING: Connexion refusée : compte bloqué après trop d'échecs. {"account":"6a441427d7512393879593e93a952e0864692383ab6b837921c4a5ed0e9c6ae8","ip":"203.0.113.8"} 

   PASS  Tests\Feature\BruteForceTest
  ✓ returns too many requests problem with retry after when five attemp… 0.07s  
  ✓ answers unauthorized while attempts remain                           0.05s  
  ✓ refuses correct password when account is locked                      0.06s  
  ✓ accepts correct password when lockout has expired                    0.06s  
  ✓ locks unknown account like existing account                          1.76s  
  ✓ counts failures whatever the email case                              0.04s  
  ✓ keeps other account open when one account is locked                  0.05s  
  ✓ resets failure count when login succeeds                             0.06s  
  ✓ logs failure without attempted password                              0.03s  
  ✓ logs lockout when account is locked                                  0.04s  
  ✓ refuses sixth attempt when five attempts are still being checked     0.02s  
  ✓ keeps counting attempts already past lock check when account gets l… 0.02s  

   PASS  Tests\Feature\CourierPositionTest
  ✓ keeps courier quota when requests without token flood it             0.04s  

   PASS  Tests\Feature\MassAssignmentTest
  ✓ updates name when user edits own profile                             0.03s  
  ✓ keeps client role when profile update sends admin role               0.03s  
  ✓ returns not found problem when user edits profile of another user    0.03s  
  ✓ returns validation problem when profile update has no name           0.03s  
  ✓ returns validation problem when quantity is negative                 0.04s  
  ✓ ignores prices and status when client sends them with order          0.04s  
  ✓ returns validation problem when order status is unknown              0.03s  

   PASS  Tests\Feature\OwnershipTest
  ✓ lists only own orders when other clients have orders                 0.04s  
  ✓ returns same not found problem when client reads order of another c… 0.03s  
  ✓ returns not found problem without paying when client pays order of…  0.03s  
  ✓ returns not found problem when client reads profile of another user  0.03s  
  ✓ returns own profile when client reads it                             0.02s  
  ✓ assigns order to signed in client when body names another user       0.04s  
  ✓ does not replay payment of another client when idempotency key is r… 0.04s  
  ✓ returns any order and profile when admin reads them                  0.03s  

   PASS  Tests\Feature\PartnerTokenTest
  ✓ returns token once and stores only its hash when admin creates part… 0.03s  
  ✓ lists orders of its restaurant only when partner reads them          0.04s  
  ✓ returns forbidden problem when partner reads orders of another rest… 0.03s  
  ✓ returns forbidden problem when partner creates or pays order         0.04s  
  ✓ returns unauthenticated problem without affecting other partner whe… 0.03s  
  ✓ returns unauthenticated problem when partner token is made up        0.02s  
  ✓ returns forbidden problem when client reads restaurant orders or ma… 0.03s  
  ✓ returns validation problem when partner token names unknown restaur… 0.03s  
  ✓ returns not found problem when admin revokes unknown partner token   0.02s  

   PASS  Tests\Feature\RoleAccessTest
  ✓ lists orders of every client when admin calls admin route            0.04s  
  ✓ returns forbidden problem when client calls admin route              0.02s  
  ✓ returns forbidden problem when courier calls admin route             0.03s  
  ✓ returns unauthenticated problem when admin route is called without…  0.02s  
  ✓ marks order delivered when courier delivers paid order               0.04s  
  ✓ returns forbidden problem without change when client marks own orde… 0.03s  
  ✓ returns conflict problem when courier delivers order twice           0.03s  
  ✓ returns not found problem when courier delivers unpaid order         0.03s  
  ✓ returns validation problem when courier sends unknown status         0.03s  
  ✓ returns validation problem when courier moves order back to pending  0.03s  
  ✓ returns paid order but hides pending order when courier reads them   0.04s  
  ✓ returns forbidden problem when courier uses client routes            0.03s  
  ✓ returns forbidden problem when courier sends position of another co… 0.03s  
  ✓ returns forbidden problem when client sends courier position         0.03s  
  ✓ returns forbidden problem when route declares no role                0.03s  
  ✓ declares who may call when route is registered                       0.02s  

   PASS  Tests\Feature\SearchRestaurantsTest
  ✓ returns matching restaurants whatever the case when query is part o… 0.04s  
  ✓ returns no restaurant when query is sql injection                    0.03s  
  ✓ returns no restaurant when query tries to close like pattern         0.03s  
  ✓ treats like wildcards as plain characters                            0.03s  
  ✓ binds query text as parameter                                        0.02s  
  ✓ serves search when request has no token                              0.02s  
  ✓ returns first restaurants by name when query is missing              0.04s  
  ✓ returns validation problem when query is too long                    0.02s  

   PASS  Tests\Feature\TamperedTokenTest
  ✓ returns invalid token problem when role is changed by hand           0.03s  
  ✓ returns invalid token problem when user is changed by hand           0.03s  
  ✓ returns invalid token problem when token has no signature            0.02s  
  ✓ returns invalid token problem when token is signed with another key  0.02s  
  ✓ returns invalid token problem when token uses another algorithm wit… 0.03s  
  ✓ returns invalid token problem when signed token has no expiration    0.02s  
  ✓ returns invalid token problem when signed token targets another aud… 0.02s  
  ✓ serves request when claims are signed with our key                   0.03s  

  Tests:    90 passed (305 assertions)
  Duration: 5.00s
```

## Toute la suite

```console
$ docker compose exec -T app composer test -- --colors=never | tail -4

  Tests:    193 passed (602 assertions)
  Duration: 12.26s
```

