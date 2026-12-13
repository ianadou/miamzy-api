# Étape 2 : les routes du TP 1 sans jeton

Chaque route du TP 1 répond `401` avec `WWW-Authenticate: Bearer`, avant même de chercher la ressource demandée. Preuve refaite à la vérification finale : la première version passait le chemin à `curl` séparément de l'adresse, et montrait donc des `404` sur `/` au lieu des routes visées. `TOKEN` est le jeton de client1, gardé dans une variable.

## GET /v1/orders

```console
$ curl -si -X GET http://localhost:8080/v1/orders -H 'Accept: application/json' | grep -E '^HTTP|^Www-Authenticate|^\{'
HTTP/1.1 401 Unauthorized
Www-Authenticate: Bearer
{"type":"https:\/\/miamzy.example\/problems\/unauthenticated","title":"Authentification requise","status":401,"instance":"\/v1\/orders","detail":"Jeton d'acc\u00e8s absent : connectez-vous avec POST \/v1\/tokens."}
```

## POST /v1/orders

```console
$ curl -si -X POST http://localhost:8080/v1/orders -H 'Accept: application/json' | grep -E '^HTTP|^Www-Authenticate|^\{'
HTTP/1.1 401 Unauthorized
Www-Authenticate: Bearer
{"type":"https:\/\/miamzy.example\/problems\/unauthenticated","title":"Authentification requise","status":401,"instance":"\/v1\/orders","detail":"Jeton d'acc\u00e8s absent : connectez-vous avec POST \/v1\/tokens."}
```

## GET /v1/orders/1

```console
$ curl -si -X GET http://localhost:8080/v1/orders/1 -H 'Accept: application/json' | grep -E '^HTTP|^Www-Authenticate|^\{'
HTTP/1.1 401 Unauthorized
Www-Authenticate: Bearer
{"type":"https:\/\/miamzy.example\/problems\/unauthenticated","title":"Authentification requise","status":401,"instance":"\/v1\/orders\/1","detail":"Jeton d'acc\u00e8s absent : connectez-vous avec POST \/v1\/tokens."}
```

## POST /v1/orders/1/payments

```console
$ curl -si -X POST http://localhost:8080/v1/orders/1/payments -H 'Accept: application/json' | grep -E '^HTTP|^Www-Authenticate|^\{'
HTTP/1.1 401 Unauthorized
Www-Authenticate: Bearer
{"type":"https:\/\/miamzy.example\/problems\/unauthenticated","title":"Authentification requise","status":401,"instance":"\/v1\/orders\/1\/payments","detail":"Jeton d'acc\u00e8s absent : connectez-vous avec POST \/v1\/tokens."}
```

## GET /v1/users/1

```console
$ curl -si -X GET http://localhost:8080/v1/users/1 -H 'Accept: application/json' | grep -E '^HTTP|^Www-Authenticate|^\{'
HTTP/1.1 401 Unauthorized
Www-Authenticate: Bearer
{"type":"https:\/\/miamzy.example\/problems\/unauthenticated","title":"Authentification requise","status":401,"instance":"\/v1\/users\/1","detail":"Jeton d'acc\u00e8s absent : connectez-vous avec POST \/v1\/tokens."}
```

## PUT /v1/couriers/1/position

```console
$ curl -si -X PUT http://localhost:8080/v1/couriers/1/position -H 'Accept: application/json' | grep -E '^HTTP|^Www-Authenticate|^\{'
HTTP/1.1 401 Unauthorized
Www-Authenticate: Bearer
{"type":"https:\/\/miamzy.example\/problems\/unauthenticated","title":"Authentification requise","status":401,"instance":"\/v1\/couriers\/1\/position","detail":"Jeton d'acc\u00e8s absent : connectez-vous avec POST \/v1\/tokens."}
```

## GET /v1/couriers/1/position

```console
$ curl -si -X GET http://localhost:8080/v1/couriers/1/position -H 'Accept: application/json' | grep -E '^HTTP|^Www-Authenticate|^\{'
HTTP/1.1 401 Unauthorized
Www-Authenticate: Bearer
{"type":"https:\/\/miamzy.example\/problems\/unauthenticated","title":"Authentification requise","status":401,"instance":"\/v1\/couriers\/1\/position","detail":"Jeton d'acc\u00e8s absent : connectez-vous avec POST \/v1\/tokens."}
```

## Avec le jeton du client : 200

```console
$ curl -s -o /dev/null -w "%{http_code}\n" http://localhost:8080/v1/orders -H "Authorization: Bearer $TOKEN"
200
```

