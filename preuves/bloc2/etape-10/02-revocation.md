# Étape 10 : révoquer un partenaire sans toucher aux autres

Un deuxième jeton, `AUTRE`, a été créé pour un autre partenaire du même restaurant (« Livraison Bella Napoli »). L'administrateur révoque le premier (`PARTENAIRE`, n° 2).

## Avant : les deux jetons lisent les commandes

```console
$ for t in PARTENAIRE AUTRE; do curl -s -o /dev/null -w "$t : %{http_code}\n" http://localhost:8080/v1/restaurants/1/orders -H "Authorization: Bearer ${!t}"; done
PARTENAIRE : 200
AUTRE : 200
```

## Révocation du premier

```console
$ curl -s -o /dev/null -w "%{http_code}\n" -X DELETE http://localhost:8080/v1/admin/partner-tokens/$PID -H "Authorization: Bearer $ADMIN"
204
```

## Après : le jeton révoqué reçoit 401, l'autre continue

```console
$ curl -si http://localhost:8080/v1/restaurants/1/orders -H "Authorization: Bearer $PARTENAIRE" | grep -E "^HTTP|^Www|detail"; curl -s -o /dev/null -w "AUTRE : %{http_code}\n" http://localhost:8080/v1/restaurants/1/orders -H "Authorization: Bearer $AUTRE"
HTTP/1.1 401 Unauthorized
Www-Authenticate: Bearer error="invalid_token"
{"type":"https:\/\/miamzy.example\/problems\/unauthenticated","title":"Authentification requise","status":401,"instance":"\/v1\/restaurants\/1\/orders","detail":"Jeton d'acc\u00e8s invalide ou expir\u00e9 : reconnectez-vous avec POST \/v1\/tokens."}
AUTRE : 200
```

## Un client ne peut ni lire les commandes du restaurant ni créer de jeton : 403

```console
$ CLIENT=$(curl -s -X POST http://localhost:8080/v1/tokens -H "Content-Type: application/json" -d "{\"email\":\"client1@miamzy.example\",\"password\":\"$PW\"}" | jq -r .accessToken); curl -s -o /dev/null -w "lecture : %{http_code}\n" http://localhost:8080/v1/restaurants/1/orders -H "Authorization: Bearer $CLIENT"; curl -s -o /dev/null -w "création : %{http_code}\n" -X POST http://localhost:8080/v1/admin/partner-tokens -H "Authorization: Bearer $CLIENT" -H "Content-Type: application/json" -d "{\"name\":\"Pirate\",\"restaurantId\":1}"
lecture : 403
création : 403
```

