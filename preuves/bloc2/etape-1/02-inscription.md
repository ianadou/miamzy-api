# Étape 1 : la route d'inscription

Une inscription qui demande le rôle `admin` crée un compte `client` ; la réponse ne contient ni le mot de passe, ni son empreinte, ni l'e-mail.

## Inscription en demandant le rôle admin : 201, rôle client

```console
$ curl -si -X POST http://localhost:8080/v1/users -H 'Content-Type: application/json' -d '{"name":"Camille Dupont","email":"camille-1797198534@example.com","password":"correct-horse-battery","role":"admin"}'
HTTP/1.1 201 Created
Cache-Control: no-cache, private
Content-Type: application/json
Date: Sun, 13 Dec 2026 21:48:55 GMT
Location: http://localhost:8080/v1/users/217
Server: FrankenPHP Caddy
X-Powered-By: PHP/8.5.13
X-Ratelimit-Limit: 20
X-Ratelimit-Remaining: 16
Content-Length: 90

{"id":217,"displayName":"Camille D.","role":"client","memberSince":"2026-12-13T21:48:55Z"}
```

## En base : rôle client, mot de passe haché

```console
$ docker compose exec -T db psql -U miamzy -d miamzy -c "SELECT id, email, role, password FROM users WHERE email = 'camille-1797198534@example.com';"
 id  |             email              |  role  |                           password                           
-----+--------------------------------+--------+--------------------------------------------------------------
 217 | camille-1797198534@example.com | client | $2y$12$npcpgKyAomFZdi3FMx6JFeJPtGLwoPCxHi7vF8S8hJQVaQ35YgL3K
(1 row)
```

## Même adresse une seconde fois : 422

```console
$ curl -si -X POST http://localhost:8080/v1/users -H 'Content-Type: application/json' -d '{"name":"Camille Dupont","email":"camille-1797198534@example.com","password":"correct-horse-battery"}'
HTTP/1.1 422 Unprocessable Entity
Cache-Control: no-cache, private
Content-Type: application/problem+json
Date: Sun, 13 Dec 2026 21:48:55 GMT
Server: FrankenPHP Caddy
X-Powered-By: PHP/8.5.13
X-Ratelimit-Limit: 20
X-Ratelimit-Remaining: 15
Content-Length: 228

{"type":"https:\/\/miamzy.example\/problems\/validation-error","title":"Requ\u00eate invalide","status":422,"instance":"\/v1\/users","errors":[{"field":"email","detail":"Cette adresse e-mail est d\u00e9j\u00e0 utilis\u00e9e."}]}
```

## Mot de passe trop court : 422

```console
$ curl -si -X POST http://localhost:8080/v1/users -H 'Content-Type: application/json' -d '{"name":"Camille Dupont","email":"autre-camille-1797198534@example.com","password":"azerty"}'
HTTP/1.1 422 Unprocessable Entity
Cache-Control: no-cache, private
Content-Type: application/problem+json
Date: Sun, 13 Dec 2026 21:48:55 GMT
Server: FrankenPHP Caddy
X-Powered-By: PHP/8.5.13
X-Ratelimit-Limit: 20
X-Ratelimit-Remaining: 14
Content-Length: 235

{"type":"https:\/\/miamzy.example\/problems\/validation-error","title":"Requ\u00eate invalide","status":422,"instance":"\/v1\/users","errors":[{"field":"password","detail":"Le mot de passe doit contenir au moins 12 caract\u00e8res."}]}
```

