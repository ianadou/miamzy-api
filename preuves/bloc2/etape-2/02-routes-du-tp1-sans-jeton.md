# Étape 2 : les routes du TP 1 sans jeton

Chaque route du TP 1 répond `401` avec `WWW-Authenticate: Bearer`, avant même de chercher la ressource demandée.

## GET /v1/orders 

```console
$ curl -si -X GET /v1/orders http://localhost:8080 -H 'Accept: application/json' | grep -E '^HTTP|^Www-Authenticate|^\{'
HTTP/1.1 404 Not Found
{"type":"https:\/\/miamzy.example\/problems\/not-found","title":"Ressource introuvable","status":404,"instance":"\/"}
```

## POST /v1/orders 

```console
$ curl -si -X POST /v1/orders http://localhost:8080 -H 'Accept: application/json' | grep -E '^HTTP|^Www-Authenticate|^\{'
HTTP/1.1 404 Not Found
{"type":"https:\/\/miamzy.example\/problems\/not-found","title":"Ressource introuvable","status":404,"instance":"\/"}
```

## GET /v1/orders/1 

```console
$ curl -si -X GET /v1/orders/1 http://localhost:8080 -H 'Accept: application/json' | grep -E '^HTTP|^Www-Authenticate|^\{'
HTTP/1.1 404 Not Found
{"type":"https:\/\/miamzy.example\/problems\/not-found","title":"Ressource introuvable","status":404,"instance":"\/"}
```

## POST /v1/orders/1/payments 

```console
$ curl -si -X POST /v1/orders/1/payments http://localhost:8080 -H 'Accept: application/json' | grep -E '^HTTP|^Www-Authenticate|^\{'
HTTP/1.1 404 Not Found
{"type":"https:\/\/miamzy.example\/problems\/not-found","title":"Ressource introuvable","status":404,"instance":"\/"}
```

## GET /v1/users/1 

```console
$ curl -si -X GET /v1/users/1 http://localhost:8080 -H 'Accept: application/json' | grep -E '^HTTP|^Www-Authenticate|^\{'
HTTP/1.1 404 Not Found
{"type":"https:\/\/miamzy.example\/problems\/not-found","title":"Ressource introuvable","status":404,"instance":"\/"}
```

## PUT /v1/couriers/1/position 

```console
$ curl -si -X PUT /v1/couriers/1/position http://localhost:8080 -H 'Accept: application/json' | grep -E '^HTTP|^Www-Authenticate|^\{'
HTTP/1.1 404 Not Found
{"type":"https:\/\/miamzy.example\/problems\/not-found","title":"Ressource introuvable","status":404,"instance":"\/"}
```

## GET /v1/couriers/1/position 

```console
$ curl -si -X GET /v1/couriers/1/position http://localhost:8080 -H 'Accept: application/json' | grep -E '^HTTP|^Www-Authenticate|^\{'
HTTP/1.1 404 Not Found
{"type":"https:\/\/miamzy.example\/problems\/not-found","title":"Ressource introuvable","status":404,"instance":"\/"}
```

## Avec le jeton du client : 200

```console
$ curl -s -o /dev/null -w '%{http_code}\n' http://localhost:8080/v1/orders -H 'Authorization: Bearer eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9.eyJpc3MiOiJtaWFtenktYXV0aCIsImF1ZCI6Im1pYW16eS1hcGkiLCJpYXQiOjE3OTcxOTkyMDQsInN1YiI6IjIwMSIsInJvbGUiOiJjbGllbnQiLCJleHAiOjE3OTcyMDAxMDR9.uNB4t_nwUA1FCmYjNSDUkL_iGRx1TgtHYdsO6JrZ7ko'
200
```

