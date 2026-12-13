# Étape 5 : marquer une commande livrée

Le client 1 crée et paie une commande, puis essaie de la marquer livrée lui-même (403). Le livreur 1 la marque livrée (200). Une deuxième livraison donne 409, un statut inconnu 422.

## Le client crée et paie une commande

```console
$ export O=$(curl -s -X POST http://localhost:8080/v1/orders -H "Authorization: Bearer $CLIENT" -H "Content-Type: application/json" -d "{\"restaurantId\":1,\"items\":[{\"dishId\":1,\"quantity\":1}]}" | jq .id) && echo "commande $O" && curl -s -X POST http://localhost:8080/v1/orders/$O/payments -H "Authorization: Bearer $CLIENT" -H "Content-Type: application/json" -H "Idempotency-Key: preuve-etape5-$O" -d "{\"method\":\"card\"}" -w "\n%{http_code}\n"; echo $O > /tmp/claude-1000/s/447804722503/scratchpad/o5
commande 5003
{"id":1730,"orderId":5003,"amountCents":2250,"currency":"EUR","method":"card","status":"succeeded","createdAt":"2026-12-13T22:19:37Z"}
201
```

## Le client essaie de la marquer livrée : 403

```console
$ curl -s -w "\n%{http_code}\n" -X PATCH http://localhost:8080/v1/orders/$O -H "Authorization: Bearer $CLIENT" -H "Content-Type: application/json" -d "{\"status\":\"delivered\"}"
{"type":"https:\/\/miamzy.example\/problems\/forbidden","title":"Acc\u00e8s refus\u00e9","status":403,"instance":"\/v1\/orders\/5003","detail":"Votre r\u00f4le ne donne pas acc\u00e8s \u00e0 cette route."}
403
```

## Le livreur la marque livrée : 200

```console
$ curl -s -w "\n%{http_code}\n" -X PATCH http://localhost:8080/v1/orders/$O -H "Authorization: Bearer $LIVREUR" -H "Content-Type: application/json" -d "{\"status\":\"delivered\"}"
{"id":5003,"userId":201,"restaurantId":1,"status":"delivered","subtotalCents":2250,"discountCents":0,"totalCents":2250,"promoCode":null,"currency":"EUR","createdAt":"2026-12-13T22:19:37Z","items":[{"dishId":1,"name":"B\u0153uf bourguignon","quantity":1,"unitPriceCents":2250,"lineTotalCents":2250}]}
200
```

## Deuxième livraison : 409

```console
$ curl -s -w "\n%{http_code}\n" -X PATCH http://localhost:8080/v1/orders/$O -H "Authorization: Bearer $LIVREUR" -H "Content-Type: application/json" -d "{\"status\":\"delivered\"}"
{"type":"https:\/\/miamzy.example\/problems\/conflict","title":"Conflit","status":409,"instance":"\/v1\/orders\/5003","detail":"Seule une commande pay\u00e9e peut \u00eatre marqu\u00e9e livr\u00e9e."}
409
```

## Statut inconnu : 422

```console
$ curl -s -w "\n%{http_code}\n" -X PATCH http://localhost:8080/v1/orders/$O -H "Authorization: Bearer $LIVREUR" -H "Content-Type: application/json" -d "{\"status\":\"volee\"}"
{"type":"https:\/\/miamzy.example\/problems\/validation-error","title":"Requ\u00eate invalide","status":422,"instance":"\/v1\/orders\/5003","errors":[{"field":"status","detail":"Le seul statut accept\u00e9 est delivered."}]}
422
```

