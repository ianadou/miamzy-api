# Étape 3 : les tests

Chaque test a été vérifié par sabotage : en remplaçant `JWT::decode` par un simple décodage base64 (le bug du cas 3 du cours), 5 tests passent au rouge ; en rendant `exp` facultatif, le test du jeton sans expiration passe au rouge.

## Tests des jetons modifiés

```console
$ docker compose exec -T app php artisan test --filter TamperedTokenTest --colors=never

   PASS  Tests\Feature\TamperedTokenTest
  ✓ returns invalid token problem when role is changed by hand           0.89s  
  ✓ returns invalid token problem when user is changed by hand           0.07s  
  ✓ returns invalid token problem when token has no signature            0.06s  
  ✓ returns invalid token problem when token is signed with another key  0.07s  
  ✓ returns invalid token problem when token uses another algorithm wit… 0.07s  
  ✓ returns invalid token problem when signed token has no expiration    0.07s  
  ✓ returns invalid token problem when signed token targets another aud… 0.07s  
  ✓ serves request when claims are signed with our key                   0.12s  

  Tests:    8 passed (17 assertions)
  Duration: 1.68s
```

