# Étape 10 : un jeton partenaire

L'administrateur crée un jeton pour la Pizzeria Bella Napoli (restaurant 1). Le jeton n'est affiché qu'une fois, la base n'en garde que l'empreinte SHA-256. Ici il est masqué en entier dans la sortie (`sed`) et gardé dans la variable `PARTENAIRE` ; `ADMIN` est le jeton de l'administrateur. (Un premier jeton, n° 1, a servi à mettre la preuve au point et a été révoqué.)

## Création par l'administrateur

```console
$ curl -s -X POST http://localhost:8080/v1/admin/partner-tokens -H "Authorization: Bearer $ADMIN" -H "Content-Type: application/json" -d "{\"name\":\"Caisse Bella Napoli\",\"restaurantId\":1}" -w "\n%{http_code}\n" | tee /tmp/claude-1000/s/447804722503/partenaire.json | sed -E "s/\"token\":\"mzp_[0-9a-f]+\"/\"token\":\"mzp_(64 caractères, masqués)\"/"
{"id":2,"name":"Caisse Bella Napoli","restaurantId":1,"scope":"orders:read","token":"mzp_(64 caractères, masqués)","createdAt":"2026-12-13T22:43:15Z"}
201
```

## En base : seulement l'empreinte, qui est bien le SHA-256 du jeton

```console
$ docker compose exec -T db psql -U miamzy -d miamzy -Atc "select id, name, restaurant_id, revoked_at is not null as revoque from partner_tokens order by id"; [ "$(docker compose exec -T db psql -U miamzy -d miamzy -Atc "select token_hash from partner_tokens where id = $PID")" = "$(printf %s "$PARTENAIRE" | sha256sum | cut -d" " -f1)" ] && echo "empreinte = sha256(jeton) : oui"; docker compose exec -T db psql -U miamzy -d miamzy -Atc "select count(*) as jetons_en_clair from partner_tokens where token_hash like 'mzp_%'"
1|Caisse Bella Napoli|1|t
2|Caisse Bella Napoli|1|f
empreinte = sha256(jeton) : oui
0
```

## 1. Les commandes de son restaurant : 200

```console
$ curl -s -o /dev/null -w "%{http_code}\n" http://localhost:8080/v1/restaurants/1/orders -H "Authorization: Bearer $PARTENAIRE" && curl -s "http://localhost:8080/v1/restaurants/1/orders?perPage=3" -H "Authorization: Bearer $PARTENAIRE" | jq -c ".data[] | {id, restaurantId, status}"
200
{"id":4995,"restaurantId":1,"status":"paid"}
{"id":4958,"restaurantId":1,"status":"paid"}
{"id":4858,"restaurantId":1,"status":"pending"}
```

## 2. Créer ou payer une commande : 403

```console
$ curl -s -w "\n%{http_code}\n" -X POST http://localhost:8080/v1/orders -H "Authorization: Bearer $PARTENAIRE" -H "Content-Type: application/json" -d "{\"restaurantId\":1,\"items\":[{\"dishId\":1,\"quantity\":1}]}"; curl -s -w "\n%{http_code}\n" -X POST http://localhost:8080/v1/orders/1/payments -H "Authorization: Bearer $PARTENAIRE" -H "Content-Type: application/json" -H "Idempotency-Key: preuve-partenaire-1" -d "{\"method\":\"card\"}"
{"type":"https:\/\/miamzy.example\/problems\/forbidden","title":"Acc\u00e8s refus\u00e9","status":403,"instance":"\/v1\/orders","detail":"Votre r\u00f4le ne donne pas acc\u00e8s \u00e0 cette route."}
403
{"type":"https:\/\/miamzy.example\/problems\/forbidden","title":"Acc\u00e8s refus\u00e9","status":403,"instance":"\/v1\/orders\/1\/payments","detail":"Votre r\u00f4le ne donne pas acc\u00e8s \u00e0 cette route."}
403
```

## 3. Un autre restaurant : 403

```console
$ curl -s -w "\n%{http_code}\n" http://localhost:8080/v1/restaurants/2/orders -H "Authorization: Bearer $PARTENAIRE"
{"type":"https:\/\/miamzy.example\/problems\/forbidden","title":"Acc\u00e8s refus\u00e9","status":403,"instance":"\/v1\/restaurants\/2\/orders","detail":"Ce jeton partenaire ne donne acc\u00e8s qu'aux commandes de son restaurant."}
403
```

