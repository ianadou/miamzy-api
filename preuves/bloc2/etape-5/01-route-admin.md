# Étape 5 : la route admin

`GET /v1/admin/orders` appelée trois fois : avec le jeton de l'administrateur, avec celui d'un client, sans jeton. `ADMIN`, `CLIENT` et `LIVREUR` sont les jetons des comptes de démo admin, client1 et livreur1.

La règle est écrite sur le contrôleur : `#[AllowRoles(Role::Admin)]` (`app/Http/Controllers/ListAllOrdersController.php`), vérifiée pour toutes les routes par le middleware `app/Http/Middleware/AuthorizeRole.php`.

## 1. Administrateur : 200, les commandes de tous les clients

```console
$ curl -s -o /dev/null -w "%{http_code}\n" "http://localhost:8080/v1/admin/orders?perPage=5" -H "Authorization: Bearer $ADMIN" && curl -s "http://localhost:8080/v1/admin/orders?perPage=5" -H "Authorization: Bearer $ADMIN" | jq -c ".data[] | {id, userId, status}"
200
{"id":5002,"userId":201,"status":"delivered"}
{"id":5001,"userId":201,"status":"pending"}
{"id":5000,"userId":45,"status":"pending"}
{"id":4999,"userId":111,"status":"pending"}
{"id":4998,"userId":143,"status":"pending"}
```

## 2. Client : 403

```console
$ curl -si http://localhost:8080/v1/admin/orders -H "Authorization: Bearer $CLIENT" | grep -v "^Date\|^X-Powered\|^Server"
HTTP/1.1 403 Forbidden
Cache-Control: no-cache, private
Content-Type: application/problem+json
X-Ratelimit-Limit: 120
X-Ratelimit-Remaining: 111
Content-Length: 206

{"type":"https:\/\/miamzy.example\/problems\/forbidden","title":"Acc\u00e8s refus\u00e9","status":403,"instance":"\/v1\/admin\/orders","detail":"Votre r\u00f4le ne donne pas acc\u00e8s \u00e0 cette route."}
```

## 3. Sans jeton : 401

```console
$ curl -si http://localhost:8080/v1/admin/orders | grep -v "^Date\|^X-Powered\|^Server"
HTTP/1.1 401 Unauthorized
Cache-Control: no-cache, private
Content-Type: application/problem+json
Www-Authenticate: Bearer
X-Ratelimit-Limit: 120
X-Ratelimit-Remaining: 110
Content-Length: 221

{"type":"https:\/\/miamzy.example\/problems\/unauthenticated","title":"Authentification requise","status":401,"instance":"\/v1\/admin\/orders","detail":"Jeton d'acc\u00e8s absent : connectez-vous avec POST \/v1\/tokens."}
```

