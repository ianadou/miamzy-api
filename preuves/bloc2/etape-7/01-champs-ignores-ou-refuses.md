# Étape 7 : seuls les champs autorisés

Chaque requête nomme les champs qu'elle accepte (`FormRequest`), et le code ne lit que ceux-là, un par un : `UpdateUserProfile` affecte `name` et rien d'autre, `CreateOrder` prend le prix dans la carte en base. `CLIENT` est le jeton de client1 (utilisateur 201), `LIVREUR` celui de livreur1.

## 1. role: admin envoyé avec le profil : le nom change, le rôle non

```console
$ curl -s -w "\n%{http_code}\n" -X PATCH http://localhost:8080/v1/users/$U1 -H "Authorization: Bearer $CLIENT" -H "Content-Type: application/json" -d "{\"name\":\"Alice Martin\",\"role\":\"admin\",\"email\":\"pirate@miamzy.example\"}" && docker compose exec -T db psql -U miamzy -d miamzy -Atc "select name, email, role from users where id = $U1" && curl -s -o /dev/null -w "route admin ensuite : %{http_code}\n" http://localhost:8080/v1/admin/orders -H "Authorization: Bearer $CLIENT"
{"id":201,"displayName":"Alice M.","role":"client","memberSince":"2026-12-13T21:46:39Z"}
200
Alice Martin|client1@miamzy.example|client
route admin ensuite : 403
```

## 2. Quantité négative : 422

```console
$ curl -s -w "\n%{http_code}\n" -X POST http://localhost:8080/v1/orders -H "Authorization: Bearer $CLIENT" -H "Content-Type: application/json" -d "{\"restaurantId\":1,\"items\":[{\"dishId\":1,\"quantity\":-3}]}"
{"type":"https:\/\/miamzy.example\/problems\/validation-error","title":"Requ\u00eate invalide","status":422,"instance":"\/v1\/orders","errors":[{"field":"items.0.quantity","detail":"La quantit\u00e9 doit valoir au moins 1."}]}
422
```

## 3. Prix envoyés par le client : ignorés, le total vient de la carte

```console
$ docker compose exec -T db psql -U miamzy -d miamzy -Atc "select name, price_cents from dishes where id = 1" && curl -s -X POST http://localhost:8080/v1/orders -H "Authorization: Bearer $CLIENT" -H "Content-Type: application/json" -d "{\"restaurantId\":1,\"items\":[{\"dishId\":1,\"quantity\":2,\"unitPriceCents\":1}],\"totalCents\":1,\"status\":\"paid\"}" | jq -c "{status, totalCents, ligne: .items[0] | {quantity, unitPriceCents, lineTotalCents}}"
Bœuf bourguignon|2250
{"status":"pending","totalCents":4500,"ligne":{"quantity":2,"unitPriceCents":2250,"lineTotalCents":4500}}
```

## 4. Statut inconnu envoyé par le livreur : 422 (la commande payée et livrée de l'étape 5)

```console
$ curl -s -w "\n%{http_code}\n" -X PATCH http://localhost:8080/v1/orders/$(cat /tmp/claude-1000/s/447804722503/scratchpad/o5) -H "Authorization: Bearer $LIVREUR" -H "Content-Type: application/json" -d "{\"status\":\"rembourse\"}"
{"type":"https:\/\/miamzy.example\/problems\/validation-error","title":"Requ\u00eate invalide","status":422,"instance":"\/v1\/orders\/5003","errors":[{"field":"status","detail":"Le seul statut accept\u00e9 est delivered."}]}
422
```

