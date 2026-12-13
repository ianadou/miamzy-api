# Étape 4 : chacun ses données

Deux comptes de démo connectés : `T1` est le jeton de client1 (utilisateur 201), `T2` celui de client2 (utilisateur 202). Les mêmes requêtes sont jouées avec l'un puis l'autre jeton.

Les lignes qui filtrent : `app/Models/Order.php` (`ownedBy` et `visibleTo` ajoutent `where user_id = <utilisateur du jeton>`), utilisées par `ListOrders`, `ShowOrder` et `PayOrder` ; `app/Queries/ShowUserProfile.php` pour les profils. L'identité vient toujours du jeton (`#[CurrentUser]`), jamais de l'URL ni du corps.

## Client 1 crée une commande en envoyant le userId du client 2 : elle est quand même à lui

```console
$ curl -s -X POST http://localhost:8080/v1/orders -H "Authorization: Bearer $T1" -H "Content-Type: application/json" -d "{\"userId\":$U2,\"restaurantId\":1,\"items\":[{\"dishId\":1,\"quantity\":1}]}" | tee /tmp/claude-1000/s/447804722503/scratchpad/o1.json | jq "{id, userId, status, totalCents}"
{
  "id": 5001,
  "userId": 201,
  "status": "pending",
  "totalCents": 2250
}
```

## Liste des commandes : client 1, puis client 2 (aucune commande en commun)

```console
$ curl -s "http://localhost:8080/v1/orders?perPage=3" -H "Authorization: Bearer $T1" | jq -c "[.data[] | {id, userId}]"; curl -s "http://localhost:8080/v1/orders?perPage=3" -H "Authorization: Bearer $T2" | jq -c "[.data[] | {id, userId}]"
[{"id":5001,"userId":201}]
[]
```

## La commande $O1 du client 1 : 200 pour lui, 404 pour le client 2

```console
$ curl -s -o /dev/null -w "client 1 : %{http_code}\n" http://localhost:8080/v1/orders/$O1 -H "Authorization: Bearer $T1"; curl -s -w "\nclient 2 : %{http_code}\n" http://localhost:8080/v1/orders/$O1 -H "Authorization: Bearer $T2"
client 1 : 200
{"type":"https:\/\/miamzy.example\/problems\/not-found","title":"Ressource introuvable","status":404,"instance":"\/v1\/orders\/5001"}
client 2 : 404
```

## Même réponse qu'une commande qui n'existe pas

```console
$ curl -s -w "\n%{http_code}\n" http://localhost:8080/v1/orders/999999 -H "Authorization: Bearer $T2"
{"type":"https:\/\/miamzy.example\/problems\/not-found","title":"Ressource introuvable","status":404,"instance":"\/v1\/orders\/999999"}
404
```

## Le client 2 essaie de payer la commande du client 1 : 404, rien n'est payé

```console
$ curl -s -w "\n%{http_code}\n" -X POST http://localhost:8080/v1/orders/$O1/payments -H "Authorization: Bearer $T2" -H "Content-Type: application/json" -H "Idempotency-Key: preuve-etape4-$(date +%s)" -d "{\"method\":\"card\"}"; curl -s http://localhost:8080/v1/orders/$O1 -H "Authorization: Bearer $T1" | jq "{id, status}"
{"type":"https:\/\/miamzy.example\/problems\/not-found","title":"Ressource introuvable","status":404,"instance":"\/v1\/orders\/5001\/payments"}
404
{
  "id": 5001,
  "status": "pending"
}
```

## Profils : chacun voit le sien, celui de l'autre donne 404

```console
$ curl -s -w " %{http_code}\n" http://localhost:8080/v1/users/$U1 -H "Authorization: Bearer $T1"; curl -s -w " %{http_code}\n" http://localhost:8080/v1/users/$U1 -H "Authorization: Bearer $T2"
{"id":201,"displayName":"Alice M.","role":"client","memberSince":"2026-12-13T21:46:39Z"} 200
{"type":"https:\/\/miamzy.example\/problems\/not-found","title":"Ressource introuvable","status":404,"instance":"\/v1\/users\/201"} 404
```

